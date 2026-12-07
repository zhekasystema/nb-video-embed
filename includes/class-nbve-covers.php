<?php
/**
 * Обложки: скачивание на сервере в uploads/nbve/ID.jpg, очередь, cron, сканирование.
 *
 * @package NB_Video_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Nbve_Covers {

	const QUEUE_OPT  = 'nbve_queue';
	const FAILED_OPT = 'nbve_failed';
	const MAX_QUEUE  = 3000;
	const MAX_TRIES  = 5;
	const BATCH      = 10;

	/** Допустимый ID видео. */
	public static function valid_id( $id ) {
		return is_string( $id ) && 1 === preg_match( '~^[A-Za-z0-9_-]{6,20}$~', $id );
	}

	/** Каталог обложек (с косой чертой на конце). */
	public static function dir() {
		$u = wp_upload_dir( null, false );
		return trailingslashit( $u['basedir'] ) . 'nbve/';
	}

	/** URL каталога обложек. */
	public static function base_url() {
		$u = wp_upload_dir( null, false );
		return trailingslashit( set_url_scheme( $u['baseurl'] ) ) . 'nbve/';
	}

	/** Путь к файлу обложки (только по валидному ID). */
	public static function path( $id ) {
		return self::valid_id( $id ) ? self::dir() . $id . '.jpg' : '';
	}

	/** Есть ли файл обложки. */
	public static function has( $id ) {
		$f = self::path( $id );
		return '' !== $f && is_file( $f );
	}

	/**
	 * Данные обложки для разметки: url, ширина, высота — или null.
	 *
	 * @param string $id ID видео.
	 * @return array|null
	 */
	public static function info( $id ) {
		static $mem = array();
		if ( ! self::valid_id( $id ) ) {
			return null;
		}
		if ( array_key_exists( $id, $mem ) ) {
			return $mem[ $id ];
		}
		$file = self::path( $id );
		if ( ! is_file( $file ) ) {
			$mem[ $id ] = null;
			return null;
		}
		$mtime = (int) filemtime( $file );
		$key   = 'nbve_d_' . $id;
		$d     = get_transient( $key );
		if ( ! is_array( $d ) || ! isset( $d['m'], $d['w'], $d['h'] ) || (int) $d['m'] !== $mtime ) {
			$sz = @getimagesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( ! $sz || empty( $sz[0] ) || empty( $sz[1] ) ) {
				$mem[ $id ] = null;
				return null;
			}
			$d = array( 'w' => (int) $sz[0], 'h' => (int) $sz[1], 'm' => $mtime );
			set_transient( $key, $d, 30 * DAY_IN_SECONDS );
		}
		$mem[ $id ] = array(
			'url' => self::base_url() . $id . '.jpg?v=' . $mtime,
			'w'   => (int) $d['w'],
			'h'   => (int) $d['h'],
		);
		return $mem[ $id ];
	}

	/**
	 * Скачать обложку: maxresdefault, при неудаче hqdefault. Только на сервере.
	 *
	 * @param string $id    ID видео.
	 * @param bool   $force Перезаписать существующую.
	 * @param int    $timeout Таймаут запроса, с.
	 * @return array array( 'ok' => bool, 'msg' => string )
	 */
	public static function download( $id, $force = false, $timeout = 8 ) {
		if ( ! self::valid_id( $id ) ) {
			return array( 'ok' => false, 'msg' => 'bad id' );
		}
		$path = self::path( $id );
		if ( ! $force && is_file( $path ) ) {
			return array( 'ok' => true, 'msg' => 'exists' );
		}
		$dir = self::dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			return array( 'ok' => false, 'msg' => 'mkdir failed' );
		}
		if ( ! is_file( $dir . 'index.html' ) ) {
			@file_put_contents( $dir . 'index.html', '' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}

		$last = 'no response';
		foreach ( array( 'maxresdefault', 'hqdefault' ) as $name ) {
			$r = wp_safe_remote_get(
				'https://i.ytimg.com/vi/' . rawurlencode( $id ) . '/' . $name . '.jpg',
				array(
					'timeout'             => (int) $timeout,
					'redirection'         => 2,
					'limit_response_size' => 1048576,
					'user-agent'          => 'NB-Video-Embed/' . NBVE_VERSION . '; ' . home_url(),
				)
			);
			if ( is_wp_error( $r ) ) {
				$last = $r->get_error_message();
				continue;
			}
			if ( 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
				$last = $name . ': HTTP ' . (int) wp_remote_retrieve_response_code( $r );
				continue;
			}
			$body = (string) wp_remote_retrieve_body( $r );
			$len  = strlen( $body );
			if ( $len < 5120 || $len >= 1048576 ) {
				$last = $name . ': size ' . $len;
				continue;
			}
			$info = @getimagesizefromstring( $body ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( ! $info || IMAGETYPE_JPEG !== (int) $info[2] || (int) $info[0] < 120 ) {
				$last = $name . ': not jpeg';
				continue;
			}
			$tmp = $path . '.tmp';
			if ( false === @file_put_contents( $tmp, $body, LOCK_EX ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				return array( 'ok' => false, 'msg' => 'write failed' );
			}
			if ( ! @rename( $tmp, $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
				return array( 'ok' => false, 'msg' => 'rename failed' );
			}
			@chmod( $path, 0644 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			delete_transient( 'nbve_d_' . $id );
			do_action( 'nbve_cover_downloaded', $id, $path, $name );
			return array( 'ok' => true, 'msg' => $name );
		}
		return array( 'ok' => false, 'msg' => $last );
	}

	/** Очередь: id => array( n => попытки, f => перекачать ). */
	public static function queue() {
		$q = get_option( self::QUEUE_OPT, array() );
		return is_array( $q ) ? $q : array();
	}

	/** Список неудачных ID: id => время. */
	public static function failed() {
		$f = get_option( self::FAILED_OPT, array() );
		return is_array( $f ) ? $f : array();
	}

	/**
	 * Поставить ID в очередь.
	 *
	 * @param string[] $ids   ID.
	 * @param bool     $force Перекачивать существующие и игнорировать список неудач.
	 * @return int Сколько добавлено.
	 */
	public static function enqueue( $ids, $force = false ) {
		$q      = self::queue();
		$failed = self::failed();
		$added  = 0;
		$dirty  = false;
		foreach ( (array) $ids as $id ) {
			$id = (string) $id;
			if ( ! self::valid_id( $id ) || count( $q ) >= self::MAX_QUEUE ) {
				continue;
			}
			if ( isset( $q[ $id ] ) ) {
				if ( $force && empty( $q[ $id ]['f'] ) ) {
					$q[ $id ]['f'] = 1;
					$dirty         = true;
				}
				continue;
			}
			if ( ! $force && ( self::has( $id ) || isset( $failed[ $id ] ) ) ) {
				continue;
			}
			$q[ $id ] = array( 'n' => 0, 'f' => $force ? 1 : 0 );
			$added++;
			$dirty = true;
		}
		if ( $dirty ) {
			update_option( self::QUEUE_OPT, $q, false );
		}
		return $added;
	}

	/**
	 * Разбор очереди пачкой.
	 *
	 * @param int $limit    Сколько обложек за вызов.
	 * @param int $pause_us Пауза между скачиваниями, мкс.
	 * @return array array( done, failed, left )
	 */
	public static function process( $limit = self::BATCH, $pause_us = 300000 ) {
		$q      = self::queue();
		$failed = self::failed();
		$done   = 0;
		$bad    = 0;
		$n      = 0;
		$start  = microtime( true );

		foreach ( $q as $id => $e ) {
			if ( $n >= $limit || ( microtime( true ) - $start ) > 25 ) {
				break;
			}
			$id = (string) $id;
			if ( $n > 0 && $pause_us > 0 ) {
				usleep( (int) $pause_us );
			}
			$n++;
			$r = self::download( $id, ! empty( $e['f'] ) );
			unset( $q[ $id ] );
			if ( $r['ok'] ) {
				unset( $failed[ $id ] );
				$done++;
				continue;
			}
			$bad++;
			$tries = ( isset( $e['n'] ) ? (int) $e['n'] : 0 ) + 1;
			if ( $tries >= self::MAX_TRIES ) {
				$failed[ $id ] = time();
			} else {
				$q[ $id ] = array( 'n' => $tries, 'f' => ! empty( $e['f'] ) ? 1 : 0 ); // в конец очереди.
			}
		}
		update_option( self::QUEUE_OPT, $q, false );
		update_option( self::FAILED_OPT, $failed, false );
		return array( 'done' => $done, 'failed' => $bad, 'left' => count( $q ) );
	}

	/** Обложка, которой нет на диске, попадает в очередь (один раз; неудачные не повторяются). */
	public static function maybe_enqueue( $id ) {
		if ( self::valid_id( $id ) && ! self::has( $id ) ) {
			self::enqueue( array( $id ) );
		}
	}

	/** Количество файлов обложек. */
	public static function count_files() {
		$files = glob( self::dir() . '*.jpg' );
		return is_array( $files ) ? count( $files ) : 0;
	}

	/** ID существующих обложек (для «обновить все»). */
	public static function existing_ids() {
		$ids   = array();
		$files = glob( self::dir() . '*.jpg' );
		if ( is_array( $files ) ) {
			foreach ( $files as $f ) {
				$id = basename( $f, '.jpg' );
				if ( self::valid_id( $id ) ) {
					$ids[] = $id;
				}
			}
		}
		return $ids;
	}

	/**
	 * Сканирование записей пачками: найти ID видео и поставить в очередь.
	 *
	 * @param int $offset Смещение.
	 * @return array array( done, offset, found, queued, scanned )
	 */
	public static function scan( $offset = 0 ) {
		global $wpdb;
		$per   = 100;
		$types = Nbve_Plugin::allowed_post_types();
		if ( ! $types ) {
			return array( 'done' => true, 'offset' => 0, 'found' => 0, 'queued' => 0, 'scanned' => 0 );
		}
		$ph  = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$sql = "SELECT post_content FROM {$wpdb->posts} WHERE post_type IN ($ph) AND post_status NOT IN ('trash','auto-draft','inherit') AND post_content LIKE %s ORDER BY ID ASC LIMIT %d OFFSET %d"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$args = array_merge( $types, array( '%youtu%', $per, (int) $offset ) );
		$rows = $wpdb->get_col( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery
		$rows = is_array( $rows ) ? $rows : array();

		$ids = array();
		foreach ( $rows as $content ) {
			foreach ( Nbve_Parser::extract( (string) $content ) as $id ) {
				$ids[ $id ] = true;
			}
		}
		$queued = self::enqueue( array_keys( $ids ) );
		return array(
			'done'    => count( $rows ) < $per,
			'offset'  => (int) $offset + $per,
			'found'   => count( $ids ),
			'queued'  => $queued,
			'scanned' => count( $rows ),
		);
	}

	/** save_post: найти ID, скачать недостающие (до 10), остальное в очередь. */
	public static function on_save( $post_id, $post ) {
		try {
			if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
				return;
			}
			if ( ! $post || ! is_object( $post ) || empty( $post->post_content ) || false === stripos( $post->post_content, 'youtu' ) ) {
				return;
			}
			$s = Nbve_Settings::get();
			if ( ! $s['enabled'] || ! $s['cover_use'] || ! Nbve_Plugin::post_type_allowed( $post->post_type ) ) {
				return;
			}
			$missing = array();
			foreach ( Nbve_Parser::extract( $post->post_content ) as $id ) {
				if ( ! self::has( $id ) ) {
					$missing[] = $id;
				}
			}
			$now  = array_slice( $missing, 0, self::BATCH );
			$rest = array_slice( $missing, self::BATCH );
			foreach ( $now as $id ) {
				$r = self::download( $id, false, 5 );
				if ( ! $r['ok'] ) {
					$rest[] = $id;
				}
			}
			if ( $rest ) {
				self::enqueue( $rest );
			}
		} catch ( \Throwable $e ) {
			return;
		}
	}

	/** WP-Cron: пачка из очереди; если осталось — ещё одна через 5 минут. */
	public static function cron() {
		try {
			if ( ! Nbve_Settings::get( 'enabled' ) || ! Nbve_Settings::get( 'cover_use' ) ) {
				return;
			}
			$r = self::process( self::BATCH, 500000 );
			if ( $r['left'] > 0 && ! wp_next_scheduled( 'nbve_cron_more' ) ) {
				wp_schedule_single_event( time() + 300, 'nbve_cron_more' );
			}
		} catch ( \Throwable $e ) {
			return;
		}
	}
}
