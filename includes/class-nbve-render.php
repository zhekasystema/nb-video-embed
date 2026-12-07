<?php
/**
 * Разметка плашки и вывод CSS/JS (inline, один раз, только если плашка была на странице).
 *
 * @package NB_Video_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Nbve_Render {

	/** Плашка выведена на текущей странице. */
	public static $used = false;

	/** CSS/JS уже напечатаны. */
	private static $printed = false;

	/**
	 * Разметка плашки. Внутри нет <p> и заголовков: плагины «читайте также» вставляют блоки перед первым <p>.
	 *
	 * @param string $id         ID видео.
	 * @param string $title      Название видео (из iframe), может быть пустым.
	 * @param string $post_title Заголовок записи.
	 * @param bool   $preview    Предпросмотр в админке: без обложки и очереди.
	 * @param int    $start      Секунды старта (t=/start=), 0 — с начала.
	 * @return string
	 */
	public static function box( $id, $title = '', $post_title = '', $preview = false, $start = 0 ) {
		$s = Nbve_Settings::get();
		self::$used = true;

		$label = ( '' !== trim( (string) $title ) ) ? trim( (string) $title ) : trim( (string) $post_title );
		$aria  = ( '' !== $label )
			/* translators: %s: название видео */
			? sprintf( __( 'Воспроизвести видео: %s', 'nb-video-embed' ), $label )
			: __( 'Воспроизвести видео', 'nb-video-embed' );

		$is_list = ( 0 === strpos( (string) $id, 'list:' ) );
		$cover   = '';
		$has     = false;
		if ( $s['cover_use'] && ! $preview && ! $is_list ) {
			$c = Nbve_Covers::info( $id );
			if ( $c ) {
				$alt   = ( 'none' === $s['alt_mode'] ) ? '' : ( '' !== trim( (string) $post_title ) ? trim( (string) $post_title ) : $label );
				$cover = '<img class="nbve__cover" src="' . esc_url( $c['url'] ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async" width="' . (int) $c['w'] . '" height="' . (int) $c['h'] . '">';
				$has   = true;
			} else {
				Nbve_Covers::maybe_enqueue( $id );
			}
		}

		$cls = 'nbve';
		if ( 'max' === $s['width_mode'] ) {
			$cls .= ' nbve--max';
		} elseif ( 'full' === $s['width_mode'] ) {
			$cls .= ' nbve--full';
		}
		$pill = ( 'pill' === $s['btn_shape'] );
		if ( $pill ) {
			$cls .= ' nbve--pill';
		}
		if ( 'bottom' === $s['note_pos'] ) {
			$cls .= ' nbve--note-bottom';
		}

		$title_text = ( '' !== $s['title_text'] ) ? $s['title_text'] : __( 'Смотреть видео', 'nb-video-embed' );
		$icon_inner = $pill ? esc_html( $title_text ) : '';
		$title_html = ( ! $pill && $s['title_on'] ) ? '<span class="nbve__title">' . esc_html( $title_text ) . '</span>' : '';
		$note_html  = ( $s['note_on'] && '' !== $s['note_text'] ) ? '<span class="nbve__note">' . esc_html( $s['note_text'] ) . '</span>' : '';

		$html  = '<div class="' . esc_attr( $cls ) . '">';
		$html .= '<button type="button" class="nbve__play' . ( $has ? ' has-cover' : '' ) . '" ' . ( $is_list ? 'data-nbve-list="' . esc_attr( substr( $id, 5 ) ) . '"' : 'data-nbve="' . esc_attr( $id ) . '"' ) . ( $start > 0 ? ' data-start="' . (int) $start . '"' : '' ) . ' data-title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( $aria ) . '">';
		$html .= $cover . '<span class="nbve__icon">' . $icon_inner . '</span>' . $title_html . $note_html;
		$html .= '</button>';
		if ( ! $preview ) {
			$html .= '<noscript><a class="nbve__ns" href="' . esc_url( $is_list ? 'https://www.youtube.com/playlist?list=' . substr( $id, 5 ) : 'https://www.youtube.com/watch?v=' . $id . ( $start > 0 ? '&t=' . (int) $start . 's' : '' ) ) . '" rel="noopener">' . esc_html__( 'Смотреть на YouTube', 'nb-video-embed' ) . '</a></noscript>';
		}
		$html .= '</div>';
		return $html;
	}

	/**
	 * Печать inline <style> и <script> (wp_footer). Без запросов, без jQuery.
	 *
	 * @param bool $with_js Печатать ли JS (в предпросмотре админки не нужен).
	 */
	public static function print_assets( $with_js = true ) {
		if ( ! self::$used || self::$printed ) {
			return;
		}
		self::$printed = true;
		try {
			echo '<style id="nbve-css">' . Nbve_Settings::css() . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- CSS очищен в Nbve_Settings.
			if ( $with_js ) {
				$s   = Nbve_Settings::get();
				$q   = array();
				if ( $s['autoplay'] ) {
					$q[] = 'autoplay=1';
				}
				if ( $s['rel0'] ) {
					$q[] = 'rel=0';
				}
				$cfg = array(
					'host'    => $s['nocookie'] ? 'www.youtube-nocookie.com' : 'www.youtube.com',
					'q'       => implode( '&', $q ),
					'loading' => $s['iframe_loading'],
					'label'   => __( 'Видео YouTube', 'nb-video-embed' ),
				);
				$js_file = NBVE_DIR . 'assets/front.js';
				$js      = is_readable( $js_file ) ? (string) file_get_contents( $js_file ) : '';
				$js      = str_ireplace( '</script', '', $js );
				echo '<script id="nbve-js">window.nbveCfg=' . wp_json_encode( $cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE ) . ';' . $js . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
			}
		} catch ( \Throwable $e ) {
			return;
		}
	}
}
