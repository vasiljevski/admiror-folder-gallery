<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FG_Storage {

	const FOLDER_NAME = 'admiror-folder-gallery';

	/**
	 * Initialize and return the WordPress filesystem instance.
	 *
	 * @return WP_Filesystem_Base|null
	 */
	private static function get_filesystem() {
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
			return new WP_Error( 'folder_gallery_upload_dir_error', $upload_dir['error'] );
		}
		return trailingslashit( $upload_dir['basedir'] ) . self::FOLDER_NAME;
	}

	public static function get_base_url() {
		$upload_dir = wp_upload_dir();
		if ( ! empty( $upload_dir['error'] ) ) {
			return new WP_Error( 'folder_gallery_upload_dir_error', $upload_dir['error'] );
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

	public static function get_gallery_themes_dir() {
		$base = self::get_base_dir();
		return is_wp_error( $base ) ? $base : trailingslashit( $base ) . 'gallery-themes';
	}

	public static function get_gallery_themes_url() {
		$base = self::get_base_url();
		return is_wp_error( $base ) ? $base : trailingslashit( $base ) . 'gallery-themes';
	}

	public static function get_lightbox_themes_dir() {
		$base = self::get_base_dir();
		return is_wp_error( $base ) ? $base : trailingslashit( $base ) . 'lightbox-themes';
	}

	public static function get_lightbox_themes_url() {
		$base = self::get_base_url();
		return is_wp_error( $base ) ? $base : trailingslashit( $base ) . 'lightbox-themes';
	}

	public static function ensure_dir_with_index( $dir ) {
		if ( ! is_string( $dir ) || '' === $dir ) {
			return new WP_Error(
				'folder_gallery_invalid_dir',
				__( 'Invalid directory path.', 'admiror-folder-gallery' )
			);
		}

		$base_dir = self::get_base_dir();
		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		if ( ! file_exists( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return new WP_Error(
				'folder_gallery_mkdir_failed',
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
				'folder_gallery_outside_base_dir',
				__( 'Target directory is outside plugin storage directory.', 'admiror-folder-gallery' )
			);
		}

		$index_file = $real_dir . DIRECTORY_SEPARATOR . 'index.html';
		if ( ! file_exists( $index_file ) ) {
			$wp_filesystem = self::get_filesystem();
			$chmod         = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
			if ( null !== $wp_filesystem ) {
				$wp_filesystem->put_contents( $index_file, '', $chmod );
			}
		}

		return true;
	}

	public static function sync_bundled_themes( array $slugs, $source_dir, $target_dir, $force_check = false ) {
		if ( ! is_string( $source_dir ) || ! is_string( $target_dir ) || ! is_dir( $source_dir ) ) {
			return;
		}

		$base_dir = self::get_base_dir();
		if ( is_wp_error( $base_dir ) ) {
			return;
		}

		$ensured = self::ensure_dir_with_index( $target_dir );
		if ( is_wp_error( $ensured ) ) {
			return;
		}

		$real_base   = realpath( $base_dir );
		$real_source = realpath( $source_dir );
		$real_target = realpath( $target_dir );

		if (
			false === $real_base ||
			false === $real_source ||
			false === $real_target ||
			! self::is_within_base( $real_target, $real_base, false )
		) {
			return;
		}

		foreach ( $slugs as $raw_slug ) {
			$slug = sanitize_key( (string) $raw_slug );
			if ( '' === $slug ) {
				continue;
			}

			$src_theme = realpath( $real_source . DIRECTORY_SEPARATOR . $slug );
			if (
				false === $src_theme ||
				! is_dir( $src_theme ) ||
				! self::is_within_base( $src_theme, $real_source, false )
			) {
				continue;
			}

			$dst_theme_candidate = $real_target . DIRECTORY_SEPARATOR . $slug;
			$real_dst_theme      = realpath( $dst_theme_candidate );

			if ( false === $real_dst_theme ) {
				if ( self::copy_dir_recursive( $src_theme, $dst_theme_candidate, $real_source, $real_target ) ) {
					self::ensure_dir_with_index( $dst_theme_candidate );
				}
				continue;
			}

			if ( ! is_dir( $real_dst_theme ) || ! self::is_within_base( $real_dst_theme, $real_target, false ) ) {
				continue;
			}

			if ( ! $force_check ) {
				continue;
			}

			$src_ver = self::read_theme_version( $src_theme );
			$dst_ver = self::read_theme_version( $real_dst_theme );

			if ( version_compare( $src_ver, $dst_ver, '>' ) ) {
				if ( class_exists( 'FG_Zip_Importer' ) ) {
					FG_Zip_Importer::delete_directory_recursive( $real_dst_theme );
				}
				if ( self::copy_dir_recursive( $src_theme, $dst_theme_candidate, $real_source, $real_target ) ) {
					self::ensure_dir_with_index( $dst_theme_candidate );
				}
			}
		}
	}

	private static function read_theme_version( $theme_dir ) {
		$json_path = trailingslashit( $theme_dir ) . 'theme.json';
		if ( ! is_file( $json_path ) ) {
			return '1.0.0';
		}
		$raw = @file_get_contents( $json_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! is_string( $raw ) ) {
			return '1.0.0';
		}
		$decoded = json_decode( $raw, true );
		return ( is_array( $decoded ) && ! empty( $decoded['version'] ) )
			? sanitize_text_field( (string) $decoded['version'] )
			: '1.0.0';
	}

	/**
	 * Recursively copy a directory using WP_Filesystem with strict base path checks.
	 *
	 * @param string $src              Source directory path.
	 * @param string $dst              Destination directory path.
	 * @param string $allowed_src_base Resolved allowed source root directory.
	 * @param string $allowed_dst_base Resolved allowed destination root directory.
	 * @return bool
	 */
	private static function copy_dir_recursive( $src, $dst, $allowed_src_base, $allowed_dst_base ) {
		$real_src = realpath( $src );
		if (
			false === $real_src ||
			! is_dir( $real_src ) ||
			! self::is_within_base( $real_src, $allowed_src_base, false )
		) {
			return false;
		}

		$dst_parent      = dirname( $dst );
		$real_dst_parent = realpath( $dst_parent );
		if (
			false === $real_dst_parent ||
			! is_dir( $real_dst_parent ) ||
			! self::is_within_base( $real_dst_parent, $allowed_dst_base, true )
		) {
			return false;
		}

		$dst_name = basename( $dst );
		if ( '' === $dst_name || '.' === $dst_name || '..' === $dst_name ) {
			return false;
		}

		$safe_dst = $real_dst_parent . DIRECTORY_SEPARATOR . $dst_name;
		if ( ! wp_mkdir_p( $safe_dst ) ) {
			return false;
		}

		$real_dst = realpath( $safe_dst );
		if (
			false === $real_dst ||
			! is_dir( $real_dst ) ||
			! self::is_within_base( $real_dst, $allowed_dst_base, false )
		) {
			return false;
		}

		$items = @scandir( $real_src ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $items ) {
			return false;
		}

		$wp_filesystem = self::get_filesystem();
		if ( null === $wp_filesystem ) {
			return false;
		}

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}

			$s = $real_src . DIRECTORY_SEPARATOR . $item;
			$d = $real_dst . DIRECTORY_SEPARATOR . $item;

			if ( is_dir( $s ) ) {
				if ( ! self::copy_dir_recursive( $s, $d, $allowed_src_base, $allowed_dst_base ) ) {
					return false;
				}
			} elseif ( is_file( $s ) ) {
				$real_file = realpath( $s );
				if (
					false === $real_file ||
					! self::is_within_base( $real_file, $allowed_src_base, false ) ||
					! $wp_filesystem->copy( $real_file, $d, true )
				) {
					return false;
				}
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
			trailingslashit( $base_dir ) . 'gallery-themes',
			trailingslashit( $base_dir ) . 'lightbox-themes',
		) as $dir ) {
			$res = self::ensure_dir_with_index( $dir );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
		}

		return true;
	}
}