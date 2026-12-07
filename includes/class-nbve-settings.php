<?php
/**
 * Настройки: значения по умолчанию, схема, очистка, сборка CSS.
 *
 * @package NB_Video_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Nbve_Settings {

	const OPTION = 'nbve_settings';
	const GROUP  = 'nbve';

	/** @var array|null */
	private static $cache = null;

	/**
	 * Значения по умолчанию. Без __(): вызывается рано, строки редактируются в настройках.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'        => 1,
			'mode'           => 'all',
			'apply_pages'    => 1,
			'apply_cpt'      => 0,
			'note_on'        => 1,
			'note_text'      => 'При запуске YouTube получит ваш IP-адрес',
			'note_size'      => 13,
			'note_color'     => '#d5dee4',
			'note_pos'       => 'below',
			'title_on'       => 1,
			'title_text'     => 'Смотреть видео',
			'btn_shape'      => 'circle',
			'btn_size'       => 68,
			'btn_bg'         => '#0b6fa4',
			'btn_icon'       => '#ffffff',
			'btn_hover'      => '#0a5a85',
			'btn_opacity'    => 100,
			'width_mode'     => 'text',
			'width_max'      => 800,
			'ratio'          => '2/1',
			'ratio_custom'   => '4/3',
			'max_height'     => 380,
			'radius'         => 10,
			'shadow'         => 0,
			'bg'             => '#1f2a33',
			'cover_dim'      => 70,
			'cover_use'      => 1,
			'cover_fit'      => 'cover',
			'alt_mode'       => 'title',
			'delete_covers'  => 0,
			'autoplay'       => 1,
			'rel0'           => 1,
			'nocookie'       => 1,
			'iframe_loading' => 'lazy',
			'custom_css'     => '',
		);
	}

	/**
	 * Схема: тип и допустимые значения. Подписи — в Nbve_Admin.
	 *
	 * @return array
	 */
	public static function schema() {
		return array(
			'enabled'        => array( 'type' => 'checkbox', 'section' => 'general' ),
			'mode'           => array( 'type' => 'select', 'section' => 'general', 'values' => array( 'all', 'basic' ) ),
			'apply_pages'    => array( 'type' => 'checkbox', 'section' => 'general' ),
			'apply_cpt'      => array( 'type' => 'checkbox', 'section' => 'general' ),
			'note_on'        => array( 'type' => 'checkbox', 'section' => 'note' ),
			'note_text'      => array( 'type' => 'text', 'section' => 'note' ),
			'note_size'      => array( 'type' => 'number', 'section' => 'note', 'min' => 10, 'max' => 24, 'unit' => 'px' ),
			'note_color'     => array( 'type' => 'color', 'section' => 'note' ),
			'note_pos'       => array( 'type' => 'select', 'section' => 'note', 'values' => array( 'below', 'bottom' ) ),
			'title_on'       => array( 'type' => 'checkbox', 'section' => 'title' ),
			'title_text'     => array( 'type' => 'text', 'section' => 'title' ),
			'btn_shape'      => array( 'type' => 'select', 'section' => 'button', 'values' => array( 'circle', 'rounded', 'pill' ) ),
			'btn_size'       => array( 'type' => 'number', 'section' => 'button', 'min' => 36, 'max' => 160, 'unit' => 'px' ),
			'btn_bg'         => array( 'type' => 'color', 'section' => 'button' ),
			'btn_icon'       => array( 'type' => 'color', 'section' => 'button' ),
			'btn_hover'      => array( 'type' => 'color', 'section' => 'button' ),
			'btn_opacity'    => array( 'type' => 'number', 'section' => 'button', 'min' => 20, 'max' => 100, 'unit' => '%' ),
			'width_mode'     => array( 'type' => 'select', 'section' => 'plate', 'values' => array( 'text', 'full', 'max' ) ),
			'width_max'      => array( 'type' => 'number', 'section' => 'plate', 'min' => 200, 'max' => 2000, 'unit' => 'px' ),
			'ratio'          => array( 'type' => 'select', 'section' => 'plate', 'values' => array( '16/9', '2/1', '21/9', 'custom' ) ),
			'ratio_custom'   => array( 'type' => 'ratio', 'section' => 'plate' ),
			'max_height'     => array( 'type' => 'number', 'section' => 'plate', 'min' => 0, 'max' => 2000, 'unit' => 'px' ),
			'radius'         => array( 'type' => 'number', 'section' => 'plate', 'min' => 0, 'max' => 60, 'unit' => 'px' ),
			'shadow'         => array( 'type' => 'checkbox', 'section' => 'plate' ),
			'bg'             => array( 'type' => 'color', 'section' => 'plate' ),
			'cover_dim'      => array( 'type' => 'number', 'section' => 'plate', 'min' => 0, 'max' => 80, 'unit' => '%' ),
			'cover_use'      => array( 'type' => 'checkbox', 'section' => 'cover' ),
			'cover_fit'      => array( 'type' => 'select', 'section' => 'cover', 'values' => array( 'cover', 'contain' ) ),
			'alt_mode'       => array( 'type' => 'select', 'section' => 'cover', 'values' => array( 'title', 'none' ) ),
			'delete_covers'  => array( 'type' => 'checkbox', 'section' => 'cover' ),
			'autoplay'       => array( 'type' => 'checkbox', 'section' => 'player' ),
			'rel0'           => array( 'type' => 'checkbox', 'section' => 'player' ),
			'nocookie'       => array( 'type' => 'checkbox', 'section' => 'player' ),
			'iframe_loading' => array( 'type' => 'select', 'section' => 'player', 'values' => array( 'lazy', 'eager' ) ),
			'custom_css'     => array( 'type' => 'css', 'section' => 'advanced' ),
		);
	}

	/**
	 * Очистка массива значений по схеме (и для сохранения, и для чтения).
	 *
	 * @param mixed $in Входные данные.
	 * @return array
	 */
	public static function clean( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$def = self::defaults();
		$out = array();

		foreach ( self::schema() as $key => $sch ) {
			$v = array_key_exists( $key, $in ) ? $in[ $key ] : null;
			$d = $def[ $key ];

			switch ( $sch['type'] ) {
				case 'checkbox':
					$out[ $key ] = ( ! empty( $v ) && '0' !== $v ) ? 1 : 0;
					break;

				case 'select':
					$out[ $key ] = ( is_string( $v ) && in_array( $v, $sch['values'], true ) ) ? $v : $d;
					break;

				case 'number':
					if ( is_numeric( $v ) ) {
						$n = (int) $v;
						$n = max( $sch['min'], min( $sch['max'], $n ) );
					} else {
						$n = $d;
					}
					$out[ $key ] = $n;
					break;

				case 'color':
					$c           = is_string( $v ) ? sanitize_hex_color( $v ) : null;
					$out[ $key ] = $c ? strtolower( $c ) : $d;
					break;

				case 'text':
					$t           = is_string( $v ) ? sanitize_text_field( $v ) : $d;
					$out[ $key ] = mb_substr( $t, 0, 200 );
					break;

				case 'ratio':
					$out[ $key ] = self::clean_ratio( $v, $d );
					break;

				case 'css':
					$out[ $key ] = self::clean_css( $v );
					break;

				default:
					$out[ $key ] = $d;
			}
		}
		return $out;
	}

	/**
	 * Соотношение сторон «W/H» или «W:H» -> «W/H».
	 *
	 * @param mixed  $v Значение.
	 * @param string $d По умолчанию.
	 * @return string
	 */
	private static function clean_ratio( $v, $d ) {
		if ( is_string( $v ) && preg_match( '~^\s*(\d{1,3})\s*[/:]\s*(\d{1,3})\s*$~', $v, $m ) && (int) $m[1] > 0 && (int) $m[2] > 0 ) {
			return (int) $m[1] . '/' . (int) $m[2];
		}
		return $d;
	}

	/**
	 * Свой CSS: без тегов, без @import (внешние запросы нарушают смысл плагина), до 5000 знаков.
	 *
	 * @param mixed $v Значение.
	 * @return string
	 */
	private static function clean_css( $v ) {
		if ( ! is_string( $v ) ) {
			return '';
		}
		$v = wp_strip_all_tags( $v );
		$v = str_ireplace( array( '</style', '@import', 'expression(', 'javascript:' ), '', $v );
		return trim( mb_substr( $v, 0, 5000 ) );
	}

	/**
	 * Callback register_setting.
	 *
	 * @param mixed $in Входные данные.
	 * @return array
	 */
	public static function sanitize( $in ) {
		set_transient( 'nbve_flush_hint', 1, DAY_IN_SECONDS );
		self::$cache = null;
		return self::clean( $in );
	}

	/**
	 * Сохранённые значения (без фильтра) — для формы.
	 *
	 * @return array
	 */
	public static function saved() {
		$saved = get_option( self::OPTION, array() );
		return self::clean( wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() ) );
	}

	/**
	 * Рабочие значения (с фильтром nbve_settings).
	 *
	 * @param string|null $key Ключ или null — весь массив.
	 * @return mixed
	 */
	public static function get( $key = null ) {
		if ( null === self::$cache ) {
			$s = apply_filters( 'nbve_settings', self::saved() );
			self::$cache = self::clean( is_array( $s ) ? wp_parse_args( $s, self::defaults() ) : self::saved() );
		}
		if ( null === $key ) {
			return self::$cache;
		}
		return isset( self::$cache[ $key ] ) ? self::$cache[ $key ] : null;
	}

	/**
	 * Hex + прозрачность -> rgba().
	 *
	 * @param string $hex   Цвет.
	 * @param float  $alpha 0..1.
	 * @return string
	 */
	public static function rgba( $hex, $alpha ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			$hex = '000000';
		}
		return sprintf(
			'rgba(%d,%d,%d,%s)',
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) ),
			number_format( (float) $alpha, 2, '.', '' )
		);
	}

	/**
	 * Итоговый CSS: переменные + статика из assets/front.css + свой CSS. Всё в одну строку.
	 *
	 * @return string
	 */
	public static function css() {
		$s = self::get();

		$ratio = ( 'custom' === $s['ratio'] ) ? $s['ratio_custom'] : $s['ratio'];
		$parts = explode( '/', $ratio );
		$rw    = isset( $parts[0] ) ? (float) $parts[0] : 16;
		$rh    = isset( $parts[1] ) ? (float) $parts[1] : 9;
		// На узких экранах слишком широкие плашки (2/1, 21/9) делаем 16/9.
		$ratio_m = ( $rh > 0 && ( $rw / $rh ) > ( 16 / 9 + 0.001 ) ) ? '16/9' : $ratio;

		if ( 'circle' === $s['btn_shape'] ) {
			$bradius = '50%';
		} elseif ( 'rounded' === $s['btn_shape'] ) {
			$bradius = (int) round( $s['btn_size'] * 0.22 ) . 'px';
		} else {
			$bradius = '999px';
		}

		$alpha = $s['btn_opacity'] / 100;
		$vars  = array(
			'--nbve-ratio'   => $ratio,
			'--nbve-ratio-m' => $ratio_m,
			'--nbve-maxh'    => $s['max_height'] > 0 ? $s['max_height'] . 'px' : 'none',
			'--nbve-maxw'    => $s['width_max'] . 'px',
			'--nbve-radius'  => $s['radius'] . 'px',
			'--nbve-shadow'  => $s['shadow'] ? '0 6px 24px rgba(0,0,0,.28)' : 'none',
			'--nbve-bg'      => $s['bg'],
			'--nbve-dim'     => number_format( $s['cover_dim'] / 100, 2, '.', '' ),
			'--nbve-fit'     => $s['cover_fit'],
			'--nbve-bsize'   => $s['btn_size'] . 'px',
			'--nbve-bradius' => $bradius,
			'--nbve-bbg'     => self::rgba( $s['btn_bg'], $alpha ),
			'--nbve-bhover'  => self::rgba( $s['btn_hover'], $alpha ),
			'--nbve-bicon'   => $s['btn_icon'],
			'--nbve-nsize'   => $s['note_size'] . 'px',
			'--nbve-ncolor'  => $s['note_color'],
		);

		$decl = '';
		foreach ( $vars as $name => $val ) {
			$decl .= $name . ':' . $val . ';';
		}
		$css = '.nbve{' . $decl . '}';

		$file = NBVE_DIR . 'assets/front.css';
		if ( is_readable( $file ) ) {
			$static = (string) file_get_contents( $file );
			$static = preg_replace( '~/\*.*?\*/~s', '', $static );
			$css   .= trim( (string) preg_replace( '~\s+~', ' ', (string) $static ) );
		}

		if ( '' !== $s['custom_css'] ) {
			$css .= $s['custom_css'];
		}
		return $css;
	}
}
