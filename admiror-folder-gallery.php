<?php
/**
 * Plugin Name:       Admiror Folder Gallery
 * Plugin URI:        https://admiror-design-studio.com/
 * Description:       Create responsive WordPress galleries directly from folders of images in uploads, with subfolder navigation, automatic image variants, and themes.
 * Version:           0.3.0
 * Requires at least: 7.1
 * Requires PHP:      7.4
 * Author:            Igor Kekeljevic, Nikola Vasiljevski
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       admiror-folder-gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AFGP_VERSION', '0.3.0' );
define( 'AFGP_PATH', plugin_dir_path( __FILE__ ) );
define( 'AFGP_URL', plugin_dir_url( __FILE__ ) );

require_once AFGP_PATH . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'AFGP_Storage', 'ensure_base_dir_exists' ) );

function afgp_run() {
	$plugin = new AFGP_Plugin();
	$plugin->run();
}
afgp_run();

add_action( 'admin_enqueue_scripts', 'afgp_plugins_list_icon_css' );

function afgp_plugins_list_icon_css( $hook_suffix ) {
	if ( 'plugins.php' !== $hook_suffix ) {
		return;
	}

	$plugin_slug = plugin_basename( __FILE__ );
	$logo_url    = esc_url_raw( AFGP_URL . 'admin/assets/images/logo.svg' );

	$css = sprintf(
		'tr[data-plugin="%1$s"] .plugin-title strong { display: inline-flex; align-items: center; gap: 8px; }
		tr[data-plugin="%1$s"] .plugin-title strong::before { content: ""; display: inline-block; width: 24px; height: 24px; flex: 0 0 24px; background: url("%2$s") no-repeat center / contain; }',
		esc_attr( $plugin_slug ),
		$logo_url
	);

	wp_register_style( 'afgp-plugins-list', false, array(), AFGP_VERSION );
	wp_enqueue_style( 'afgp-plugins-list' );
	wp_add_inline_style( 'afgp-plugins-list', $css );
}

add_filter( 'plugin_row_meta', 'afgp_plugin_row_meta', 10, 2 );

function afgp_plugin_row_meta( $links, $file ) {
	if ( plugin_basename( __FILE__ ) !== $file ) {
		return $links;
	}

	$links[] = sprintf(
		'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
		esc_url( 'https://admiror-design-studio.com/' ),
		esc_html__( 'View details', 'admiror-folder-gallery' )
	);

	return $links;
}