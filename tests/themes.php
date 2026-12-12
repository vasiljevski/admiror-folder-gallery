<?php
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
define( 'ABSPATH', __DIR__ . '/' );
function sanitize_key( $slug ) { return strtolower( $slug ); }
function update_option( $key, $value ) { $GLOBALS['options'][ $key ] = $value; return true; }
function get_option( $key, $fallback ) { return $GLOBALS['options'][ $key ] ?? $fallback; }

require dirname( __DIR__ ) . '/includes/trait-theme-operations.php';
foreach ( array( 'gallery' => 'simple', 'lightbox' => 'glightbox' ) as $type => $slug ) {
	require dirname( __DIR__ ) . "/includes/class-$type-theme-manager.php";
	$manager = 'AFGP_' . ucfirst( $type ) . '_Theme_Manager';
	$cache = new ReflectionProperty( $manager, 'themes_cache' );
	if ( PHP_VERSION_ID < 80100 ) {
		$cache->setAccessible( true );
	}
	$cache->setValue( null, array( $slug => array( 'slug' => $slug ) ) );
	if ( $manager::set_active_theme( 'missing' ) || ! $manager::set_active_theme( $slug ) || $manager::get_active_theme_slug() !== $slug ) {
		throw new RuntimeException( $type );
	}
	echo "PASS $type activation\n";
}
