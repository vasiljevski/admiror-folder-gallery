<?php
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
set_error_handler(
	static function ( $severity, $message, $file, $line ) {
		if ( error_reporting() & $severity ) {
			throw new ErrorException( $message, 0, $severity, $file, $line );
		}
		return false;
	}
);
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/includes/class-image-sizes.php';
if ( isset( $argv[1] ) ) {
	ob_start( static function () { return ''; }, 65536 );
}
$started = microtime( true );
require dirname( __DIR__ ) . '/includes/trait-theme-operations.php';
require dirname( __DIR__ ) . '/includes/class-lightbox-theme-manager.php';
function esc_attr( $s ) { return htmlspecialchars( $s, ENT_QUOTES ); }
function esc_html( $s ) { return esc_attr( $s ); }
function esc_url( $s ) { return esc_attr( $s ); }
function esc_attr_e( $s ) { echo esc_attr( $s ); }
function esc_html_e( $s ) { echo esc_html( $s ); }
function absint( $v ) { return abs( (int) $v ); }
function sanitize_key( $s ) { return strtolower( $s ); }
function wp_kses_post( $s ) { return $s; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function wp_json_encode( $v ) { return json_encode( $v ); }

$images = array();
foreach ( range( 1, (int) ( $argv[1] ?? 4 ) ) as $i ) {
	$images[] = array( 'name' => "$i.gif", 'url' => "https://gallery.test/$i.gif", 'title' => "Photo $i", 'description' => '',
		'variants' => array(
			'small' => array( 'width' => 320, 'url' => "https://gallery.test/s-$i.gif" ),
			'medium' => array( 'width' => 900, 'url' => "https://gallery.test/m-$i.gif" ),
		),
	);
}
foreach ( array( 'simple', 'masonry', 'swiper', 'stpageflip' ) as $name ) {
	$theme_settings = 'stpageflip' === $name ? array( 'pagewidth' => 640, 'pageheight' => 800 ) : array();
	$gallery_data   = array(
		'images'         => $images,
		'group_id'       => $name,
		'lightbox'       => 'glightbox',
		'theme_settings' => $theme_settings,
	);
	include dirname( __DIR__ ) . "/gallery-themes/$name/template.php";
	$lightbox_data = array( 'group_id' => $name );
	include dirname( __DIR__ ) . '/lightbox-themes/glightbox/template.php';
}
if ( isset( $argv[1] ) ) {
	ob_end_clean();
	fprintf( STDERR, "%d images per theme, %.1f ms across four templates, %.1f MiB peak\n", count( $images ), ( microtime( true ) - $started ) * 1000, memory_get_peak_usage( true ) / 1048576 );
}
