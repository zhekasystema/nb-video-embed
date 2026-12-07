<?php
/**
 * Разбор HTML: поиск YouTube-видео и подмена на плашку.
 *
 * Все шаблоны собраны из фрагментов F_* (однострочные константы без разделителей),
 * тесты tests/check.js читают их прямо из этого файла.
 *
 * @package NB_Video_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Nbve_Parser {

	// ID: 6-20 символов [A-Za-z0-9_-]; «videoseries» (плейлист-embed) — не видео.
	const F_ID = '(?!videoseries(?![A-Za-z0-9_-]))(?<id>[A-Za-z0-9_-]{6,20})(?![A-Za-z0-9_-])';

	// Хост и путь: watch?v=, shorts/, live/, embed/, v/, youtu.be/. Учтены &amp; и &#038; в query.
	const F_HOST = '(?:www\\.|m\\.|music\\.)?(?:youtube(?:-nocookie)?\\.com/(?:watch\\?(?:[^"\'\\s<>#]*?&(?:amp;|#0?38;)?)?v=|shorts/|live/|embed/|v/)|youtu\\.be/)';

	const F_SCHEME     = 'https?://';
	const F_SCHEME_OPT = '(?:https?:)?//';
	const F_REST       = '[^\\s"\'<>]*';

	// Классы типичных обёрток вокруг iframe.
	const F_CLASSES = 'video-container|embed-container|embed-responsive[\\w-]*|embed-youtube|fluid-width-video-wrapper|jetpack-video-wrapper|responsive-video|video-wrapper|video-embed';

	/** @var array|null */
	private static $patterns = null;

	/**
	 * Готовые шаблоны PCRE (с разделителями и флагами).
	 *
	 * @return array
	 */
	public static function patterns() {
		if ( null !== self::$patterns ) {
			return self::$patterns;
		}
		$id     = self::F_ID;
		$host   = self::F_HOST;
		$rest   = self::F_REST;
		$sch    = self::F_SCHEME;
		$sch_o  = self::F_SCHEME_OPT;
		$url    = $sch . $host . $id . $rest;
		$iframe = '<iframe\\b[^>]*?\\ssrc=["\']' . $sch_o . $host . $id . $rest . '["\'][^>]*>\\s*</iframe>';
		$open   = '<(div|span)\\b[^>]*\\sclass=["\'][^"\']*(?:' . self::F_CLASSES . ')[^"\']*["\'][^>]*>\\s*';
		$mark  = '(?<tok>\\x1ANBVE\\d+\\x1A)';

		self::$patterns = array(
			'iframe'      => '~' . $iframe . '~is',
			'iframe_pl'   => '~<iframe\\b[^>]*?\\ssrc=["\']' . $sch_o . '(?:www\\.)?youtube(?:-nocookie)?\\.com/embed/videoseries\\?[^"\']*?(?<![A-Za-z0-9_-])list=(?<list>[A-Za-z0-9_-]{10,60})(?![A-Za-z0-9_-])[^"\']*["\'][^>]*>\\s*</iframe>~is',
			'iframe_only' => '~^\\s*' . $iframe . '\\s*$~is',
			'wrap_i'      => '~' . $open . $iframe . '\\s*</\\1>~is',
			'wrap_t'      => '~' . $open . $mark . '\\s*</\\1>~is',
			'figure'      => '~<figure\\b[^>]*\\sclass=["\'][^"\']*wp-block-embed[^"\']*["\'][^>]*>\\s*<div\\b[^>]*\\sclass=["\']wp-block-embed__wrapper["\'][^>]*>(?<inner>(?:(?!</div>).)*)</div>\\s*(?<cap><figcaption\\b[^>]*>(?:(?!</figcaption>).)*</figcaption>\\s*)?</figure>~is',
			'embed'       => '~\\[embed[^\\]]*\\]\\s*' . $url . '\\s*\\[/embed\\]~i',
			'para'        => '~<p\\b[^>]*>((?:(?!</p>).)*)</p>~is',
			'url_only'    => '~^[\\s\\xA0]*' . $url . '[\\s\\xA0]*$~iu',
			'line'        => '~^[ \\t]*' . $url . '[ \\t]*$~im',
			'url_full'    => '~^' . $url . '$~i',
			'mark_only'  => '~^\\s*(?:<br\\s*/?>\\s*)*(\\x1ANBVE\\d+\\x1A)\\s*(?:<br\\s*/?>\\s*)*$~',
			'mark_any'   => '~\\x1ANBVE(\\d+)\\x1A~',
		);
		return self::$patterns;
	}

	/**
	 * preg_replace_callback, который при ошибке PCRE возвращает исходную строку.
	 *
	 * @param string   $pattern  Шаблон.
	 * @param callable $callback Обработчик.
	 * @param string   $subject  Строка.
	 * @return string
	 */
	private static function rc( $pattern, $callback, $subject ) {
		$r = preg_replace_callback( $pattern, $callback, $subject );
		return ( null === $r ) ? $subject : $r;
	}

	/**
	 * ID из чистой ссылки на видео или null.
	 *
	 * @param string $url Ссылка.
	 * @return string|null
	 */
	public static function id_from_url( $url ) {
		$p = self::patterns();
		if ( is_string( $url ) && preg_match( $p['url_full'], trim( $url ), $m ) ) {
			return $m['id'];
		}
		return null;
	}

	/**
	 * Если содержимое абзаца — только ссылка на видео (текстом или в <a>), вернуть ID.
	 *
	 * @param string $inner HTML внутри <p> или обёртки.
	 * @return string|null
	 */
	public static function plain_url_id( $inner ) {
		if ( strip_tags( $inner, '<a><br>' ) !== $inner ) {
			return null; // Есть другие теги (strong, img, комментарии...) — не трогаем.
		}
		$text = html_entity_decode( strip_tags( $inner ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$p    = self::patterns();
		if ( preg_match( $p['url_only'], $text, $m ) ) {
			return $m['id'];
		}
		return null;
	}

	/**
	 * Секунды старта из t= / start= в исходном фрагменте (0 — не задано). Формы: 90, 90s, 1m30s, 1h2m3s.
	 *
	 * @param string $orig Исходный HTML/ссылка.
	 * @return int
	 */
	public static function start_from( $orig ) {
		if ( ! preg_match( '~[?&;#](?:t|start)=(\\d+h)?(\\d+m)?(\\d+s?)?(?![A-Za-z0-9])~i', (string) $orig, $m ) ) {
			return 0;
		}
		$h = isset( $m[1] ) ? (int) $m[1] : 0;
		$i = isset( $m[2] ) ? (int) $m[2] : 0;
		$sec = isset( $m[3] ) ? (int) $m[3] : 0;
		$total = $h * 3600 + $i * 60 + $sec;
		return ( $total > 0 && $total < 86400 ) ? $total : 0;
	}

	/**
	 * Заголовок из атрибута title у iframe (общие «YouTube video player» отбрасываются).
	 *
	 * @param string $html Фрагмент с iframe.
	 * @return string
	 */
	public static function iframe_title( $html ) {
		if ( ! preg_match( '~<iframe\\b[^>]*>~i', $html, $tag ) ) {
			return '';
		}
		if ( ! preg_match( '~\\stitle=(["\'])(.*?)\\1~is', $tag[0], $t ) ) {
			return '';
		}
		$title = trim( html_entity_decode( $t[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		if ( false !== stripos( $title, 'youtube video player' ) ) {
			return '';
		}
		return $title;
	}

	/**
	 * Содержимое блока embed: один iframe или одна ссылка -> array(id, title) либо null.
	 *
	 * @param string $inner HTML.
	 * @return array|null
	 */
	private static function single( $inner ) {
		$p = self::patterns();
		if ( preg_match( $p['iframe_only'], $inner, $m ) ) {
			return array( $m['id'], self::iframe_title( $inner ) );
		}
		$id = self::plain_url_id( $inner );
		return $id ? array( $id, '' ) : null;
	}

	/**
	 * Подмена всех видео в HTML.
	 *
	 * @param string   $html   HTML контента.
	 * @param callable $render function( $id, $title, $start ): string — разметка плашки; $id вида «list:PL…» для плейлиста.
	 * @param string   $mode   'all' — все формы; 'basic' — только iframe и отдельные ссылки в абзаце.
	 * @return string
	 */
	public static function replace( $html, $render, $mode = 'all' ) {
		if ( ! is_string( $html ) || '' === $html || false === stripos( $html, 'youtu' ) ) {
			return $html;
		}
		$p      = self::patterns();
		$marks = array();
		// Токен-заглушка: позволяет снимать обёртки и <p> вокруг уже найденного видео.
		$mk = function ( $id, $title, $orig ) use ( &$marks ) {
			$marks[] = array( $id, $title, $orig );
			return "\x1ANBVE" . ( count( $marks ) - 1 ) . "\x1A";
		};

		// Плейлисты (embed/videoseries?list=...): тоже закрываем заглушкой; ID вида «list:PL...».
		$html = self::rc(
			$p['iframe_pl'],
			function ( $m ) use ( $mk ) {
				return $mk( 'list:' . $m['list'], self::iframe_title( $m[0] ), $m[0] );
			},
			$html
		);

		if ( 'all' === $mode ) {
			// Блок Gutenberg: figure.wp-block-embed > div.wp-block-embed__wrapper.
			$html = self::rc(
				$p['figure'],
				function ( $m ) use ( $mk ) {
					$one = self::single( $m['inner'] );
					if ( ! $one ) {
						return $m[0];
					}
					$cap = '';
					if ( ! empty( $m['cap'] ) ) {
						$text = preg_replace( '~^<figcaption\\b[^>]*>|</figcaption>\\s*$~i', '', $m['cap'] );
						$cap  = '<div class="nbve-caption">' . trim( (string) $text ) . '</div>';
					}
					return $mk( $one[0], $one[1], $m[0] ) . $cap;
				},
				$html
			);

			// Обёртки (video-container и т.п.) вокруг iframe.
			$html = self::rc(
				$p['wrap_i'],
				function ( $m ) use ( $mk ) {
					return $mk( $m['id'], self::iframe_title( $m[0] ), $m[0] );
				},
				$html
			);
			// Вложенные обёртки вокруг уже найденного видео (до трёх уровней).
			for ( $i = 0; $i < 3; $i++ ) {
				$new = self::rc(
					$p['wrap_t'],
					function ( $m ) {
						return $m['tok'];
					},
					$html
				);
				if ( $new === $html ) {
					break;
				}
				$html = $new;
			}

			// Шорткод [embed]URL[/embed], если его не обработал WP.
			$html = self::rc(
				$p['embed'],
				function ( $m ) use ( $mk ) {
					return $mk( $m['id'], '', $m[0] );
				},
				$html
			);
		}

		// Голые iframe.
		$html = self::rc(
			$p['iframe'],
			function ( $m ) use ( $mk ) {
				return $mk( $m['id'], self::iframe_title( $m[0] ), $m[0] );
			},
			$html
		);

		// Абзацы: <p>токен</p> -> токен; <p>только ссылка</p> -> токен. Абзац с другим текстом не трогаем.
		$html = self::rc(
			$p['para'],
			function ( $m ) use ( $mk, $p ) {
				if ( preg_match( $p['mark_only'], $m[1], $t ) ) {
					return $t[1];
				}
				$id = self::plain_url_id( $m[1] );
				return $id ? $mk( $id, '', $m[0] ) : $m[0];
			},
			$html
		);

		// Токены -> разметка.
		return self::rc(
			$p['mark_any'],
			function ( $m ) use ( &$marks, $render ) {
				$t = isset( $marks[ (int) $m[1] ] ) ? $marks[ (int) $m[1] ] : null;
				if ( ! $t ) {
					return '';
				}
				$out = call_user_func( $render, $t[0], $t[1], self::start_from( $t[2] ) );
				return ( is_string( $out ) && '' !== $out ) ? $out : $t[2];
			},
			$html
		);
	}

	/**
	 * Все ID видео в контенте (в т.ч. в «сыром» post_content: ссылка на отдельной строке).
	 *
	 * @param string $content Контент.
	 * @return string[]
	 */
	public static function extract( $content ) {
		$ids = array();
		if ( ! is_string( $content ) || false === stripos( $content, 'youtu' ) ) {
			return array();
		}
		self::replace(
			$content,
			function ( $id ) use ( &$ids ) {
				if ( 0 !== strpos( $id, 'list:' ) ) {
					$ids[ $id ] = true;
				}
				return '';
			},
			'all'
		);
		$p = self::patterns();
		if ( preg_match_all( $p['line'], $content, $mm ) && ! empty( $mm['id'] ) ) {
			foreach ( $mm['id'] as $id ) {
				$ids[ $id ] = true;
			}
		}
		return array_map( 'strval', array_keys( $ids ) );
	}
}
