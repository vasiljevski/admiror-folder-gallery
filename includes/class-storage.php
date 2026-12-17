<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Storage {

	const FOLDER_NAME = 'admiror-folder-gallery';

	/**
	 * Initialize and return the WordPress filesystem instance.
	 *
	 * @return WP_Filesystem_Base|null
	 */
	public static function get_filesystem() {
		global $wp_filesystem;

		if ( ! is_object( $wp_filesystem ) ) {
			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			WP_Filesystem();
		}

		return is_object( $wp_filesystem ) ? $wp_filesystem : null;
	}

	/**
	 * Verify that a resolved path is equal to or strictly inside a resolved base directory.
	 *
	 * @param string|false $real_target Resolved target path.
	 * @param string|false $real_base   Resolved base directory path.
	 * @param bool         $allow_root  Whether target equal to base is permitted.
	 * @return bool
	 */
	public static function is_within_base( $real_target, $real_base, $allow_root = true ) {
		if ( false === $real_target || false === $real_base || '' === $real_target || '' === $real_base ) {
			return false;
		}
		if ( $real_target === $real_base ) {
			return (bool) $allow_root;
		}
		$base_prefix = rtrim( $real_base, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
		return 0 === strpos( $real_target, $base_prefix );
	}

	/**
	 * Resolve a gallery directory path and ensure it resides strictly inside the galleries root.
	 *
	 * @param string $dir_path   Candidate directory path.
	 * @param bool   $allow_root Whether the galleries root itself is permitted.
	 * @return string|false Real normalized directory path, or false if invalid/outside.
	 */
	public static function resolve_safe_gallery_dir( $dir_path, $allow_root = true ) {
		if ( ! is_string( $dir_path ) || '' === $dir_path ) {
			return false;
		}

		$base_dir = self::get_galleries_dir();
		if ( is_wp_error( $base_dir ) ) {
			return false;
		}

		$real_base   = realpath( $base_dir );
		$real_target = realpath( $dir_path );

		if ( false === $real_base || false === $real_target || ! is_dir( $real_target ) ) {
			return false;
		}

		if ( ! self::is_within_base( $real_target, $real_base, $allow_root ) ) {
			return false;
		}

		return $real_target;
	}

	public static function get_base_dir() {
		$upload_dir = wp_upload_dir();
		if ( ! empty( $upload_dir['error'] ) ) {
			return new WP_Error( 'afgp_upload_dir_error', $upload_dir['error'] );
		}
		return trailingslashit( $upload_dir['basedir'] ) . self::FOLDER_NAME;
	}

	public static function get_base_url() {
		$upload_dir = wp_upload_dir();
		if ( ! empty( $upload_dir['error'] ) ) {
			return new WP_Error( 'afgp_upload_dir_error', $upload_dir['error'] );
		}
		return trailingslashit( $upload_dir['baseurl'] ) . self::FOLDER_NAME;
	}

	public static function get_galleries_dir() {
		$base = self::get_base_dir();
		return is_wp_error( $base ) ? $base : trailingslashit( $base ) . 'galleries';
	}

	public static function get_galleries_url() {
		$base = self::get_base_url();
		return is_wp_error( $base ) ? $base : trailingslashit( $base ) . 'galleries';
	}

	public static function ensure_dir_with_index( $dir ) {
		if ( ! is_string( $dir ) || '' === $dir ) {
			return new WP_Error(
				'afgp_invalid_dir',
				__( 'Invalid directory path.', 'admiror-folder-gallery' )
			);
		}

		$base_dir = self::get_base_dir();
		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		if ( ! file_exists( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return new WP_Error(
				'afgp_mkdir_failed',
				sprintf(
					/* translators: %s: directory path */
					__( 'Could not create gallery directory: %s', 'admiror-folder-gallery' ),
					$dir
				)
			);
		}

		$real_base = realpath( $base_dir );
		$real_dir  = realpath( $dir );

		if ( false === $real_dir || ( false !== $real_base && ! self::is_within_base( $real_dir, $real_base, true ) ) ) {
			return new WP_Error(
				'afgp_outside_base_dir',
				__( 'Target directory is outside plugin storage directory.', 'admiror-folder-gallery' )
			);
		}

		$index_file = $real_dir . DIRECTORY_SEPARATOR . 'index.html';
		if ( is_link( $index_file ) || ( file_exists( $index_file ) && ! is_file( $index_file ) ) ) {
			return new WP_Error(
				'afgp_invalid_index_file',
				__( 'The gallery protection file is not a regular file.', 'admiror-folder-gallery' )
			);
		}

		if ( ! is_file( $index_file ) ) {
			$wp_filesystem = self::get_filesystem();
			$chmod         = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
			if ( null === $wp_filesystem || ! $wp_filesystem->put_contents( $index_file, '', $chmod ) ) {
				return new WP_Error(
					'afgp_index_write_failed',
					__( 'Could not create the gallery protection file.', 'admiror-folder-gallery' )
				);
			}
		}

		return true;
	}

	public static function ensure_base_dir_exists() {
		$base_dir = self::get_base_dir();
		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		foreach ( array(
			$base_dir,
			trailingslashit( $base_dir ) . 'galleries',
		) as $dir ) {
			$res = self::ensure_dir_with_index( $dir );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
		}

		return true;
	}
}