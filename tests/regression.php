<?php
// Run with php tests/regression.php (requires ext-zip).
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'AFGP_PATH', dirname( __DIR__ ) . '/' );
define( 'AFGP_VERSION', 'test' );
$base = sys_get_temp_dir() . '/afgp-' . bin2hex( random_bytes( 8 ) );
function check( $ok, $case ) {
	if ( ! $ok ) {
		throw new RuntimeException( $case );
	}
	echo "PASS $case\n";
}
class WP_Error {
	public function __construct( $code, $message ) { $this->message = $message; }
	public function get_error_message() { return $this->message; }
	public $message;
}
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function wp_upload_dir() { return array( 'basedir' => $GLOBALS['base'], 'baseurl' => '/test' ); }
function trailingslashit( $s ) { return rtrim( $s, '/' ) . '/'; }
function sanitize_text_field( $s ) { return trim( $s ); }
function sanitize_file_name( $s ) { return basename( $s ); }
function sanitize_key( $s ) { return strtolower( $s ); }
function wp_json_encode( $v, $flags ) { return json_encode( $v, $flags ); }
function wp_kses( $s ) { return $s; }
function __( $s ) { return $s; }
function get_option( $key, $default = false ) { return $default; }
function wp_delete_file( $f ) { return unlink( $f ); }
function wp_mkdir_p( $d ) { return is_dir( $d ) || mkdir( $d, 0755, true ); }
function shortcode_atts( $defaults, $args ) { return array_intersect_key( $args, $defaults ) + $defaults; }
function wp_script_is() { return true; }
function wp_enqueue_script() {}
function wp_add_inline_script() {}
function add_query_arg( $key, $value, $url ) { return $url . '?' . $key . '=' . $value; }
class AFGP_Gallery_Theme_Manager {
	public static function render( $data ) { return $data; }
}
$wp_filesystem = new class {
	public function is_writable( $path ) { return is_writable( $path ); }
	public function copy( $a, $b ) { return copy( $a, $b ); }
	public function move( $a, $b ) { return rename( $a, $b ); }
	public function put_contents( $a, $b ) { return $this->fail_put_contents ? false : false !== file_put_contents( $a, $b ); }
	public function get_contents( $path ) { return file_get_contents( $path ); }
	public function chmod( $path, $mode ) { return chmod( $path, $mode ); }
	public function rmdir( $path, $recursive = false ) { return rmdir( $path ); }
	public $fail_put_contents = false;
};
foreach ( array( 'image-formats', 'storage', 'folder-manifest', 'image-sizes', 'folder-scanner', 'zip-importer', 'frontend-shortcode' ) as $class ) {
	require AFGP_PATH . 'includes/class-' . $class . '.php';
}
check( AFGP_Image_Formats::supports( 'JPE' ) && ! AFGP_Image_Formats::supports( 'txt' ), 'shared format registry' );
$root = AFGP_Storage::get_galleries_dir();
$dir = $root . '/small/medium';
wp_mkdir_p( $dir );
register_shutdown_function( static function () use ( $base ) {
	$files = new RecursiveDirectoryIterator( $base, FilesystemIterator::SKIP_DOTS );
	foreach ( new RecursiveIteratorIterator( $files, RecursiveIteratorIterator::CHILD_FIRST ) as $file ) {
		$file->isDir() ? rmdir( $file->getPathname() ) : unlink( $file->getPathname() );
	}
	rmdir( $base );
} );

$file = $dir . '/manifest.json';
file_put_contents( $file, '{' );
AFGP_Manifest::read_and_sync( $dir, array( 'photo.gif' ), true );
check( '{' === file_get_contents( $file ), 'preserve invalid JSON' );
unlink( $file );
$pixel = base64_decode( 'R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==' );
$names = array();
foreach ( range( 1, 9 ) as $n ) {
	$names[] = "$n.gif";
	file_put_contents( "$dir/$n.gif", $pixel );
}
$first = AFGP_Manifest::read_and_sync( $dir, $names, true );
$next = $first;
$next['title'] = 'Album';
$next['custom_order'] = array_reverse( $names );
check( AFGP_Manifest::write( $dir, $next ) && ! AFGP_Manifest::write( $dir, $first ), 'stale writer rejected' );
$batch = array( 'offset' => 0, 'signature' => '', 'incomplete' => false );
$page = AFGP_Image_Sizes::process_directory( $dir, true, null, $batch );
check( 8 === $page['generated'] && 9 === $page['total'], 'bounded image work' );
$batch['signature'] = $page['signature'];
$batch['offset'] = $page['next'];
$page = AFGP_Image_Sizes::process_directory( $dir, true, null, $batch );
check( 1 === $page['generated'] && 9 === $page['next'], 'finish image batch' );
$preview = "$dir/1-afgp-small.gif";
file_put_contents( $preview, 'obsolete' );
touch( $preview, time() - 60 );
clearstatcache();
$info = AFGP_Image_Sizes::get_variants_info( $dir, '/test', '1.gif' );
check( ! $info['small']['exists'], 'ignore stale preview' );
AFGP_Image_Sizes::generate_for_image( "$dir/1.gif" );
check( $pixel === file_get_contents( $preview ), 'refresh stale preview' );
$index_failure_dir = $root . '/index-write-failure';
wp_mkdir_p( $index_failure_dir );
$wp_filesystem->fail_put_contents = true;
$index_result = AFGP_Storage::ensure_dir_with_index( $index_failure_dir );
$wp_filesystem->fail_put_contents = false;
check( is_wp_error( $index_result ), 'report index protection write failure' );
rmdir( $index_failure_dir );

$outside_dir = $base . '/outside';
wp_mkdir_p( $outside_dir );
$outside_image = $outside_dir . '/keep.gif';
file_put_contents( $outside_image, $pixel );
$linked_image = $dir . '/external-link.gif';
if ( function_exists( 'symlink' ) && @symlink( $outside_image, $linked_image ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Symlinks may be unavailable in local test environments.
	$linked_scan = AFGP_Scanner::scan( 'small/medium' );
	check( ! in_array( 'external-link.gif', array_column( $linked_scan['images'], 'name' ), true ), 'skip image symlinks while scanning' );
	unlink( $linked_image );
}
$linked_tree = $root . '/linked-tree';
wp_mkdir_p( $linked_tree );
if ( function_exists( 'symlink' ) && @symlink( $outside_dir, $linked_tree . '/outside' ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Symlinks may be unavailable in local test environments.
	check( AFGP_Zip_Importer::delete_directory_recursive( $linked_tree ) && file_exists( $outside_image ), 'recursive delete does not follow directory symlinks' );
} else {
	rmdir( $linked_tree );
}
$shortcode = new AFGP_Frontend_Shortcode();
$args = array( 'breadcrumb' => '0' );
$a = $shortcode->render_shortcode( $args + array( 'folder' => 'small/medium' ) );
$b = $shortcode->render_shortcode( $args + array( 'path' => 'small/medium' ) );
check( 'small/medium' === $a['current_path'] && $a['images'] === $b['images'] && $a['query_key'] !== $b['query_key'], 'legacy and current shortcode instances' );
check( '9.gif' === $a['images'][0]['name'] && 9 === count( $a['images'] ), 'custom ordering excludes previews' );
$zip = new ZipArchive();
$path = $base . '/test.zip';
$zip->open( $path, ZipArchive::CREATE );
check( 10 === AFGP_Zip_Importer::add_gallery_entries( $zip, $root ) && $zip->close(), 'archive originals and metadata' );
$zip->open( $path );
check( $pixel === $zip->getFromName( 'small/medium/1.gif' ) && file_get_contents( $file ) === $zip->getFromName( 'small/medium/manifest.json' ), 'nested ZIP round trip' );
$zip->close();
check( ! is_wp_error( AFGP_Scanner::rename_item( 'small/medium/1.gif', 'photo.gif' ) ), 'rename original' );
check( ! is_wp_error( AFGP_Scanner::paste_item( 'small/medium/photo.gif', 'small' ) ), 'copy original' );
check( true === AFGP_Scanner::delete( 'small/photo.gif' ) && ! file_exists( $root . '/small/photo-afgp-small.gif' ), 'delete original and preview' );
