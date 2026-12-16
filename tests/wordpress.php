<?php
// Only run against a disposable WordPress install.
if ( PHP_SAPI !== 'cli' || ! getenv( 'AFGP_WP' ) ) {
	exit( 1 );
}
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_SERVER['REQUEST_URI'] = '/';
define( 'WP_ADMIN', true );
require getenv( 'AFGP_WP' ) . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once dirname( __DIR__ ) . '/admiror-folder-gallery.php';

if ( getenv( 'AFGP_EDITOR' ) ) {
	add_filter( 'wp_image_editors', static function () {
		return array( 'imagick' === getenv( 'AFGP_EDITOR' ) ? 'WP_Image_Editor_Imagick' : 'WP_Image_Editor_GD' );
	} );
}

function afgp_check( $ok, $case ) {
	if ( is_wp_error( $ok ) ) {
		throw new RuntimeException( $ok->get_error_message() );
	}
	if ( ! $ok ) {
		throw new RuntimeException( $case );
	}
	echo "PASS $case\n";
}
afgp_check( shortcode_exists( 'admiror_gallery' ), 'register shortcode' );
foreach ( array( 'scan_folder', 'upload_images', 'upload_zip', 'activate_gallery_theme', 'save_details', 'regenerate_sizes' ) as $action ) {
	afgp_check( has_action( 'wp_ajax_afgp_' . $action ), $action );
}
$name = 'test-' . bin2hex( random_bytes( 6 ) );
afgp_check( AFGP_Scanner::create_folder( '', $name ), 'create folder' );
try {
	$dir = AFGP_Storage::get_galleries_dir() . '/' . $name;
	$canvas = imagecreatetruecolor( 800, 1200 );
	imagepng( $canvas, $dir . '/photo.png' );
	$listing = AFGP_Scanner::scan( $name );
	afgp_check( $listing, 'scan gallery' );
	afgp_check( $listing['needs_sizes'], 'defer previews' );
	$counts = AFGP_Scanner::regenerate_folder_sizes( $name );
	afgp_check( $counts, 'process folder' );
	afgp_check( 1 === $counts['generated'] && ! AFGP_Scanner::scan( $name )['needs_sizes'], 'resize via WordPress' );
	afgp_check( AFGP_Scanner::save_details( "$name/photo.png", 'image', 'Test image', '' ), 'persist title' );
	foreach ( array( 'simple', 'masonry', 'swiper', 'stpageflip' ) as $slug ) {
		$html = do_shortcode( '[admiror_gallery path="' . $name . '" gallery="' . $slug . '"]' );
		afgp_check( false !== strpos( $html, 'Test image' ) && false !== strpos( $html, 'srcset=' ), $slug );
	}
	$examples = AFGP_Theme_Workspace_Helper::discover_themes( dirname( __DIR__ ) . '/examples', '/examples' );
	afgp_check( isset( $examples['contact-sheet']['settings_schema']['captions'] ), 'example settings' );
	$gallery_data = array( 'images' => AFGP_Scanner::scan( $name )['images'], 'theme_settings' => array( 'captions' => true ) );
	ob_start();
	include $examples['contact-sheet']['template'];
	afgp_check( false !== strpos( ob_get_clean(), '<figcaption>Test image</figcaption>' ), 'example template' );
	echo 'WordPress ' . get_bloginfo( 'version' ) . ' / PHP ' . PHP_VERSION . PHP_EOL;
} finally {
	AFGP_Scanner::delete( $name );
}
