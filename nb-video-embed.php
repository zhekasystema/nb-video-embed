<?php
/**
 * Plugin Name:       NB Video Embed
 * Description:       Безопасное по ФЗ-152 встраивание YouTube: до клика нет ни одного запроса к youtube/ytimg/google, плеер youtube-nocookie вставляется по клику. Локальные обложки, настройки внешнего вида.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Evgeny Fed
 * Author URI:        https://github.com/zhekasystema
 * Plugin URI:        https://github.com/zhekasystema/nb-video-embed
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       nb-video-embed
 *
 * @package NB_Video_Embed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NBVE_VERSION', '0.1.0' );
define( 'NBVE_FILE', __FILE__ );
define( 'NBVE_DIR', plugin_dir_path( __FILE__ ) );

// Ранний флаг для темы: «видео-фасад обслуживает плагин». Не ставим, если плагин выключен в настройках,
// иначе не будет работать ни плагин, ни код темы.
if ( ! defined( 'NBVE_ACTIVE' ) ) {
	$nbve_opt = get_option( 'nbve_settings' );
	if ( ! is_array( $nbve_opt ) || ! array_key_exists( 'enabled', $nbve_opt ) || ! empty( $nbve_opt['enabled'] ) ) {
		define( 'NBVE_ACTIVE', true );
	}
	unset( $nbve_opt );
}

require_once NBVE_DIR . 'includes/class-nbve-settings.php';
require_once NBVE_DIR . 'includes/class-nbve-parser.php';
require_once NBVE_DIR . 'includes/class-nbve-covers.php';
require_once NBVE_DIR . 'includes/class-nbve-render.php';
require_once NBVE_DIR . 'includes/class-nbve-admin.php';
require_once NBVE_DIR . 'includes/class-nbve-plugin.php';

register_activation_hook( __FILE__, array( 'Nbve_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Nbve_Plugin', 'deactivate' ) );

Nbve_Plugin::init();
