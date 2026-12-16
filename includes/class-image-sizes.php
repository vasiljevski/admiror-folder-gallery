<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Image_Sizes {

	/** Emit a width descriptor once per distinct preview size. */
	public static function responsive_attributes( array $image, $sizes ) {
		$candidates = array();
		foreach ( array( 'small', 'medium' ) as $key ) {
			$variant = $image['variants'][ $key ] ?? array();
			$width = (int) ( $variant['width'] ?? 0 );
			if ( $width > 0 && ! empty( $variant['url'] ) ) {
				$candidates[ $width ] = esc_url( $variant['url'] ) . ' ' . $width . 'w';
			}
		}
		if ( count( $candidates ) > 1 ) {
			printf( ' srcset="%s" sizes="%s"', esc_attr( implode( ', ', $candidates ) ), esc_attr( $sizes ) );
		}
	}


	const OPTION_SMALL_HEIGHT  = 'afgp_small_height';
	const OPTION_MEDIUM_HEIGHT = 'afgp_medium_height';
	const OPTION_MAX_IMAGE_MP  = 'afgp_max_image_mp';

	const DEFAULT_SMALL_HEIGHT  = 320;
	const DEFAULT_MEDIUM_HEIGHT = 900;
	const DEFAULT_MAX_IMAGE_MP  = 12;

	const SUFFIX_SMALL  = '-afgp-small';
	const SUFFIX_MEDIUM = '-afgp-medium';

	/**
	 * Allowed preset megapixel limits for Settings dropdown.
	 *
	 * @return int[]
	 */
	public static function get_allowed_max_mp_options() {
		return array( 8, 12, 16, 24, 32, 48 );
	}

	/**
	 * Get configured max height for small variant.
	 *
	 * @return int
	 */
	public static function get_small_height() {
		$val = (int) get_option( self::OPTION_SMALL_HEIGHT, self::DEFAULT_SMALL_HEIGHT );
		return $val >= 50 && $val <= 4000 ? $val : self::DEFAULT_SMALL_HEIGHT;
	}

	/**
	 * Get configured max height for medium variant.
	 *
	 * @return int
	 */
	public static function get_medium_height() {
		$val = (int) get_option( self::OPTION_MEDIUM_HEIGHT, self::DEFAULT_MEDIUM_HEIGHT );
		return $val >= 50 && $val <= 4000 ? $val : self::DEFAULT_MEDIUM_HEIGHT;
	}

	/**
	 * Get configured max image size in megapixels (MP) before skipping resize.
	 *
	 * @return int
	 */
	public static function get_max_image_mp() {
		$val = (int) get_option( self::OPTION_MAX_IMAGE_MP, self::DEFAULT_MAX_IMAGE_MP );
		return in_array( $val, self::get_allowed_max_mp_options(), true ) ? $val : self::DEFAULT_MAX_IMAGE_MP;
	}

	/**
	 * Get configured max image size in total pixels.
	 *
	 * @return int
	 */
	public static function get_max_image_pixels() {
		return self::get_max_image_mp() * 1000000;
	}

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
	 * Verify that a target file or directory resolves strictly inside the galleries root directory.
	 *
	 * @param string $path   Filesystem path to file or directory.
	 * @param bool   $is_dir Whether $path represents a directory.
	 * @return string|false Real normalized path inside galleries, or false if outside/invalid.
	 */
	private static function resolve_safe_gallery_path( $path, $is_dir = false ) {
		if ( ! is_string( $path ) || '' === $path || ! class_exists( 'AFGP_Storage' ) ) {
			return false;
		}

		$base_dir = AFGP_Storage::get_galleries_dir();
		if ( is_wp_error( $base_dir ) ) {
			return false;
		}

		$real_base = realpath( $base_dir );
		if ( false === $real_base ) {
			return false;
		}

		$base_prefix = rtrim( $real_base, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;

		if ( $is_dir ) {
			$real_target = realpath( $path );
			if ( false === $real_target ) {
				return false;
			}
			if ( $real_target !== $real_base && 0 !== strpos( $real_target . DIRECTORY_SEPARATOR, $base_prefix ) ) {
				return false;
			}
			return $real_target;
		}

		$parent_dir  = dirname( $path );
		$real_parent = realpath( $parent_dir );
		if ( false === $real_parent ) {
			return false;
		}

		if ( $real_parent !== $real_base && 0 !== strpos( $real_parent . DIRECTORY_SEPARATOR, $base_prefix ) ) {
			return false;
		}

		$filename = basename( $path );
		if ( '' === $filename || '.' === $filename || '..' === $filename ) {
			return false;
		}

		$candidate = $real_parent . DIRECTORY_SEPARATOR . $filename;
		if ( file_exists( $candidate ) ) {
			$real_file = realpath( $candidate );
			if ( false === $real_file || 0 !== strpos( $real_file, $base_prefix ) ) {
				return false;
			}
			return $real_file;
		}

		return $candidate;
	}

	/**
	 * Copy a file using WP_Filesystem with strict path validation.
	 *
	 * @param string $src_path Source file path.
	 * @param string $dst_path Destination file path.
	 * @return bool
	 */
	private static function copy_file_safe( $src_path, $dst_path ) {
		$safe_src = self::resolve_safe_gallery_path( $src_path, false );
		$safe_dst = self::resolve_safe_gallery_path( $dst_path, false );

		if ( false === $safe_src || false === $safe_dst || ! is_file( $safe_src ) ) {
			return false;
		}

		$wp_filesystem = self::get_filesystem();
		if ( null === $wp_filesystem ) {
			return false;
		}

		if ( $wp_filesystem->copy( $safe_src, $safe_dst, true ) && is_file( $safe_dst ) ) {
			return true;
		}

		if ( file_exists( $safe_dst ) ) {
			wp_delete_file( $safe_dst );
		}

		return false;
	}

	/**
	 * Lightweight metadata & megapixel check without decoding the image bitmap into RAM.
	 *
	 * @param string $file_path Full filesystem path to image.
	 * @return array{width: int, height: int, megapixels: float, too_large: bool, readable: bool}
	 */
	public static function inspect_image_dimensions( $file_path ) {
		$info = array(
			'width'      => 0,
			'height'     => 0,
			'megapixels' => 0.0,
			'too_large'  => false,
			'readable'   => false,
		);

		$safe_path = self::resolve_safe_gallery_path( $file_path, false );
		if ( false === $safe_path || ! is_file( $safe_path ) ) {
			return $info;
		}

		$size = function_exists( 'wp_getimagesize' ) ? @wp_getimagesize( $safe_path ) : @getimagesize( $safe_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! is_array( $size ) || empty( $size[0] ) || empty( $size[1] ) ) {
			return $info;
		}

		$w      = (int) $size[0];
		$h      = (int) $size[1];
		$pixels = $w * $h;
		$mp     = round( $pixels / 1000000, 1 );

		$info['width']      = $w;
		$info['height']     = $h;
		$info['megapixels'] = $mp;
		$info['readable']   = true;
		$info['too_large']  = ( $pixels > self::get_max_image_pixels() );

		return $info;
	}

	/**
	 * Check whether a file name is a generated small or medium variant.
	 *
	 * @param string $filename File name inside a gallery folder.
	 * @return bool
	 */
	public static function is_generated_variant( $filename ) {
		$base = pathinfo( (string) $filename, PATHINFO_FILENAME );
		return (
			substr( $base, -strlen( self::SUFFIX_SMALL ) ) === self::SUFFIX_SMALL ||
			substr( $base, -strlen( self::SUFFIX_MEDIUM ) ) === self::SUFFIX_MEDIUM
		);
	}

	/**
	 * Build variant file name for a given original image file name.
	 *
	 * @param string $filename Original image file name.
	 * @param string $size     'small' or 'medium'.
	 * @return string
	 */
	public static function get_variant_filename( $filename, $size ) {
		$info   = pathinfo( (string) $filename );
		$base   = isset( $info['filename'] ) ? $info['filename'] : $filename;
		$ext    = ! empty( $info['extension'] ) ? '.' . strtolower( $info['extension'] ) : '';
		$suffix = 'medium' === $size ? self::SUFFIX_MEDIUM : self::SUFFIX_SMALL;

		return $base . $suffix . $ext;
	}

	/**
	 * Create a single resized variant and immediately free editor memory.
	 *
	 * @param string $src_path Source image path.
	 * @param string $dst_path Destination variant path.
	 * @param int    $src_w    Source width.
	 * @param int    $src_h    Source height.
	 * @param int    $target_h Target max height.
	 * @param bool   $force    Overwrite existing destination if present.
	 * @return bool
	 */
	private static function create_resized_variant( $src_path, $dst_path, $src_w, $src_h, $target_h, $force ) {
		$safe_src = self::resolve_safe_gallery_path( $src_path, false );
		$safe_dst = self::resolve_safe_gallery_path( $dst_path, false );

		if ( false === $safe_src || false === $safe_dst || ! is_file( $safe_src ) ) {
			return false;
		}

		if ( $force && file_exists( $safe_dst ) ) {
			wp_delete_file( $safe_dst );
		}

		if ( $src_h <= $target_h ) {
			return self::copy_file_safe( $safe_src, $safe_dst );
		}

		$new_w  = max( 1, (int) round( $src_w * ( $target_h / $src_h ) ) );
		$editor = wp_get_image_editor( $safe_src );
		if ( is_wp_error( $editor ) ) {
			return false;
		}

		$ok      = false;
		$resized = $editor->resize( $new_w, $target_h, false );
		if ( ! is_wp_error( $resized ) ) {
			$saved = $editor->save( $safe_dst );
			if ( ! is_wp_error( $saved ) && is_file( $safe_dst ) ) {
				$ok = true;
			}
		}

		unset( $editor );
		if ( function_exists( 'gc_collect_cycles' ) ) {
			gc_collect_cycles();
		}

		return $ok;
	}

	/**
	 * Generate or refresh small and medium variants for a single image file on disk.
	 *
	 * @param string $file_path    Full filesystem path to original image.
	 * @param bool   $force_small  Overwrite existing small variant even if present.
	 * @param bool   $force_medium Over existing medium variant even if present.
	 * @return array{small: bool, medium: bool, skipped: bool}
	 */
	public static function generate_for_image( $file_path, $force_small = false, $force_medium = null ) {
		if ( null === $force_medium ) {
			$force_medium = $force_small;
		}

		$result = array(
			'small'   => false,
			'medium'  => false,
			'skipped' => false,
		);

		$safe_file = self::resolve_safe_gallery_path( $file_path, false );
		if ( false === $safe_file || ! is_file( $safe_file ) ) {
			return $result;
		}

		$dir      = dirname( $safe_file );
		$filename = basename( $safe_file );

		if ( self::is_generated_variant( $filename ) ) {
			return $result;
		}

		$small_h   = self::get_small_height();
		$medium_h  = self::get_medium_height();
		$small_dst = $dir . DIRECTORY_SEPARATOR . self::get_variant_filename( $filename, 'small' );
		$med_dst   = $dir . DIRECTORY_SEPARATOR . self::get_variant_filename( $filename, 'medium' );

		$source_time = filemtime( $safe_file );
		$force_small  = $force_small || ( is_file( $small_dst ) && filemtime( $small_dst ) < $source_time );
		$force_medium = $force_medium || ( is_file( $med_dst ) && filemtime( $med_dst ) < $source_time );

		$need_small  = (bool) $force_small || ! is_file( $small_dst );
		$need_medium = (bool) $force_medium || ! is_file( $med_dst );

		if ( ! $need_small ) {
			$result['small'] = true;
		}
		if ( ! $need_medium ) {
			$result['medium'] = true;
		}

		if ( ! $need_small && ! $need_medium ) {
			return $result;
		}

		$meta = self::inspect_image_dimensions( $safe_file );
		if ( ! $meta['readable'] || $meta['too_large'] ) {
			$result['skipped'] = true;
			return $result;
		}

		$orig_w = $meta['width'];
		$orig_h = $meta['height'];

		if ( function_exists( 'wp_raise_memory_limit' ) ) {
			wp_raise_memory_limit( 'image' );
		}

		if ( $need_medium ) {
			$result['medium'] = self::create_resized_variant(
				$safe_file,
				$med_dst,
				$orig_w,
				$orig_h,
				$medium_h,
				(bool) $force_medium
			);
		}

		if ( $need_small ) {
			$small_src   = $safe_file;
			$small_src_w = $orig_w;
			$small_src_h = $orig_h;

			if ( $result['medium'] && is_file( $med_dst ) && $medium_h >= $small_h ) {
				$med_dims = function_exists( 'wp_getimagesize' ) ? @wp_getimagesize( $med_dst ) : @getimagesize( $med_dst ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				if ( is_array( $med_dims ) && ! empty( $med_dims[0] ) && ! empty( $med_dims[1] ) ) {
					$small_src   = $med_dst;
					$small_src_w = (int) $med_dims[0];
					$small_src_h = (int) $med_dims[1];
				}
			}

			$result['small'] = self::create_resized_variant(
				$small_src,
				$small_dst,
				$small_src_w,
				$small_src_h,
				$small_h,
				(bool) $force_small
			);
		}

		return $result;
	}

	/**
	 * Ensure small and medium variants exist and match current Settings heights for a folder.
	 *
	 * @param string     $dir_path Full filesystem path to folder.
	 * @param bool       $force    Force regeneration of both variants regardless of manifest meta.
	 * @param array|null $manifest Optional pre-loaded manifest array for this folder.
	 * @return void
	 */
	public static function process_directory( $dir_path, $force = false, $manifest = null, $batch = null ) {
		$counts = array( 'generated' => 0, 'skipped' => 0, 'failed' => 0 );
		$safe_dir = self::resolve_safe_gallery_path( $dir_path, true );
		if ( false === $safe_dir || ! is_dir( $safe_dir ) ) {
			return new WP_Error( 'afgp_invalid_dir', __( 'Gallery folder unavailable.', 'admiror-folder-gallery' ) );
		}

		if ( null === $manifest ) {
			$manifest = AFGP_Manifest::read_raw_manifest( $safe_dir );
		}

		$cur_small  = self::get_small_height();
		$cur_medium = self::get_medium_height();

		$saved_small  = isset( $manifest['sizes_meta']['small_height'] ) ? (int) $manifest['sizes_meta']['small_height'] : 0;
		$saved_medium = isset( $manifest['sizes_meta']['medium_height'] ) ? (int) $manifest['sizes_meta']['medium_height'] : 0;

		$force_small  = $force || ( $saved_small !== $cur_small );
		$force_medium = $force || ( $saved_medium !== $cur_medium );

		$items = @scandir( $safe_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $items ) {
			return new WP_Error( 'afgp_scan_failed', __( 'Could not list gallery files.', 'admiror-folder-gallery' ) );
		}

		if ( is_array( $batch ) ) {
			$items = array_values( array_filter( $items, static function ( $name ) use ( $safe_dir ) {
				return '.' !== $name[0] && AFGP_Manifest::is_supported_image_file( $name )
					&& ! self::is_generated_variant( $name ) && is_file( $safe_dir . DIRECTORY_SEPARATOR . $name );
			} ) );
			$signature = hash( 'sha256', serialize( array( $items, $cur_small, $cur_medium ) ) );
			if ( $batch['offset'] && $batch['signature'] !== $signature ) {
				return new WP_Error( 'afgp_changed', __( 'Gallery changed during processing. Refresh and retry.', 'admiror-folder-gallery' ) );
			}
			$counts['signature'] = $signature;
			$counts['total'] = count( $items );
			$items = array_slice( $items, $batch['offset'], 8 );
			$counts['next'] = $batch['offset'] + count( $items );
		}

		foreach ( $items as $item ) {
			if ( '.' === $item[0] || AFGP_Manifest::FILENAME === $item ) {
				continue;
			}

			if ( self::is_generated_variant( $item ) ) {
				continue;
			}

			$full_path = $safe_dir . DIRECTORY_SEPARATOR . $item;
			if ( ! is_file( $full_path ) ) {
				continue;
			}

			$ext = strtolower( pathinfo( $item, PATHINFO_EXTENSION ) );
			if ( ! AFGP_Image_Formats::supports( $ext ) ) {
				continue;
			}

			$result = self::generate_for_image( $full_path, $force_small, $force_medium );
			if ( $result['skipped'] ) {
				$counts['skipped']++;
			} elseif ( $result['small'] && $result['medium'] ) {
				$counts['generated']++;
			} else {
				$counts['failed']++;
			}
		}

		$complete = null === $batch || ( ! $batch['incomplete'] && $counts['next'] === $counts['total'] );
		if ( $complete && ! $counts['failed'] && ! $counts['skipped'] && ( $force_small || $force_medium ) ) {
			if ( ! AFGP_Manifest::update_sizes_meta( $safe_dir, $cur_small, $cur_medium ) ) {
				return new WP_Error( 'afgp_sizes_meta', __( 'Could not save gallery size settings.', 'admiror-folder-gallery' ) );
			}
		}

		return $counts;
	}

	/**
	 * Delete small and medium variant files for an image in a folder.
	 *
	 * @param string $dir_path Full filesystem path to folder.
	 * @param string $filename Original image file name.
	 * @return bool
	 */
	public static function delete_for_image( $dir_path, $filename ) {
		if ( self::is_generated_variant( $filename ) ) {
			return false;
		}

		$safe_dir = self::resolve_safe_gallery_path( $dir_path, true );
		if ( false === $safe_dir || ! is_dir( $safe_dir ) ) {
			return false;
		}

		$clean_name = sanitize_file_name( (string) $filename );
		if ( '' === $clean_name ) {
			return false;
		}

		$ok = true;
		foreach ( array( 'small', 'medium' ) as $size ) {
			$variant_path = $safe_dir . DIRECTORY_SEPARATOR . self::get_variant_filename( $clean_name, $size );
			$safe_variant = self::resolve_safe_gallery_path( $variant_path, false );
			if ( false !== $safe_variant && file_exists( $safe_variant ) ) {
				wp_delete_file( $safe_variant );
				$ok = $ok && ! file_exists( $safe_variant );
			}
		}
		return $ok;
	}

	/**
	 * Clean up old variants when an image is renamed and generate variants for the new name.
	 *
	 * @param string $dir_path Full filesystem path to folder.
	 * @param string $old_name Previous image file name.
	 * @param string $new_name New image file name.
	 * @return bool
	 */
	public static function rename_for_image( $dir_path, $old_name, $new_name ) {
		$safe_dir = self::resolve_safe_gallery_path( $dir_path, true );
		if ( false === $safe_dir || ! is_dir( $safe_dir ) ) {
			return false;
		}

		$cleaned = self::delete_for_image( $safe_dir, $old_name );
		$clean_new = sanitize_file_name( (string) $new_name );
		if ( '' === $clean_new ) {
			return false;
		}
		$new_file = $safe_dir . DIRECTORY_SEPARATOR . $clean_new;
		if ( is_file( $new_file ) ) {
			$sizes = self::generate_for_image( $new_file, true, true );
			return $cleaned && ( $sizes['skipped'] || ( $sizes['small'] && $sizes['medium'] ) );
		}
		return false;
	}

	/**
	 * Build variant status array (url with cache-busting mtime, dimensions, exists) for admin table.
	 *
	 * @param string $dir_path Full filesystem path to folder.
	 * @param string $dir_url  Base URL for folder.
	 * @param string $filename Original image file name.
	 * @return array{small: array, medium: array}
	 */
	public static function get_variants_info( $dir_path, $dir_url, $filename ) {
		$source_time = @filemtime( $dir_path . DIRECTORY_SEPARATOR . $filename );
		$info     = array();
		$safe_dir = self::resolve_safe_gallery_path( $dir_path, true );

		foreach ( array( 'small', 'medium' ) as $size ) {
			$var_name = self::get_variant_filename( $filename, $size );
			$var_path = false !== $safe_dir ? $safe_dir . DIRECTORY_SEPARATOR . $var_name : '';
			$safe_var = '' !== $var_path ? self::resolve_safe_gallery_path( $var_path, false ) : false;

			if ( false !== $safe_var && is_file( $safe_var ) && filemtime( $safe_var ) >= $source_time ) {
				$mtime = @filemtime( $safe_var ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				$dims  = function_exists( 'wp_getimagesize' ) ? @wp_getimagesize( $safe_var ) : @getimagesize( $safe_var ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				$url   = trailingslashit( $dir_url ) . rawurlencode( $var_name );
				if ( $mtime ) {
					$url = add_query_arg( 'v', (int) $mtime, $url );
				}

				$info[ $size ] = array(
					'exists' => true,
					'url'    => $url,
					'width'  => is_array( $dims ) && ! empty( $dims[0] ) ? (int) $dims[0] : 0,
					'height' => is_array( $dims ) && ! empty( $dims[1] ) ? (int) $dims[1] : 0,
				);
			} else {
				$info[ $size ] = array(
					'exists' => false,
					'url'    => '',
					'width'  => 0,
					'height' => 0,
				);
			}
		}

		return $info;
	}
}