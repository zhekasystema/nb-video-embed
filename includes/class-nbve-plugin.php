<?php
/**
 * Подключение хуков.
 *
 * @package NB_Video_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Nbve_Plugin {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );
		// Приоритет 25: после autoembed (8), wpautop (10) и make_clickable (9).
		add_filter( 'the_content', array( __CLASS__, 'filter_content' ), 25 );
		add_filter( 'pre_oembed_result', array( __CLASS__, 'pre_oembed' ), 10, 3 );
		// Обёртка без аргументов: если кто-то вызывает do_action( 'wp_footer', ... ) с параметром, JS не должен пропасть.
		add_action(
			'wp_footer',
			function () {
				Nbve_Render::print_assets( true );
			},
			20
		);
		add_action( 'save_post', array( 'Nbve_Covers', 'on_save' ), 20, 2 );
		add_action( 'nbve_cron', array( 'Nbve_Covers', 'cron' ) );
		add_action( 'nbve_cron_more', array( 'Nbve_Covers', 'cron' ) );
		add_action( 'admin_init', array( __CLASS__, 'ensure_cron' ) );

		if ( is_admin() ) {
			Nbve_Admin::init();
		}
	}

	public static function load_textdomain() {
		load_plugin_textdomain( 'nb-video-embed', false, dirname( plugin_basename( NBVE_FILE ) ) . '/languages' );
	}

	public static function activate() {
		if ( false === get_option( Nbve_Settings::OPTION, false ) ) {
			add_option( Nbve_Settings::OPTION, Nbve_Settings::defaults() );
		}
		self::ensure_cron();
		// Кеш чужих плагинов не трогаем — только подсказка в настройках.
		set_transient( 'nbve_flush_hint', 1, DAY_IN_SECONDS );
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'nbve_cron' );
		wp_clear_scheduled_hook( 'nbve_cron_more' );
	}

	public static function ensure_cron() {
		if ( ! wp_next_scheduled( 'nbve_cron' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'nbve_cron' );
		}
	}

	/** Типы записей, для которых включена подмена. */
	public static function allowed_post_types() {
		$s     = Nbve_Settings::get();
		$types = array( 'post' );
		if ( $s['apply_pages'] ) {
			$types[] = 'page';
		}
		if ( $s['apply_cpt'] ) {
			$others = get_post_types( array( 'public' => true ), 'names' );
			foreach ( (array) $others as $t ) {
				if ( ! in_array( $t, array( 'post', 'page', 'attachment' ), true ) ) {
					$types[] = $t;
				}
			}
		}
		return $types;
	}

	/** Разрешён ли тип записи. */
	public static function post_type_allowed( $type ) {
		if ( ! is_string( $type ) || '' === $type ) {
			return true;
		}
		return in_array( $type, self::allowed_post_types(), true );
	}

	/** Фильтр the_content. */
	public static function filter_content( $content ) {
		if ( ! is_string( $content ) || false === stripos( $content, 'youtu' ) ) {
			return $content;
		}
		try {
			$s = Nbve_Settings::get();
			if ( ! $s['enabled'] ) {
				return $content;
			}
			if ( ( isset( $GLOBALS['wp_query'] ) && is_feed() ) || ( is_admin() && ! wp_doing_ajax() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
				return $content;
			}
			// Сниппеты/описания чистят теги — подпись плашки попала бы в текст.
			if ( doing_filter( 'get_the_excerpt' ) || doing_filter( 'the_excerpt' ) ) {
				return $content;
			}
			$type = get_post_type();
			if ( $type && ! self::post_type_allowed( $type ) ) {
				return $content;
			}

			$post_title = '';
			if ( get_the_ID() ) {
				$post_title = wp_strip_all_tags( get_the_title() );
			}
			$render = function ( $id, $title, $start = 0 ) use ( $post_title ) {
				return Nbve_Render::box( $id, $title, $post_title, false, $start );
			};
			$new = Nbve_Parser::replace( $content, $render, $s['mode'] );
			$new = apply_filters( 'nbve_replace_html', $new, $content, $s );
			return is_string( $new ) ? $new : $content;
		} catch ( \Throwable $e ) {
			return $content;
		}
	}

	/**
	 * Не ходим на сервер oEmbed за ссылкой на YouTube: отдаём нейтральный iframe,
	 * который на выходе заменяется плашкой (и в кеше oEmbed остаётся не разметка плашки).
	 */
	public static function pre_oembed( $result, $url, $args ) {
		if ( null !== $result || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return $result;
		}
		try {
			$s = Nbve_Settings::get();
			if ( ! $s['enabled'] || 'all' !== $s['mode'] ) {
				return $result;
			}
			$id = Nbve_Parser::id_from_url( (string) $url );
			if ( $id ) {
				return '<iframe src="https://www.youtube-nocookie.com/embed/' . esc_attr( $id ) . '" allowfullscreen></iframe>';
			}
		} catch ( \Throwable $e ) {
			return $result;
		}
		return $result;
	}
}
