<?php
/**
 * Страница «Настройки → NB Video», AJAX для обложек.
 *
 * @package NB_Video_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Nbve_Admin {

	const PAGE = 'nbve';

	/** @var string */
	private static $hook = '';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'wp_ajax_nbve_scan', array( __CLASS__, 'ajax_scan' ) );
		add_action( 'wp_ajax_nbve_fetch', array( __CLASS__, 'ajax_fetch' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( NBVE_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function menu() {
		self::$hook = (string) add_options_page(
			__( 'NB Video Embed', 'nb-video-embed' ),
			__( 'NB Video', 'nb-video-embed' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'page' )
		);
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Настройки', 'nb-video-embed' ) . '</a>' );
		return $links;
	}

	/** Подписи разделов. */
	private static function sections() {
		return array(
			'general'  => __( 'Основное', 'nb-video-embed' ),
			'note'     => __( 'Приписка про IP-адрес', 'nb-video-embed' ),
			'title'    => __( 'Заголовок на кнопке', 'nb-video-embed' ),
			'button'   => __( 'Кнопка play', 'nb-video-embed' ),
			'plate'    => __( 'Плашка', 'nb-video-embed' ),
			'cover'    => __( 'Обложка', 'nb-video-embed' ),
			'player'   => __( 'Плеер', 'nb-video-embed' ),
			'advanced' => __( 'Дополнительно', 'nb-video-embed' ),
		);
	}

	/** Подписи полей: label, help, options. */
	private static function meta() {
		return array(
			'enabled'        => array( 'label' => __( 'Включить плагин', 'nb-video-embed' ), 'help' => __( 'Заменять видео YouTube в записях на плашку без запросов до клика.', 'nb-video-embed' ) ),
			'mode'           => array( 'label' => __( 'Режим подмены', 'nb-video-embed' ), 'options' => array(
				'all'   => __( 'Все видео (iframe, ссылки, [embed], блоки WordPress с обёртками)', 'nb-video-embed' ),
				'basic' => __( 'Только iframe и отдельные ссылки (обёртки темы остаются)', 'nb-video-embed' ),
			) ),
			'apply_pages'    => array( 'label' => __( 'Страницы', 'nb-video-embed' ), 'help' => __( 'Работать и на страницах (page).', 'nb-video-embed' ) ),
			'apply_cpt'      => array( 'label' => __( 'Другие типы записей', 'nb-video-embed' ), 'help' => __( 'Работать и в произвольных типах записей (CPT).', 'nb-video-embed' ) ),
			'note_on'        => array( 'label' => __( 'Показывать приписку', 'nb-video-embed' ), 'help' => __( 'Текст о том, что при запуске YouTube получит IP-адрес.', 'nb-video-embed' ) ),
			'note_text'      => array( 'label' => __( 'Текст приписки', 'nb-video-embed' ) ),
			'note_size'      => array( 'label' => __( 'Размер шрифта', 'nb-video-embed' ) ),
			'note_color'     => array( 'label' => __( 'Цвет', 'nb-video-embed' ) ),
			'note_pos'       => array( 'label' => __( 'Позиция', 'nb-video-embed' ), 'options' => array(
				'below'  => __( 'Под кнопкой', 'nb-video-embed' ),
				'bottom' => __( 'Внизу плашки', 'nb-video-embed' ),
			) ),
			'title_on'       => array( 'label' => __( 'Показывать заголовок', 'nb-video-embed' ), 'help' => __( 'Надпись над припиской. У кнопки-«таблетки» текст всегда внутри кнопки.', 'nb-video-embed' ) ),
			'title_text'     => array( 'label' => __( 'Текст заголовка', 'nb-video-embed' ) ),
			'btn_shape'      => array( 'label' => __( 'Форма', 'nb-video-embed' ), 'options' => array(
				'circle'  => __( 'Круг', 'nb-video-embed' ),
				'rounded' => __( 'Скруглённый квадрат', 'nb-video-embed' ),
				'pill'    => __( '«Таблетка» с текстом', 'nb-video-embed' ),
			) ),
			'btn_size'       => array( 'label' => __( 'Размер', 'nb-video-embed' ) ),
			'btn_bg'         => array( 'label' => __( 'Цвет фона', 'nb-video-embed' ) ),
			'btn_icon'       => array( 'label' => __( 'Цвет иконки', 'nb-video-embed' ) ),
			'btn_hover'      => array( 'label' => __( 'Цвет при наведении', 'nb-video-embed' ) ),
			'btn_opacity'    => array( 'label' => __( 'Непрозрачность подложки кнопки', 'nb-video-embed' ), 'help' => __( '100% — сплошная.', 'nb-video-embed' ) ),
			'width_mode'     => array( 'label' => __( 'Ширина плашки', 'nb-video-embed' ), 'options' => array(
				'text' => __( 'По ширине текста (100%)', 'nb-video-embed' ),
				'full' => __( 'На всю ширину окна', 'nb-video-embed' ),
				'max'  => __( 'Максимальная ширина (px)', 'nb-video-embed' ),
			) ),
			'width_max'      => array( 'label' => __( 'Максимальная ширина', 'nb-video-embed' ), 'help' => __( 'Работает при режиме «Максимальная ширина».', 'nb-video-embed' ) ),
			'ratio'          => array( 'label' => __( 'Соотношение сторон', 'nb-video-embed' ), 'options' => array(
				'16/9'   => '16:9',
				'2/1'    => '2:1',
				'21/9'   => '21:9',
				'custom' => __( 'Своё', 'nb-video-embed' ),
			) ),
			'ratio_custom'   => array( 'label' => __( 'Своё соотношение', 'nb-video-embed' ), 'help' => __( 'Например 4/3. Используется при выборе «Своё».', 'nb-video-embed' ) ),
			'max_height'     => array( 'label' => __( 'Максимальная высота', 'nb-video-embed' ), 'help' => __( '0 — без ограничения.', 'nb-video-embed' ) ),
			'radius'         => array( 'label' => __( 'Радиус углов', 'nb-video-embed' ) ),
			'shadow'         => array( 'label' => __( 'Тень', 'nb-video-embed' ), 'help' => __( 'Добавить тень плашке.', 'nb-video-embed' ) ),
			'bg'             => array( 'label' => __( 'Цвет фона без обложки', 'nb-video-embed' ) ),
			'cover_dim'      => array( 'label' => __( 'Затемнение поверх обложки', 'nb-video-embed' ), 'help' => __( '0–80%.', 'nb-video-embed' ) ),
			'cover_use'      => array( 'label' => __( 'Использовать обложку', 'nb-video-embed' ), 'help' => __( 'Без обложки показывается тёмная плашка.', 'nb-video-embed' ) ),
			'cover_fit'      => array( 'label' => __( 'Вписывание (object-fit)', 'nb-video-embed' ), 'options' => array(
				'cover'   => __( 'Заполнить (cover)', 'nb-video-embed' ),
				'contain' => __( 'Вписать целиком (contain)', 'nb-video-embed' ),
			) ),
			'alt_mode'       => array( 'label' => __( 'Атрибут alt обложки', 'nb-video-embed' ), 'options' => array(
				'title' => __( 'Заголовок записи', 'nb-video-embed' ),
				'none'  => __( 'Ничего не подставлять (пустой alt)', 'nb-video-embed' ),
			) ),
			'delete_covers'  => array( 'label' => __( 'При удалении плагина', 'nb-video-embed' ), 'help' => __( 'Удалить папку uploads/nbve с обложками.', 'nb-video-embed' ) ),
			'autoplay'       => array( 'label' => __( 'Автозапуск после клика', 'nb-video-embed' ), 'help' => __( 'autoplay=1', 'nb-video-embed' ) ),
			'rel0'           => array( 'label' => __( 'Без рекомендаций с чужих каналов', 'nb-video-embed' ), 'help' => __( 'rel=0', 'nb-video-embed' ) ),
			'nocookie'       => array( 'label' => __( 'Домен youtube-nocookie.com', 'nb-video-embed' ), 'help' => __( 'Рекомендуется: меньше cookie до взаимодействия с плеером.', 'nb-video-embed' ) ),
			'iframe_loading' => array( 'label' => __( 'Атрибут loading у iframe', 'nb-video-embed' ), 'options' => array(
				'lazy'  => 'lazy',
				'eager' => 'eager',
			) ),
			'custom_css'     => array( 'label' => __( 'Свой CSS', 'nb-video-embed' ), 'help' => __( 'Добавляется после стилей плагина. Теги и @import удаляются.', 'nb-video-embed' ) ),
		);
	}

	public static function register() {
		register_setting(
			Nbve_Settings::GROUP,
			Nbve_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Nbve_Settings', 'sanitize' ),
				'default'           => Nbve_Settings::defaults(),
			)
		);
		foreach ( self::sections() as $id => $title ) {
			add_settings_section( 'nbve_' . $id, $title, '__return_false', self::PAGE );
		}
		$meta = self::meta();
		foreach ( Nbve_Settings::schema() as $key => $sch ) {
			add_settings_field(
				'nbve_' . $key,
				$meta[ $key ]['label'],
				array( __CLASS__, 'field' ),
				self::PAGE,
				'nbve_' . $sch['section'],
				array( 'key' => $key, 'label_for' => 'nbve-' . $key )
			);
		}
	}

	/** Вывод одного поля. */
	public static function field( $args ) {
		$key  = $args['key'];
		$sch  = Nbve_Settings::schema();
		$sch  = $sch[ $key ];
		$meta = self::meta();
		$meta = $meta[ $key ];
		$vals = Nbve_Settings::saved();
		$val  = $vals[ $key ];
		$name = Nbve_Settings::OPTION . '[' . $key . ']';
		$id   = 'nbve-' . $key;
		$help = isset( $meta['help'] ) ? $meta['help'] : '';

		switch ( $sch['type'] ) {
			case 'checkbox':
				printf(
					'<label><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( 1, (int) $val, false ),
					esc_html( $help )
				);
				return;

			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $meta['options'] as $ov => $ol ) {
					echo '<option value="' . esc_attr( $ov ) . '"' . selected( (string) $val, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				echo '</select>';
				break;

			case 'number':
				printf(
					'<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$d" min="%4$d" max="%5$d" step="1"> %6$s',
					esc_attr( $id ),
					esc_attr( $name ),
					(int) $val,
					(int) $sch['min'],
					(int) $sch['max'],
					esc_html( $sch['unit'] )
				);
				break;

			case 'color':
				printf( '<input type="color" id="%1$s" name="%2$s" value="%3$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $val ) );
				break;

			case 'css':
				printf( '<textarea id="%1$s" name="%2$s" rows="6" class="large-text code">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $val ) );
				break;

			default: // text, ratio.
				printf( '<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( $val ) );
		}
		if ( '' !== $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'NB Video Embed', 'nb-video-embed' ) . '</h1>';
		echo '<p>' . esc_html__( 'До клика на странице нет запросов к youtube, ytimg и google. Плеер вставляется по клику.', 'nb-video-embed' ) . '</p>';

		echo '<form method="post" action="options.php">';
		settings_fields( Nbve_Settings::GROUP );
		do_settings_sections( self::PAGE );
		submit_button();
		echo '</form>';

		// Обложки.
		$failed = count( Nbve_Covers::failed() );
		echo '<hr><h2>' . esc_html__( 'Обложки', 'nb-video-embed' ) . '</h2>';
		printf(
			'<p id="nbve-stat">%s</p>',
			esc_html(
				sprintf(
					/* translators: 1: файлов, 2: в очереди, 3: с ошибками */
					__( 'Обложек на диске: %1$d. В очереди: %2$d. С ошибками: %3$d.', 'nb-video-embed' ),
					Nbve_Covers::count_files(),
					count( Nbve_Covers::queue() ),
					$failed
				)
			)
		);
		echo '<p><label><input type="checkbox" id="nbve-force" value="1"> ' . esc_html__( 'Перекачать и уже скачанные', 'nb-video-embed' ) . '</label></p>';
		echo '<p><button type="button" class="button" id="nbve-scan">' . esc_html__( 'Просканировать все записи', 'nb-video-embed' ) . '</button> ';
		echo '<button type="button" class="button button-primary" id="nbve-fetch">' . esc_html__( 'Скачать/обновить обложки', 'nb-video-embed' ) . '</button></p>';
		echo '<p><progress id="nbve-bar" max="100" value="0" style="width:320px" hidden></progress></p>';
		echo '<p id="nbve-log" role="status" aria-live="polite"></p>';

		// Предпросмотр по сохранённым настройкам.
		echo '<hr><h2>' . esc_html__( 'Предпросмотр', 'nb-video-embed' ) . '</h2><div style="max-width:900px">';
		echo Nbve_Render::box( 'preview0000', __( 'Пример видео', 'nb-video-embed' ), '', true ); // phpcs:ignore WordPress.Security.EscapeOutput -- разметка собрана в Nbve_Render с экранированием.
		Nbve_Render::print_assets( false );
		echo '</div></div>';
	}

	public static function assets( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}
		wp_enqueue_script( 'nbve-admin', plugins_url( 'assets/admin.js', NBVE_FILE ), array(), NBVE_VERSION, true );
		wp_localize_script(
			'nbve-admin',
			'nbveAdmin',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'nbve_admin' ),
				'i18n'  => array(
					'scanning' => __( 'Сканирование записей… просмотрено: %s', 'nb-video-embed' ),
					'scanned'  => __( 'Сканирование завершено. Найдено видео: %1$s, поставлено в очередь: %2$s.', 'nb-video-embed' ),
					'fetching' => __( 'Скачивание… осталось: %s', 'nb-video-embed' ),
					'fetched'  => __( 'Готово. Скачано: %1$s, ошибок: %2$s, осталось: %3$s.', 'nb-video-embed' ),
					'error'    => __( 'Ошибка запроса. Повторите позже.', 'nb-video-embed' ),
				),
			)
		);
	}

	public static function notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( get_transient( 'nbve_flush_hint' ) && $screen && self::$hook === $screen->id ) {
			delete_transient( 'nbve_flush_hint' );
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'Настройки изменены. Если на сайте работает кеш-плагин, очистите кеш вручную, чтобы страницы получили новую разметку и стили.', 'nb-video-embed' ) . '</p></div>';
		}
	}

	/** Общая проверка AJAX. */
	private static function guard() {
		if ( ! check_ajax_referer( 'nbve_admin', 'nonce', false ) ) {
			wp_send_json_error( array( 'msg' => 'nonce' ), 403 );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'msg' => 'cap' ), 403 );
		}
	}

	public static function ajax_scan() {
		self::guard();
		try {
			$offset = isset( $_POST['offset'] ) ? absint( wp_unslash( $_POST['offset'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- проверен в guard().
			wp_send_json_success( Nbve_Covers::scan( $offset ) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'msg' => 'scan failed' ), 500 );
		}
	}

	public static function ajax_fetch() {
		self::guard();
		try {
			if ( ! empty( $_POST['init'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$force  = ! empty( $_POST['force'] );
				$failed = array_keys( Nbve_Covers::failed() );
				delete_option( Nbve_Covers::FAILED_OPT );
				Nbve_Covers::enqueue( array_map( 'strval', $failed ), false );
				if ( $force ) {
					Nbve_Covers::enqueue( Nbve_Covers::existing_ids(), true );
				}
			}
			$r           = Nbve_Covers::process( Nbve_Covers::BATCH, 200000 );
			$r['covers'] = Nbve_Covers::count_files();
			wp_send_json_success( $r );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'msg' => 'fetch failed' ), 500 );
		}
	}
}
