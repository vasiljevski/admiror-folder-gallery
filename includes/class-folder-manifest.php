<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Manifest {

	const FILENAME        = 'manifest.json';
	const VERSION         = 1;
	const DEFAULT_SORTING = 'custom';

	/**
	 * Resolve and validate that a target directory is strictly inside the galleries root.
	 *
	 * @param string $dir_path Candidate directory path.
	 * @return string|false Real normalized directory path, or false if invalid/outside.
	 */
	private static function resolve_safe_dir( $dir_path ) {
		if ( class_exists( 'AFGP_Storage' ) ) {
			return AFGP_Storage::resolve_safe_gallery_dir( $dir_path, true );
		}
		return false;
	}

	/**
	 * Register newly added image filenames in manifest.json without overwriting existing entries.
	 *
	 * @param string   $dir_path  Real directory path on disk.
	 * @param string[] $filenames Image filenames to ensure exist in manifest.
	 * @return bool
	 */
	public static function ensure_images_registered( $dir_path, array $filenames ) {
		$safe_dir = self::resolve_safe_dir( $dir_path );
		if ( false === $safe_dir ) {
			return false;
		}

		$added    = false;
		$manifest = self::read_raw_manifest( $safe_dir );

		foreach ( $filenames as $raw_name ) {
			if ( ! is_string( $raw_name ) || '' === $raw_name ) {
				continue;
			}
			$key = basename( $raw_name );
			if ( ! self::is_supported_image_file( $key ) ) {
				continue;
			}
			if ( ! isset( $manifest['images'][ $key ] ) ) {
				$manifest['images'][ $key ] = array(
					'title'       => '',
					'description' => '',
				);
				$added = true;
			}
			if ( ! in_array( $key, $manifest['custom_order'], true ) ) {
				$manifest['custom_order'][] = $key;
				$added                      = true;
			}
		}

		if ( ! $added ) {
			return true;
		}

		return self::write( $safe_dir, $manifest );
	}

	/**
	 * Allowed sorting modes.
	 *
	 * @return string[]
	 */
	public static function get_allowed_sortings() {
		return array(
			'custom',
			'name_asc',
			'name_desc',
			'date_desc',
			'date_asc',
		);
	}

	/**
	 * Normalize a sorting mode string to a supported value.
	 *
	 * @param string $sorting  Candidate sorting mode.
	 * @param string $fallback Fallback mode when invalid or empty.
	 * @return string
	 */
	public static function sanitize_sorting( $sorting, $fallback = self::DEFAULT_SORTING ) {
		$val     = sanitize_key( is_scalar( $sorting ) ? (string) $sorting : '' );
		$allowed = self::get_allowed_sortings();
		if ( in_array( $val, $allowed, true ) ) {
			return $val;
		}
		return in_array( $fallback, $allowed, true ) ? $fallback : self::DEFAULT_SORTING;
	}

	/**
	 * Check whether a filename is an allowed gallery image.
	 *
	 * @param string $filename File name.
	 * @return bool
	 */
	public static function is_supported_image_file( $filename ) {
		if ( ! is_string( $filename ) || '' === $filename || self::FILENAME === $filename ) {
			return false;
		}
		$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		return AFGP_Image_Formats::supports( $ext );
	}

	/**
	 * Allowed HTML tags and attributes for item and folder descriptions.
	 *
	 * @return array
	 */
	public static function get_allowed_description_tags() {
		return array(
			'p'          => array(),
			'br'         => array(),
			'strong'     => array(),
			'b'          => array(),
			'em'         => array(),
			'i'          => array(),
			'u'          => array(),
			'ul'         => array(),
			'ol'         => array(),
			'li'         => array(),
			'blockquote' => array(),
			'span'       => array(
				'class' => true,
			),
			'a'          => array(
				'href'   => true,
				'title'  => true,
				'target' => true,
				'rel'    => true,
			),
		);
	}

	/**
	 * Sanitize HTML description string.
	 *
	 * @param mixed $html Raw HTML input.
	 * @return string
	 */
	public static function sanitize_description( $html ) {
		$raw   = is_scalar( $html ) ? (string) $html : '';
		$clean = wp_kses( $raw, self::get_allowed_description_tags() );
		return trim( $clean );
	}

	/**
	 * Sanitize image metadata map keyed by filename.
	 *
	 * @param mixed $raw_images Raw images array.
	 * @return array<string, array{title: string, description: string}>
	 */
	private static function sanitize_images_map( $raw_images ) {
		if ( ! is_array( $raw_images ) ) {
			return array();
		}

		$clean = array();
		foreach ( $raw_images as $img_name => $meta ) {
			if ( ! is_string( $img_name ) || '' === $img_name ) {
				continue;
			}
			$key = sanitize_file_name( basename( $img_name ) );
			if ( '' === $key || ! self::is_supported_image_file( $key ) ) {
				continue;
			}
			$meta_arr  = is_array( $meta ) ? $meta : array();
			$title_val = isset( $meta_arr['title'] ) && is_scalar( $meta_arr['title'] )
				? sanitize_text_field( (string) $meta_arr['title'] )
				: '';
			$desc_val  = isset( $meta_arr['description'] )
				? self::sanitize_description( $meta_arr['description'] )
				: '';

			$clean[ $key ] = array(
				'title'       => $title_val,
				'description' => $desc_val,
			);
		}

		return $clean;
	}

	/**
	 * Sanitize a list of image filenames for custom_order.
	 *
	 * @param mixed $raw_order Raw custom order array.
	 * @return string[]
	 */
	public static function sanitize_custom_order( $raw_order ) {
		if ( ! is_array( $raw_order ) ) {
			return array();
		}

		$clean = array();
		$seen  = array();

		foreach ( $raw_order as $entry ) {
			if ( ! is_string( $entry ) || '' === $entry ) {
				continue;
			}
			$key = sanitize_file_name( basename( $entry ) );
			if ( '' === $key || ! self::is_supported_image_file( $key ) || isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$clean[]      = $key;
		}

		return $clean;
	}

	/**
	 * Build default manifest array for a folder.
	 *
	 * @return array
	 */
	public static function default_manifest() {
		return array(
			'version'      => self::VERSION,
			'title'        => '',
			'description'  => '',
			'sorting'      => self::DEFAULT_SORTING,
			'custom_order' => array(),
			'sizes_meta'   => array(
				'small_height'  => 0,
				'medium_height' => 0,
			),
			'images'       => array(),
		);
	}

	/**
	 * Read manifest data from disk without pruning image entries.
	 *
	 * @param string $dir_path Real directory path on disk.
	 * @return array
	 */
	public static function read_raw_manifest( $dir_path ) {
		$manifest = self::default_manifest();
		$safe_dir = self::resolve_safe_dir( $dir_path );
		if ( false === $safe_dir ) {
			return $manifest;
		}

		$file_path = $safe_dir . DIRECTORY_SEPARATOR . self::FILENAME;

		if ( file_exists( $file_path ) ) {
			$manifest['_error'] = __( 'Cannot read manifest.json. Check file permissions before retrying.', 'admiror-folder-gallery' );
			if ( ! is_file( $file_path ) || ! is_readable( $file_path ) ) {
				return $manifest;
			}
			$raw = file_get_contents( $file_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( false !== $raw ) {
				$manifest['_error'] = __( 'Invalid manifest.json. Repair the original or restore a backup before editing this gallery.', 'admiror-folder-gallery' );
			}
			if ( false !== $raw && '' !== trim( $raw ) ) {
				$decoded = json_decode( $raw, true );
				if ( is_array( $decoded ) && '{' === substr( ltrim( $raw ), 0, 1 ) ) {
					foreach ( array( 'images', 'custom_order', 'sizes_meta' ) as $field ) {
						if ( array_key_exists( $field, $decoded ) && ! is_array( $decoded[ $field ] ) ) {
							return $manifest;
						}
					}
					unset( $manifest['_error'] );
					$manifest['_revision'] = hash( 'sha256', $raw );
					if ( isset( $decoded['title'] ) && is_scalar( $decoded['title'] ) ) {
						$manifest['title'] = sanitize_text_field( (string) $decoded['title'] );
					}
					if ( isset( $decoded['description'] ) ) {
						$manifest['description'] = self::sanitize_description( $decoded['description'] );
					}
					if ( isset( $decoded['sorting'] ) ) {
						$manifest['sorting'] = self::sanitize_sorting( $decoded['sorting'], self::DEFAULT_SORTING );
					}
					if ( isset( $decoded['custom_order'] ) ) {
						$manifest['custom_order'] = self::sanitize_custom_order( $decoded['custom_order'] );
					}
					if ( isset( $decoded['sizes_meta'] ) && is_array( $decoded['sizes_meta'] ) ) {
						$manifest['sizes_meta'] = array(
							'small_height'  => isset( $decoded['sizes_meta']['small_height'] ) ? (int) $decoded['sizes_meta']['small_height'] : 0,
							'medium_height' => isset( $decoded['sizes_meta']['medium_height'] ) ? (int) $decoded['sizes_meta']['medium_height'] : 0,
						);
					}
					if ( isset( $decoded['images'] ) ) {
						$manifest['images'] = self::sanitize_images_map( $decoded['images'] );
					}
				}
			}
		}

		return $manifest;
	}

	/**
	 * Read and sync manifest.json against actual image files in a directory.
	 *
	 * @param string $dir_path         Real directory path on disk.
	 * @param array  $disk_image_names List of image filenames currently on disk in this folder.
	 * @param bool   $write_if_changed Whether to persist sync changes to disk.
	 * @return array
	 */
	public static function read_and_sync( $dir_path, $disk_image_names = array(), $write_if_changed = false ) {
		$safe_dir = self::resolve_safe_dir( $dir_path );
		if ( false === $safe_dir ) {
			return self::default_manifest();
		}

		$file_path = $safe_dir . DIRECTORY_SEPARATOR . self::FILENAME;
		$changed   = ! file_exists( $file_path );
		$manifest  = self::read_raw_manifest( $safe_dir );

		if ( isset( $manifest['_error'] ) ) {
			return $manifest;
		}

		$valid_disk_images = array_values(
			array_filter(
				is_array( $disk_image_names ) ? $disk_image_names : array(),
				array( __CLASS__, 'is_supported_image_file' )
			)
		);
		$disk_set = array_flip( $valid_disk_images );

		foreach ( array_keys( $manifest['images'] ) as $existing_key ) {
			if ( ! isset( $disk_set[ $existing_key ] ) ) {
				unset( $manifest['images'][ $existing_key ] );
				$changed = true;
			}
		}

		foreach ( $valid_disk_images as $disk_img ) {
			if ( ! isset( $manifest['images'][ $disk_img ] ) ) {
				$manifest['images'][ $disk_img ] = array(
					'title'       => '',
					'description' => '',
				);
				$changed = true;
			}
		}

		$synced_order = array();
		$seen_order   = array();

		foreach ( $manifest['custom_order'] as $ordered_name ) {
			if ( isset( $disk_set[ $ordered_name ] ) && ! isset( $seen_order[ $ordered_name ] ) ) {
				$seen_order[ $ordered_name ] = true;
				$synced_order[]              = $ordered_name;
			} else {
				$changed = true;
			}
		}

		foreach ( $valid_disk_images as $disk_img ) {
			if ( ! isset( $seen_order[ $disk_img ] ) ) {
				$seen_order[ $disk_img ] = true;
				$synced_order[]          = $disk_img;
				$changed                 = true;
			}
		}

		$manifest['custom_order'] = $synced_order;

		if ( $write_if_changed && $changed ) {
			if ( ! self::write( $safe_dir, $manifest ) ) {
				$manifest['_error'] = __( 'Manifest synchronization failed. Refresh to reload changes and check folder permissions.', 'admiror-folder-gallery' );
			} else {
				return self::read_raw_manifest( $safe_dir );
			}
		}

		return $manifest;
	}

	/**
	 * Update sizes_meta in manifest.json when variant dimensions are generated or refreshed.
	 *
	 * @param string $dir_path      Real directory path on disk.
	 * @param int    $small_height  Generated small max height.
	 * @param int    $medium_height Generated medium max height.
	 * @return bool
	 */
	public static function update_sizes_meta( $dir_path, $small_height, $medium_height ) {
		$safe_dir = self::resolve_safe_dir( $dir_path );
		if ( false === $safe_dir ) {
			return false;
		}

		$manifest               = self::read_raw_manifest( $safe_dir );
		$manifest['sizes_meta'] = array(
			'small_height'  => (int) $small_height,
			'medium_height' => (int) $medium_height,
		);
		return self::write( $safe_dir, $manifest );
	}

	/**
	 * Update folder sorting mode and optionally custom_order in manifest.json.
	 *
	 * @param string        $dir_path     Real directory path on disk.
	 * @param string        $sorting      New sorting mode.
	 * @param string[]|null $custom_order Optional custom order list to save.
	 * @return array|WP_Error
	 */
	public static function update_sorting( $dir_path, $sorting, $custom_order = null ) {
		$safe_dir = self::resolve_safe_dir( $dir_path );
		if ( false === $safe_dir ) {
			return new WP_Error(
				'afgp_invalid_manifest_dir',
				__( 'Invalid directory path for manifest update.', 'admiror-folder-gallery' )
			);
		}

		$manifest            = self::read_raw_manifest( $safe_dir );
		$manifest['sorting'] = self::sanitize_sorting( $sorting, self::DEFAULT_SORTING );

		if ( null !== $custom_order ) {
			$manifest['custom_order'] = self::sanitize_custom_order( $custom_order );
		}

		if ( ! self::write( $safe_dir, $manifest ) ) {
			self::log_write_failure( 'update_sorting', $safe_dir );
			return new WP_Error(
				'afgp_sorting_write_failed',
				__( 'Could not save sorting settings to manifest.json.', 'admiror-folder-gallery' )
			);
		}

		return array(
			'sorting'      => $manifest['sorting'],
			'custom_order' => $manifest['custom_order'],
		);
	}

	/**
	 * Log manifest write failure when WP_DEBUG_LOG is enabled.
	 *
	 * @param string $context  Operation context.
	 * @param string $dir_path Directory path.
	 */
	private static function log_write_failure( $context, $dir_path ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && function_exists( 'error_log' ) ) {
			error_log( sprintf( '[AFGP_Manifest] Failed to write manifest (%s) in: %s', $context, (string) $dir_path ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}

	/**
	 * Write manifest.json with a local lock and revision check.
	 *
	 * @param string $dir_path Real directory path on disk.
	 * @param array  $manifest Manifest data.
	 * @return bool
	 */
	public static function write( $dir_path, $manifest ) {
		if ( isset( $manifest['_error'] ) ) {
			return false;
		}
		$safe_dir = self::resolve_safe_dir( $dir_path );
		if ( false === $safe_dir ) {
			return false;
		}

		$wp_filesystem = AFGP_Storage::get_filesystem();
		if ( null === $wp_filesystem || ! $wp_filesystem->is_writable( $safe_dir ) ) {
			return false;
		}

		$clean_images = self::sanitize_images_map( isset( $manifest['images'] ) ? $manifest['images'] : array() );

		$sizes_meta = isset( $manifest['sizes_meta'] ) && is_array( $manifest['sizes_meta'] )
			? $manifest['sizes_meta']
			: array();

		$custom_order = isset( $manifest['custom_order'] )
			? self::sanitize_custom_order( $manifest['custom_order'] )
			: array_keys( $clean_images );

		$payload = array(
			'version'      => self::VERSION,
			'title'        => isset( $manifest['title'] ) && is_scalar( $manifest['title'] ) ? sanitize_text_field( (string) $manifest['title'] ) : '',
			'description'  => isset( $manifest['description'] ) ? self::sanitize_description( $manifest['description'] ) : '',
			'sorting'      => isset( $manifest['sorting'] ) ? self::sanitize_sorting( $manifest['sorting'], self::DEFAULT_SORTING ) : self::DEFAULT_SORTING,
			'custom_order' => $custom_order,
			'sizes_meta'   => array(
				'small_height'  => isset( $sizes_meta['small_height'] ) ? (int) $sizes_meta['small_height'] : 0,
				'medium_height' => isset( $sizes_meta['medium_height'] ) ? (int) $sizes_meta['medium_height'] : 0,
			),
			'images'       => $clean_images,
		);

		$json = wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		if ( false === $json ) {
			return false;
		}

		$file_path = $safe_dir . DIRECTORY_SEPARATOR . self::FILENAME;
		$chmod     = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;

		// Use a stable lock file because replacing the manifest changes its inode.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.PHP.NoSilencedErrors.Discouraged -- flock requires a native file handle for concurrent manifest writes.
		$lock = @fopen( $safe_dir . DIRECTORY_SEPARATOR . '.afgp.lock', 'c' );
		if ( ! $lock ) {
			return false;
		}
		$temp = null;
		try {
			if ( ! flock( $lock, LOCK_EX ) ) {
				return false;
			}
			clearstatcache( true, $file_path );
			$current = null;
			if ( file_exists( $file_path ) ) {
				$current_contents = $wp_filesystem->get_contents( $file_path );
				if ( false === $current_contents ) {
					return false;
				}
				$current = hash( 'sha256', $current_contents );
			}
			if ( $current !== ( $manifest['_revision'] ?? null ) ) {
				return false;
			}
			$temp = tempnam( $safe_dir, '.afgp-' );
			$bytes = $json . PHP_EOL;
			if ( ! $temp || dirname( $temp ) !== $safe_dir || ! $wp_filesystem->put_contents( $temp, $bytes, $chmod ) ) {
				return false;
			}
			$temp_contents = $wp_filesystem->get_contents( $temp );
			if ( false === $temp_contents || strlen( $bytes ) !== strlen( $temp_contents ) || ! $wp_filesystem->chmod( $temp, $chmod ) ) {
				return false;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rename, WordPress.PHP.NoSilencedErrors.Discouraged -- Atomic replacement keeps readers from observing a partially written manifest.
			return @rename( $temp, $file_path );
		} finally {
			if ( $temp && file_exists( $temp ) ) {
				wp_delete_file( $temp );
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Releases the native lock handle acquired above.
			fclose( $lock );
		}
	}

	/**
	 * Update title and description for a folder or an image inside a folder.
	 *
	 * @param string $dir_path    Real directory path containing the target (or being the folder itself).
	 * @param string $kind        'folder' or 'image'.
	 * @param string $item_name   Image filename (when kind === 'image') or unused when kind === 'folder'.
	 * @param string $title       New display title (can be empty).
	 * @param string $description New HTML description.
	 * @return array|WP_Error
	 */
	public static function update_item_details( $dir_path, $kind, $item_name, $title, $description ) {
		$safe_dir = self::resolve_safe_dir( $dir_path );
		if ( false === $safe_dir ) {
			return new WP_Error(
				'afgp_invalid_manifest_dir',
				__( 'Invalid directory path.', 'admiror-folder-gallery' )
			);
		}

		$clean_title = is_scalar( $title ) ? sanitize_text_field( (string) $title ) : '';
		$clean_desc  = self::sanitize_description( $description );

		if ( 'folder' === $kind ) {
			$manifest                = self::read_raw_manifest( $safe_dir );
			$manifest['title']       = $clean_title;
			$manifest['description'] = $clean_desc;

			if ( ! self::write( $safe_dir, $manifest ) ) {
				self::log_write_failure( 'update_folder_details', $safe_dir );
				return new WP_Error(
					'afgp_manifest_write_failed',
					__( 'Could not save folder details to manifest.json.', 'admiror-folder-gallery' )
				);
			}

			return array(
				'title'       => $manifest['title'],
				'description' => $manifest['description'],
			);
		}

		$disk_images = array();
		$entries     = @scandir( $safe_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $entries ) {
			return new WP_Error( 'afgp_scan_failed', __( 'Cannot list images to update metadata.', 'admiror-folder-gallery' ) );
		}
		if ( is_array( $entries ) ) {
			foreach ( $entries as $entry ) {
				if ( '.' === $entry || '..' === $entry ) {
					continue;
				}
				if ( is_file( $safe_dir . DIRECTORY_SEPARATOR . $entry ) && ! AFGP_Image_Sizes::is_generated_variant( $entry ) && self::is_supported_image_file( $entry ) ) {
					$disk_images[] = $entry;
				}
			}
		}

		$manifest = self::read_and_sync( $safe_dir, $disk_images, false );
		$img_key  = basename( is_scalar( $item_name ) ? (string) $item_name : '' );

		if ( '' === $img_key || ! self::is_supported_image_file( $img_key ) ) {
			return new WP_Error(
				'afgp_invalid_image_name',
				__( 'Invalid image filename.', 'admiror-folder-gallery' )
			);
		}

		$manifest['images'][ $img_key ] = array(
			'title'       => $clean_title,
			'description' => $clean_desc,
		);

		if ( ! self::write( $safe_dir, $manifest ) ) {
			self::log_write_failure( 'update_image_details', $safe_dir );
			return new WP_Error(
				'afgp_manifest_write_failed',
				__( 'Could not save image details to manifest.json.', 'admiror-folder-gallery' )
			);
		}

		return $manifest['images'][ $img_key ];
	}

	/**
	 * Transfer image metadata entry when an image is renamed inside a folder.
	 *
	 * @param string $parent_dir Real path of parent directory.
	 * @param string $old_name   Old filename.
	 * @param string $new_name   New filename.
	 * @return bool
	 */
	public static function handle_image_rename( $parent_dir, $old_name, $new_name ) {
		$safe_dir = self::resolve_safe_dir( $parent_dir );
		if ( false === $safe_dir ) {
			return false;
		}

		$old_key  = basename( is_scalar( $old_name ) ? (string) $old_name : '' );
		$new_key  = basename( is_scalar( $new_name ) ? (string) $new_name : '' );
		$manifest = self::read_raw_manifest( $safe_dir );

		if ( isset( $manifest['images'][ $old_key ] ) ) {
			$meta = $manifest['images'][ $old_key ];
			unset( $manifest['images'][ $old_key ] );
			$manifest['images'][ $new_key ] = $meta;
		} else {
			$manifest['images'][ $new_key ] = array(
				'title'       => '',
				'description' => '',
			);
		}

		if ( ! empty( $manifest['custom_order'] ) ) {
			$updated_order = array();
			$replaced      = false;
			foreach ( $manifest['custom_order'] as $entry ) {
				if ( $entry === $old_key ) {
					if ( ! $replaced ) {
						$updated_order[] = $new_key;
						$replaced        = true;
					}
				} elseif ( $entry !== $new_key ) {
					$updated_order[] = $entry;
				}
			}
			if ( ! $replaced ) {
				$updated_order[] = $new_key;
			}
			$manifest['custom_order'] = $updated_order;
		}

		$written = self::write( $safe_dir, $manifest );
		if ( ! $written ) {
			self::log_write_failure( 'rename', $safe_dir );
		}
		return $written;
	}

	/**
	 * Remove image metadata entry when an image is deleted.
	 *
	 * @param string $parent_dir Real path of parent directory.
	 * @param string $file_name  Deleted filename.
	 * @return bool
	 */
	public static function handle_image_delete( $parent_dir, $file_name ) {
		$safe_dir = self::resolve_safe_dir( $parent_dir );
		if ( false === $safe_dir ) {
			return false;
		}

		$key      = basename( is_scalar( $file_name ) ? (string) $file_name : '' );
		$manifest = self::read_raw_manifest( $safe_dir );
		$changed  = false;

		if ( isset( $manifest['images'][ $key ] ) ) {
			unset( $manifest['images'][ $key ] );
			$changed = true;
		}

		if ( ! empty( $manifest['custom_order'] ) ) {
			$filtered = array_values(
				array_filter(
					$manifest['custom_order'],
					function ( $entry ) use ( $key ) {
						return $entry !== $key;
					}
				)
			);
			if ( count( $filtered ) !== count( $manifest['custom_order'] ) ) {
				$manifest['custom_order'] = $filtered;
				$changed                  = true;
			}
		}

		if ( ! $changed ) {
			return true;
		}

		$written = self::write( $safe_dir, $manifest );
		if ( ! $written ) {
			self::log_write_failure( 'delete', $safe_dir );
		}
		return $written;
	}

	/**
	 * Copy image metadata entry from source folder manifest to destination folder manifest.
	 *
	 * @param string $src_dir  Source folder real path.
	 * @param string $src_name Source image filename.
	 * @param string $dst_dir  Destination folder real path.
	 * @param string $dst_name Destination image filename.
	 * @return bool
	 */
	public static function copy_image_metadata( $src_dir, $src_name, $dst_dir, $dst_name ) {
		$safe_src_dir = self::resolve_safe_dir( $src_dir );
		$safe_dst_dir = self::resolve_safe_dir( $dst_dir );
		if ( false === $safe_src_dir || false === $safe_dst_dir ) {
			return false;
		}

		$src_key      = basename( is_scalar( $src_name ) ? (string) $src_name : '' );
		$dst_key      = basename( is_scalar( $dst_name ) ? (string) $dst_name : '' );
		$src_manifest = self::read_raw_manifest( $safe_src_dir );

		$meta = isset( $src_manifest['images'][ $src_key ] )
			? $src_manifest['images'][ $src_key ]
			: array(
				'title'       => '',
				'description' => '',
			);

		$dst_manifest                       = self::read_raw_manifest( $safe_dst_dir );
		$dst_manifest['images'][ $dst_key ] = $meta;
		if ( ! in_array( $dst_key, $dst_manifest['custom_order'], true ) ) {
			$dst_manifest['custom_order'][] = $dst_key;
		}

		$written = self::write( $safe_dst_dir, $dst_manifest );
		if ( ! $written ) {
			self::log_write_failure( 'copy_metadata', $safe_dst_dir );
		}
		return $written;
	}
}