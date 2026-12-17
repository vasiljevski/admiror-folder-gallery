<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Scanner {

	/**
	 * Scan a directory and return sorted folders and images synced with manifest.json.
	 *
	 * @param string $relative_path Relative path inside galleries (empty for root).
	 * @return array|WP_Error
	 */
	public static function scan( $relative_path = '' ) {
		$base_dir = AFGP_Storage::get_galleries_dir();
		$base_url = AFGP_Storage::get_galleries_url();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}
		if ( is_wp_error( $base_url ) ) {
			return $base_url;
		}

		$relative_path = trim( str_replace( '\\', '/', $relative_path ), '/' );
		$target_dir    = '' === $relative_path ? $base_dir : trailingslashit( $base_dir ) . $relative_path;
		$target_url    = '' === $relative_path ? $base_url : trailingslashit( $base_url ) . $relative_path;

		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if ( is_link( $target_dir ) || ! AFGP_Storage::is_within_base( $real_target, $real_base, true ) ) {
			return new WP_Error(
				'afgp_invalid_path',
				__( 'Invalid folder path.', 'admiror-folder-gallery' )
			);
		}

		$storage_result = AFGP_Storage::ensure_dir_with_index( $real_target );
		if ( is_wp_error( $storage_result ) ) {
			return $storage_result;
		}

		$items = @scandir( $real_target ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $items ) {
			return new WP_Error(
				'afgp_read_failed',
				__( 'Could not read folder contents.', 'admiror-folder-gallery' )
			);
		}

		$raw_folders      = array();
		$raw_images       = array();
		$disk_image_names = array();

		foreach ( $items as $item ) {
			$full_path = $real_target . DIRECTORY_SEPARATOR . $item;
			if (
				'.' === $item[0] ||
				is_link( $full_path ) ||
				AFGP_Manifest::FILENAME === $item ||
				( is_file( $full_path ) && AFGP_Image_Sizes::is_generated_variant( $item ) )
			) {
				continue;
			}

			if ( is_dir( $full_path ) ) {
				$raw_folders[] = array(
					'name'      => $item,
					'full_path' => $full_path,
				);
			} elseif ( is_file( $full_path ) ) {
				$ext = strtolower( pathinfo( $item, PATHINFO_EXTENSION ) );
				if ( ! AFGP_Image_Formats::supports( $ext ) ) {
					continue;
				}

				$disk_image_names[] = $item;
				$raw_images[]       = array(
					'name'      => $item,
					'ext'       => $ext,
					'full_path' => $full_path,
				);
			}
		}

		$manifest = AFGP_Manifest::read_and_sync( $real_target, $disk_image_names, true );

		if ( isset( $manifest['_error'] ) ) {
			return new WP_Error( 'afgp_manifest_read', $manifest['_error'] );
		}
		$needs_sizes = $manifest['sizes_meta']['small_height'] !== AFGP_Image_Sizes::get_small_height()
			|| $manifest['sizes_meta']['medium_height'] !== AFGP_Image_Sizes::get_medium_height();

		$folders = array();
		foreach ( $raw_folders as $f ) {
			$item         = $f['name'];
			$full_path    = $f['full_path'];
			$mtime        = @filemtime( $full_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$sub_manifest = AFGP_Manifest::read_raw_manifest( $full_path );

			$folders[] = array(
				'kind'        => 'folder',
				'name'        => $item,
				'title'       => isset( $sub_manifest['title'] ) ? $sub_manifest['title'] : '',
				'description' => isset( $sub_manifest['description'] ) ? $sub_manifest['description'] : '',
				'path'        => '' === $relative_path ? $item : $relative_path . '/' . $item,
				'mtime'       => $mtime ? $mtime : 0,
				'type'        => __( 'Folder', 'admiror-folder-gallery' ),
				'image_count' => self::count_images_in_dir( $full_path ),
			);
		}

		$images = array();
		foreach ( $raw_images as $img ) {
			$item      = $img['name'];
			$ext       = $img['ext'];
			$full_path = $img['full_path'];
			$mtime     = @filemtime( $full_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$filesize  = @filesize( $full_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$dim_info  = AFGP_Image_Sizes::inspect_image_dimensions( $full_path );

			$img_meta = isset( $manifest['images'][ $item ] ) && is_array( $manifest['images'][ $item ] )
				? $manifest['images'][ $item ]
				: array();

			$title       = isset( $img_meta['title'] ) ? $img_meta['title'] : '';
			$description = isset( $img_meta['description'] ) ? $img_meta['description'] : '';

			$images[] = array(
				'kind'        => 'image',
				'name'        => $item,
				'title'       => $title,
				'description' => $description,
				'path'        => '' === $relative_path ? $item : $relative_path . '/' . $item,
				'url'         => trailingslashit( $target_url ) . rawurlencode( $item ),
				'mtime'       => $mtime ? $mtime : 0,
				'type'        => strtoupper( $ext ),
				'filesize'    => false !== $filesize ? $filesize : 0,
				'width'       => $dim_info['width'],
				'height'      => $dim_info['height'],
				'megapixels'  => $dim_info['megapixels'],
				'too_large'   => $dim_info['too_large'],
				'variants'    => AFGP_Image_Sizes::get_variants_info( $real_target, $target_url, $item ),
			);
		}

		usort(
			$folders,
			function ( $a, $b ) {
				return strnatcasecmp( $a['name'], $b['name'] );
			}
		);

		usort(
			$images,
			function ( $a, $b ) {
				return strnatcasecmp( $a['name'], $b['name'] );
			}
		);

		$sorting      = isset( $manifest['sorting'] )
			? AFGP_Manifest::sanitize_sorting( $manifest['sorting'], AFGP_Manifest::DEFAULT_SORTING )
			: AFGP_Manifest::DEFAULT_SORTING;
		$custom_order = isset( $manifest['custom_order'] ) && is_array( $manifest['custom_order'] )
			? $manifest['custom_order']
			: array();

		foreach ( $images as $image ) {
			if ( ! $image['too_large'] && ( ! $image['variants']['small']['exists'] || ! $image['variants']['medium']['exists'] ) ) {
				$needs_sizes = true;
				break;
			}
		}

		self::sort_items( $folders, $images, $sorting, $custom_order );

		return array(
			'needs_sizes' => $needs_sizes && ! empty( $images ),
			'folders'      => $folders,
			'images'       => $images,
			'sorting'      => $sorting,
			'custom_order' => $custom_order,
		);
	}

	/**
	 * Sort folders and images arrays in-place according to the selected mode.
	 *
	 * @param array    $folders      Folders array (sorted in-place).
	 * @param array    $images       Images array (sorted in-place).
	 * @param string   $sorting      Sorting key: custom, name_asc, name_desc, date_desc, date_asc.
	 * @param string[] $custom_order Ordered image filenames for custom mode.
	 * @return void
	 */
	public static function sort_items( array &$folders, array &$images, $sorting = 'custom', array $custom_order = array() ) {
		$mode = class_exists( 'AFGP_Manifest' )
			? AFGP_Manifest::sanitize_sorting( $sorting, AFGP_Manifest::DEFAULT_SORTING )
			: 'custom';

		$folder_comparator = static function ( $a, $b ) use ( $mode ) {
			switch ( $mode ) {
				case 'name_desc':
					return -strnatcasecmp( $a['name'], $b['name'] );

				case 'date_desc':
					$a_time = isset( $a['mtime'] ) ? (int) $a['mtime'] : 0;
					$b_time = isset( $b['mtime'] ) ? (int) $b['mtime'] : 0;
					if ( $a_time === $b_time ) {
						return strnatcasecmp( $a['name'], $b['name'] );
					}
					return ( $b_time <=> $a_time );

				case 'date_asc':
					$a_time = isset( $a['mtime'] ) ? (int) $a['mtime'] : 0;
					$b_time = isset( $b['mtime'] ) ? (int) $b['mtime'] : 0;
					if ( $a_time === $b_time ) {
						return strnatcasecmp( $a['name'], $b['name'] );
					}
					return ( $a_time <=> $b_time );

				case 'custom':
				case 'name_asc':
				default:
					return strnatcasecmp( $a['name'], $b['name'] );
			}
		};

		usort( $folders, $folder_comparator );

		if ( 'custom' === $mode ) {
			$rank = array();
			foreach ( $custom_order as $idx => $filename ) {
				if ( is_string( $filename ) && '' !== $filename && ! isset( $rank[ $filename ] ) ) {
					$rank[ $filename ] = (int) $idx;
				}
			}

			usort(
				$images,
				static function ( $a, $b ) use ( $rank ) {
					$a_name = isset( $a['name'] ) ? (string) $a['name'] : '';
					$b_name = isset( $b['name'] ) ? (string) $b['name'] : '';
					$a_has  = isset( $rank[ $a_name ] );
					$b_has  = isset( $rank[ $b_name ] );

					if ( $a_has && $b_has ) {
						return ( $rank[ $a_name ] <=> $rank[ $b_name ] );
					}
					if ( $a_has !== $b_has ) {
						return $a_has ? -1 : 1;
					}
					return strnatcasecmp( $a_name, $b_name );
				}
			);
			return;
		}

		usort(
			$images,
			static function ( $a, $b ) use ( $mode ) {
				switch ( $mode ) {
					case 'name_desc':
						return -strnatcasecmp( $a['name'], $b['name'] );

					case 'date_desc':
						$a_time = isset( $a['mtime'] ) ? (int) $a['mtime'] : 0;
						$b_time = isset( $b['mtime'] ) ? (int) $b['mtime'] : 0;
						if ( $a_time === $b_time ) {
							return strnatcasecmp( $a['name'], $b['name'] );
						}
						return ( $b_time <=> $a_time );

					case 'date_asc':
						$a_time = isset( $a['mtime'] ) ? (int) $a['mtime'] : 0;
						$b_time = isset( $b['mtime'] ) ? (int) $b['mtime'] : 0;
						if ( $a_time === $b_time ) {
							return strnatcasecmp( $a['name'], $b['name'] );
						}
						return ( $a_time <=> $b_time );

					case 'name_asc':
					default:
						return strnatcasecmp( $a['name'], $b['name'] );
				}
			}
		);
	}

	/**
	 * Force regenerate small and medium variants for all images in a folder.
	 *
	 * @param string $relative_path Relative path inside galleries (empty for root).
	 * @return array|WP_Error
	 */
	public static function regenerate_folder_sizes( $relative_path, $force = true, $batch = null ) {
		$base_dir = AFGP_Storage::get_galleries_dir();
		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', (string) $relative_path ), '/' );
		$target_dir    = '' === $relative_path ? $base_dir : trailingslashit( $base_dir ) . $relative_path;

		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if ( is_link( $target_dir ) || ! AFGP_Storage::is_within_base( $real_target, $real_base, true ) || ! is_dir( $real_target ) ) {
			return new WP_Error(
				'afgp_invalid_folder_path',
				__( 'Invalid folder path.', 'admiror-folder-gallery' )
			);
		}

		return AFGP_Image_Sizes::process_directory( $real_target, $force, null, $batch );
	}

	/**
	 * Count allowed original image files directly inside the given directory.
	 *
	 * @param string $dir_path Absolute directory path.
	 * @return int
	 */
	private static function count_images_in_dir( $dir_path ) {
		$items = @scandir( $dir_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $items ) {
			return 0;
		}

		$count = 0;
		foreach ( $items as $item ) {
			$full_path = $dir_path . DIRECTORY_SEPARATOR . $item;
			if (
				'.' === $item[0] ||
				is_link( $full_path ) ||
				AFGP_Manifest::FILENAME === $item ||
				AFGP_Image_Sizes::is_generated_variant( $item )
			) {
				continue;
			}

			if ( is_file( $full_path ) ) {
				$ext = strtolower( pathinfo( $item, PATHINFO_EXTENSION ) );
				if ( AFGP_Image_Formats::supports( $ext ) ) {
					$count++;
				}
			}
		}

		return $count;
	}

	/**
	 * Delete a file or folder (recursively) inside the galleries directory.
	 *
	 * @param string $relative_path Relative path inside galleries.
	 * @return true|WP_Error
	 */
	public static function delete( $relative_path ) {
		$base_dir = AFGP_Storage::get_galleries_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', $relative_path ), '/' );
		if ( '' === $relative_path ) {
			return new WP_Error(
				'afgp_cannot_delete_root',
				__( 'Cannot delete the root gallery folder.', 'admiror-folder-gallery' )
			);
		}

		$target_path = trailingslashit( $base_dir ) . $relative_path;

		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_path );

		if ( is_link( $target_path ) || ! AFGP_Storage::is_within_base( $real_target, $real_base, false ) ) {
			return new WP_Error(
				'afgp_invalid_delete_path',
				__( 'Invalid item path for deletion.', 'admiror-folder-gallery' )
			);
		}

		if ( is_dir( $real_target ) ) {
			if ( ! AFGP_Zip_Importer::delete_directory_recursive( $real_target ) ) {
				return new WP_Error(
					'afgp_delete_dir_failed',
					__( 'Could not delete the selected folder.', 'admiror-folder-gallery' )
				);
			}
			return true;
		}

		if ( is_file( $real_target ) ) {
			$parent_dir = dirname( $real_target );
			$file_name  = basename( $real_target );

			wp_delete_file( $real_target );
			if ( file_exists( $real_target ) ) {
				return new WP_Error(
					'afgp_delete_file_failed',
					__( 'Could not delete the selected file.', 'admiror-folder-gallery' )
				);
			}

			$cleaned = AFGP_Image_Sizes::delete_for_image( $parent_dir, $file_name );
			$updated = AFGP_Manifest::handle_image_delete( $parent_dir, $file_name );
			if ( ! $cleaned || ! $updated ) {
				return new WP_Error(
					'afgp_partial_delete',
					sprintf(
						/* translators: %s: deleted image file name. */
						__( '%s deleted. Refresh to sync metadata and check for leftover previews.', 'admiror-folder-gallery' ),
						$file_name
					)
				);
			}
			return true;
		}

		return new WP_Error(
			'afgp_item_not_found',
			__( 'Selected item was not found.', 'admiror-folder-gallery' )
		);
	}

	/**
	 * Upload one or more image files into the target relative directory without adding Media attachments.
	 *
	 * @param string $relative_path Relative path inside galleries (empty for root).
	 * @param array  $files         Normalized array of uploaded file entries from $_FILES.
	 * @return array|WP_Error       Summary with uploaded count and any per-file errors.
	 */
	public static function upload_images( $relative_path, $files ) {
		$base_dir = AFGP_Storage::get_galleries_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', $relative_path ), '/' );
		$target_dir    = '' === $relative_path ? $base_dir : trailingslashit( $base_dir ) . $relative_path;

		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if ( is_link( $target_dir ) || ! AFGP_Storage::is_within_base( $real_target, $real_base, true ) || ! is_dir( $real_target ) ) {
			return new WP_Error(
				'afgp_invalid_upload_path',
				__( 'Invalid target folder for upload.', 'admiror-folder-gallery' )
			);
		}

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}


		$max_bytes      = (int) wp_max_upload_size();
		$uploaded       = 0;
		$errors         = array();
		$uploaded_names = array();

		foreach ( $files as $file ) {
			$original_name = isset( $file['name'] ) ? $file['name'] : '';
			$upload_error  = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
			$tmp_name      = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
			$file_size     = isset( $file['size'] ) ? (int) $file['size'] : 0;

			if ( UPLOAD_ERR_OK !== $upload_error || '' === $tmp_name ) {
				$errors[] = self::format_upload_error( $upload_error, $original_name );
				continue;
			}

			if ( ! is_uploaded_file( $tmp_name ) ) {
				$errors[] = sprintf(
					/* translators: %s: file name */
					__( 'Invalid uploaded file: %s', 'admiror-folder-gallery' ),
					$original_name
				);
				continue;
			}

			$real_size = $file_size > 0 ? $file_size : (int) @filesize( $tmp_name ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( $max_bytes > 0 && $real_size > $max_bytes ) {
				$errors[] = sprintf(
					/* translators: 1: file name, 2: formatted maximum upload size */
					__( 'The file "%1$s" exceeds the maximum allowed upload size of %2$s.', 'admiror-folder-gallery' ),
					$original_name,
					size_format( $max_bytes )
				);
				continue;
			}

			$clean_name = sanitize_file_name( $original_name );
			if ( '' === $clean_name ) {
				$clean_name = 'image';
			}

			if ( AFGP_Image_Sizes::is_generated_variant( $clean_name ) ) {
				$errors[] = sprintf(
					/* translators: %s: image file name. */
					__( 'Rename %s before uploading. The suffixes -afgp-small and -afgp-medium are reserved for previews.', 'admiror-folder-gallery' ),
					$original_name
				);
				continue;
			}
			$unique_name = wp_unique_filename( $real_target, $clean_name );
			$destination = $real_target . DIRECTORY_SEPARATOR . $unique_name;

			$single_file = array(
				'name'     => $unique_name,
				'type'     => isset( $file['type'] ) ? $file['type'] : '',
				'tmp_name' => $tmp_name,
				'error'    => $upload_error,
				'size'     => $real_size,
			);

			$filter_dir = static function ( $dirs ) use ( $real_target ) {
				$dirs['path']   = $real_target;
				$dirs['subdir'] = '';
				return $dirs;
			};

			add_filter( 'upload_dir', $filter_dir, 999 );
			$handled = wp_handle_upload(
				$single_file,
				array(
					'test_form' => false,
					'mimes'     => AFGP_Image_Formats::MIMES,
				)
			);
			remove_filter( 'upload_dir', $filter_dir, 999 );

			if ( ! is_array( $handled ) || ! empty( $handled['error'] ) || empty( $handled['file'] ) ) {
				$wp_err   = ( is_array( $handled ) && ! empty( $handled['error'] ) ) ? wp_strip_all_tags( $handled['error'] ) : '';
				$errors[] = $wp_err
					? sprintf( '%1$s (%2$s)', $original_name, $wp_err )
					: sprintf(
						/* translators: %s: file name */
						__( 'Could not save file: %s', 'admiror-folder-gallery' ),
						$original_name
					);
				continue;
			}

			$saved_file = $handled['file'];
			if ( ! file_exists( $saved_file ) && file_exists( $destination ) ) {
				$saved_file = $destination;
			}

			$real_saved = realpath( $saved_file );
			if ( false === $real_saved || ! AFGP_Storage::is_within_base( $real_saved, $real_target, false ) || ! file_exists( $real_saved ) ) {
				if ( file_exists( $saved_file ) ) {
					wp_delete_file( $saved_file );
				}
				$errors[] = sprintf(
					/* translators: %s: file name */
					__( 'Could not save file: %s', 'admiror-folder-gallery' ),
					$original_name
				);
				continue;
			}

			$destination = $real_saved;
			$unique_name = basename( $destination );

			$sizes = AFGP_Image_Sizes::generate_for_image( $destination, true );
			if ( ! $sizes['small'] || ! $sizes['medium'] ) {
				$errors[] = sprintf(
					/* translators: %s: uploaded image file name. */
					__( 'Uploaded %s without all previews. Check dimensions and regenerate sizes.', 'admiror-folder-gallery' ),
					$unique_name
				);
			}
			$uploaded++;
			$uploaded_names[] = $unique_name;
		}

		if ( $uploaded > 0 && ! AFGP_Manifest::ensure_images_registered( $real_target, $uploaded_names ) ) {
			$errors[] = __( 'Images uploaded. Could not register metadata. Refresh the folder to retry.', 'admiror-folder-gallery' );
		}

		if ( 0 === $uploaded && ! empty( $errors ) ) {
			return new WP_Error( 'afgp_upload_failed', implode( ' ', $errors ) );
		}

		return array(
			'uploaded' => $uploaded,
			'errors'   => $errors,
		);
	}

	/**
	 * Delegate ZIP archive import to AFGP_Zip_Importer.
	 *
	 * @param string $relative_path Relative path inside galleries (empty for root).
	 * @param array  $file          Uploaded file entry from $_FILES.
	 * @return array|WP_Error
	 */
	public static function upload_zip( $relative_path, array $file ) {
		return AFGP_Zip_Importer::import_zip( $relative_path, $file );
	}

	/**
	 * Create a new subfolder inside the target relative directory.
	 *
	 * @param string $relative_path Relative path inside galleries (empty for root).
	 * @param string $folder_name   Requested folder name.
	 * @return array|WP_Error
	 */
	public static function create_folder( $relative_path, $folder_name ) {
		$base_dir = AFGP_Storage::get_galleries_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', $relative_path ), '/' );
		$target_dir    = '' === $relative_path ? $base_dir : trailingslashit( $base_dir ) . $relative_path;

		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if ( is_link( $target_dir ) || ! AFGP_Storage::is_within_base( $real_target, $real_base, true ) || ! is_dir( $real_target ) ) {
			return new WP_Error(
				'afgp_invalid_parent_path',
				__( 'Invalid parent folder path.', 'admiror-folder-gallery' )
			);
		}

		$clean_name = sanitize_file_name( trim( (string) $folder_name ) );
		if ( '' === $clean_name || '.' === $clean_name || '..' === $clean_name ) {
			return new WP_Error(
				'afgp_invalid_folder_name',
				__( 'Please enter a valid folder name.', 'admiror-folder-gallery' )
			);
		}

		$new_folder_path = $real_target . DIRECTORY_SEPARATOR . $clean_name;

		if ( file_exists( $new_folder_path ) ) {
			return new WP_Error(
				'afgp_folder_exists',
				__( 'A folder or file with that name already exists.', 'admiror-folder-gallery' )
			);
		}

		if ( ! wp_mkdir_p( $new_folder_path ) ) {
			return new WP_Error(
				'afgp_create_folder_failed',
				__( 'Could not create the new folder.', 'admiror-folder-gallery' )
			);
		}

		$prepare_result = AFGP_Zip_Importer::prepare_gallery_folder( $new_folder_path );
		if ( is_wp_error( $prepare_result ) ) {
			return $prepare_result;
		}

		return array(
			'name' => $clean_name,
			'path' => '' === $relative_path ? $clean_name : $relative_path . '/' . $clean_name,
		);
	}

	/**
	 * Copy a file or folder (recursively) into the target folder inside galleries.
	 *
	 * @param string $source_relative_path        Relative path of item to copy.
	 * @param string $target_folder_relative_path Relative path of destination folder (empty for root).
	 * @return array|WP_Error
	 */
	public static function paste_item( $source_relative_path, $target_folder_relative_path ) {
		$base_dir = AFGP_Storage::get_galleries_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$source_rel = trim( str_replace( '\\', '/', $source_relative_path ), '/' );
		$target_rel = trim( str_replace( '\\', '/', $target_folder_relative_path ), '/' );

		if ( '' === $source_rel ) {
			return new WP_Error(
				'afgp_invalid_source',
				__( 'Cannot copy the root gallery folder.', 'admiror-folder-gallery' )
			);
		}

		$real_base   = realpath( $base_dir );
		$real_source = realpath( trailingslashit( $base_dir ) . $source_rel );
		$target_dir  = '' === $target_rel ? $base_dir : trailingslashit( $base_dir ) . $target_rel;
		$real_target = realpath( $target_dir );

		if (
			is_link( trailingslashit( $base_dir ) . $source_rel ) ||
			is_link( $target_dir ) ||
			! AFGP_Storage::is_within_base( $real_source, $real_base, false ) ||
			! AFGP_Storage::is_within_base( $real_target, $real_base, true ) ||
			! is_dir( $real_target )
		) {
			return new WP_Error(
				'afgp_invalid_paste_path',
				__( 'Invalid source or destination path.', 'admiror-folder-gallery' )
			);
		}

		$source_name = basename( $real_source );

		if ( is_dir( $real_source ) ) {
			$source_prefix = $real_source . DIRECTORY_SEPARATOR;
			$target_check  = $real_target . DIRECTORY_SEPARATOR;
			if ( $real_target === $real_source || 0 === strpos( $target_check, $source_prefix ) ) {
				return new WP_Error(
					'afgp_copy_into_self',
					__( 'Cannot copy a folder into itself or its subfolder.', 'admiror-folder-gallery' )
				);
			}

			$dest_name = self::generate_unique_copy_name( $real_target, $source_name, true );
			$dest_path = $real_target . DIRECTORY_SEPARATOR . $dest_name;

			if ( ! self::copy_directory_recursive( $real_source, $dest_path ) ) {
				return new WP_Error(
					'afgp_copy_dir_failed',
					__( 'Folder copy interrupted. Check the destination for partially copied files before retrying.', 'admiror-folder-gallery' )
				);
			}

			if ( ! self::ensure_variants_recursive( $dest_path ) ) {
				return new WP_Error( 'afgp_partial_folder', __( 'Folder copied. Open affected folders and regenerate missing previews.', 'admiror-folder-gallery' ) );
			}
		} elseif ( is_file( $real_source ) ) {
			if ( AFGP_Image_Sizes::is_generated_variant( $source_name ) ) {
				return new WP_Error(
					'afgp_cannot_copy_variant',
					__( 'Cannot copy a generated image size variant directly.', 'admiror-folder-gallery' )
				);
			}

			$dest_name     = self::generate_unique_copy_name( $real_target, $source_name, false );
			$dest_path     = $real_target . DIRECTORY_SEPARATOR . $dest_name;
			$wp_filesystem = AFGP_Storage::get_filesystem();

			if ( null === $wp_filesystem || ! $wp_filesystem->copy( $real_source, $dest_path, true ) ) {
				return new WP_Error(
					'afgp_copy_file_failed',
					__( 'Could not paste the selected file.', 'admiror-folder-gallery' )
				);
			}

			$sizes = AFGP_Image_Sizes::generate_for_image( $dest_path, true );
			$updated = AFGP_Manifest::copy_image_metadata(
				dirname( $real_source ),
				$source_name,
				$real_target,
				$dest_name
			);
			if ( ! $updated || ( ! $sizes['skipped'] && ( ! $sizes['small'] || ! $sizes['medium'] ) ) ) {
				return new WP_Error(
					'afgp_partial_copy',
					sprintf(
						/* translators: %s: copied image file name. */
						__( '%s copied. Refresh and check its metadata and previews before continuing.', 'admiror-folder-gallery' ),
						$dest_name
					)
				);
			}
		} else {
			return new WP_Error(
				'afgp_source_missing',
				__( 'Source item was not found.', 'admiror-folder-gallery' )
			);
		}

		return array(
			'name' => $dest_name,
			'path' => '' === $target_rel ? $dest_name : $target_rel . '/' . $dest_name,
		);
	}

	/**
	 * Ensure generated size variants exist across a copied directory tree.
	 *
	 * @param string $dir_path Destination directory path.
	 * @return bool
	 */
	private static function ensure_variants_recursive( $dir_path ) {
		if ( is_link( $dir_path ) || ! is_dir( $dir_path ) ) {
			return false;
		}

		$result = AFGP_Image_Sizes::process_directory( $dir_path, true );
		$ok = ! is_wp_error( $result ) && ! $result['failed'];

		$items = @scandir( $dir_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $items ) {
			return false;
		}

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item || '.' === $item[0] ) {
				continue;
			}
			$full_path = $dir_path . DIRECTORY_SEPARATOR . $item;
			if ( is_link( $full_path ) ) {
				$ok = false;
			} elseif ( is_dir( $full_path ) ) {
				$ok = self::ensure_variants_recursive( $full_path ) && $ok;
			}
		}
		return $ok;
	}

	/**
	 * Recursively copy a directory and its contents (including manifest.json files).
	 *
	 * @param string $source_dir Real path to source directory.
	 * @param string $dest_dir   Destination directory path.
	 * @return bool
	 */
	private static function copy_directory_recursive( $source_dir, $dest_dir, $source_root = '', $dest_root = '', $gallery_root = '' ) {
		if ( is_link( $source_dir ) || ! is_dir( $source_dir ) ) {
			return false;
		}

		$real_source_dir = realpath( $source_dir );
		if ( false === $real_source_dir ) {
			return false;
		}
		if ( '' === $source_root ) {
			$source_root = $real_source_dir;
		}
		if ( '' === $gallery_root ) {
			$base_dir = AFGP_Storage::get_galleries_dir();
			if ( is_wp_error( $base_dir ) ) {
				return false;
			}
			$gallery_root = realpath( $base_dir );
		}
		if (
			false === $gallery_root ||
			! AFGP_Storage::is_within_base( $real_source_dir, $source_root, true ) ||
			! AFGP_Storage::is_within_base( $real_source_dir, $gallery_root, false )
		) {
			return false;
		}

		if ( is_link( $dest_dir ) || ! wp_mkdir_p( $dest_dir ) ) {
			return false;
		}
		$real_dest_dir = realpath( $dest_dir );
		if ( false === $real_dest_dir ) {
			return false;
		}
		if ( '' === $dest_root ) {
			$dest_root = $real_dest_dir;
		}
		if (
			! AFGP_Storage::is_within_base( $real_dest_dir, $dest_root, true ) ||
			! AFGP_Storage::is_within_base( $real_dest_dir, $gallery_root, false )
		) {
			return false;
		}

		$items = @scandir( $real_source_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false === $items ) {
			return false;
		}

		$wp_filesystem = AFGP_Storage::get_filesystem();
		if ( null === $wp_filesystem ) {
			return false;
		}

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}

			$src_item  = $real_source_dir . DIRECTORY_SEPARATOR . $item;
			$dest_item = $real_dest_dir . DIRECTORY_SEPARATOR . $item;

			if ( is_link( $src_item ) || is_link( $dest_item ) || file_exists( $dest_item ) ) {
				return false;
			}

			$real_src_item = realpath( $src_item );
			if (
				false === $real_src_item ||
				! AFGP_Storage::is_within_base( $real_src_item, $source_root, false ) ||
				! AFGP_Storage::is_within_base( $real_src_item, $gallery_root, false )
			) {
				return false;
			}
			if ( is_dir( $src_item ) ) {
				if ( ! self::copy_directory_recursive( $real_src_item, $dest_item, $source_root, $dest_root, $gallery_root ) ) {
					return false;
				}
			} elseif ( is_file( $src_item ) && ! $wp_filesystem->copy( $real_src_item, $dest_item, true ) ) {
				return false;
			} elseif ( ! is_file( $src_item ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Build a non-colliding file or folder name in the target directory.
	 *
	 * @param string $target_dir Real path to destination folder.
	 * @param string $name       Original item name.
	 * @param bool   $is_dir     Whether the item is a directory.
	 * @return string
	 */
	private static function generate_unique_copy_name( $target_dir, $name, $is_dir ) {
		$candidate = $name;
		if ( ! file_exists( $target_dir . DIRECTORY_SEPARATOR . $candidate ) ) {
			return $candidate;
		}

		if ( $is_dir ) {
			$base = $name;
			$ext  = '';
		} else {
			$info = pathinfo( $name );
			$base = isset( $info['filename'] ) ? $info['filename'] : $name;
			$ext  = ! empty( $info['extension'] ) ? '.' . $info['extension'] : '';
		}

		$suffix = '-copy';
		$index  = 1;

		while ( true ) {
			$candidate = $base . $suffix . $ext;
			if ( ! file_exists( $target_dir . DIRECTORY_SEPARATOR . $candidate ) ) {
				return $candidate;
			}
			$index++;
			$suffix = '-copy-' . $index;
		}
	}

	/**
	 * Delete multiple files or folders inside the galleries directory.
	 *
	 * @param string[] $relative_paths List of relative paths inside galleries.
	 * @return array|WP_Error
	 */
	public static function delete_items( $relative_paths ) {
		if ( ! is_array( $relative_paths ) || empty( $relative_paths ) ) {
			return new WP_Error(
				'afgp_no_items_to_delete',
				__( 'No items selected for deletion.', 'admiror-folder-gallery' )
			);
		}

		$deleted = 0;
		$errors  = array();

		foreach ( $relative_paths as $path ) {
			$result = self::delete( $path );
			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
			} else {
				$deleted++;
			}
		}

		if ( 0 === $deleted && ! empty( $errors ) ) {
			return new WP_Error( 'afgp_bulk_delete_failed', implode( ' ', $errors ) );
		}

		return array(
			'deleted' => $deleted,
			'errors'  => $errors,
		);
	}

	/**
	 * Convert a PHP file upload error code into a user-friendly message.
	 *
	 * @param int    $error_code PHP UPLOAD_ERR_* constant.
	 * @param string $file_name  Original file name.
	 * @return string
	 */
	private static function format_upload_error( $error_code, $file_name ) {
		if ( UPLOAD_ERR_INI_SIZE === $error_code || UPLOAD_ERR_FORM_SIZE === $error_code ) {
			return sprintf(
				/* translators: 1: file name, 2: maximum upload size */
				__( 'The file "%1$s" exceeds the maximum allowed upload size of %2$s.', 'admiror-folder-gallery' ),
				$file_name,
				size_format( wp_max_upload_size() )
			);
		}

		return sprintf(
			/* translators: %s: file name */
			__( 'Could not upload file: %s', 'admiror-folder-gallery' ),
			$file_name
		);
	}

	/**
	 * Rename a file or folder inside the galleries directory.
	 *
	 * @param string $relative_path Relative path of the item inside galleries.
	 * @param string $new_name      Requested new name.
	 * @return array|WP_Error
	 */
	public static function rename_item( $relative_path, $new_name ) {
		$base_dir = AFGP_Storage::get_galleries_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', $relative_path ), '/' );
		if ( '' === $relative_path ) {
			return new WP_Error(
				'afgp_cannot_rename_root',
				__( 'Cannot rename the root gallery folder.', 'admiror-folder-gallery' )
			);
		}

		$target_path = trailingslashit( $base_dir ) . $relative_path;
		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_path );

		if ( is_link( $target_path ) || ! AFGP_Storage::is_within_base( $real_target, $real_base, false ) ) {
			return new WP_Error(
				'afgp_invalid_rename_path',
				__( 'Invalid item path for renaming.', 'admiror-folder-gallery' )
			);
		}

		$parent_dir = dirname( $real_target );
		$raw_name   = trim( (string) $new_name );
		$is_file    = is_file( $real_target );

		if ( $is_file ) {
			$current_ext = strtolower( pathinfo( $real_target, PATHINFO_EXTENSION ) );
			$new_ext     = strtolower( pathinfo( $raw_name, PATHINFO_EXTENSION ) );

			if ( '' !== $current_ext && '' === $new_ext ) {
				$raw_name .= '.' . $current_ext;
			}
		}

		$clean_name = sanitize_file_name( $raw_name );
		if ( '' === $clean_name || '.' === $clean_name || '..' === $clean_name ) {
			return new WP_Error(
				'afgp_invalid_new_name',
				__( 'Please enter a valid name.', 'admiror-folder-gallery' )
			);
		}

		if ( $is_file && ( AFGP_Image_Sizes::is_generated_variant( $clean_name ) || ! AFGP_Manifest::is_supported_image_file( $clean_name ) ) ) {
			return new WP_Error( 'afgp_reserved_name', __( 'Use an image filename without the reserved -afgp-small or -afgp-medium suffix.', 'admiror-folder-gallery' ) );
		}

		$current_name = basename( $real_target );
		if ( $clean_name === $current_name ) {
			return array(
				'name' => $current_name,
				'path' => $relative_path,
			);
		}

		$new_full_path = $parent_dir . DIRECTORY_SEPARATOR . $clean_name;
		if ( file_exists( $new_full_path ) ) {
			return new WP_Error(
				'afgp_rename_conflict',
				__( 'An item with that name already exists in this folder.', 'admiror-folder-gallery' )
			);
		}

		$wp_filesystem = AFGP_Storage::get_filesystem();
		if ( null === $wp_filesystem || ! $wp_filesystem->move( $real_target, $new_full_path, false ) ) {
			return new WP_Error(
				'afgp_rename_failed',
				__( 'Could not rename the selected item.', 'admiror-folder-gallery' )
			);
		}

		if ( $is_file ) {
			if ( ! AFGP_Manifest::handle_image_rename( $parent_dir, $current_name, $clean_name ) ) {
				$restored = $wp_filesystem->move( $new_full_path, $real_target, false );
				return new WP_Error( 'afgp_rename_metadata', $restored
					? __( 'Could not save metadata. Original name restored. Refresh before retrying.', 'admiror-folder-gallery' )
					: __( 'File renamed but metadata is unchanged. Restore the original filename before refreshing.', 'admiror-folder-gallery' ) );
			}
			if ( ! AFGP_Image_Sizes::rename_for_image( $parent_dir, $current_name, $clean_name ) ) {
				return new WP_Error( 'afgp_partial_rename', __( 'File renamed. Refresh and regenerate previews.', 'admiror-folder-gallery' ) );
			}
		}

		$parent_rel = dirname( $relative_path );
		$new_rel    = ( '.' === $parent_rel || '' === $parent_rel )
			? $clean_name
			: trim( str_replace( '\\', '/', $parent_rel ), '/' ) . '/' . $clean_name;

		return array(
			'name' => $clean_name,
			'path' => $new_rel,
		);
	}

	/**
	 * Save title and description for a folder or image inside manifest.json.
	 *
	 * @param string $relative_path Relative path inside galleries.
	 * @param string $kind          'folder' or 'image'.
	 * @param string $title         New display title.
	 * @param string $description   New HTML description.
	 * @return array|WP_Error
	 */
	public static function save_details( $relative_path, $kind, $title, $description ) {
		$base_dir = AFGP_Storage::get_galleries_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', (string) $relative_path ), '/' );
		if ( '' === $relative_path ) {
			return new WP_Error(
				'afgp_invalid_details_path',
				__( 'Invalid item path.', 'admiror-folder-gallery' )
			);
		}

		$target_path = trailingslashit( $base_dir ) . $relative_path;
		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_path );

		if ( is_link( $target_path ) || ! AFGP_Storage::is_within_base( $real_target, $real_base, false ) ) {
			return new WP_Error(
				'afgp_invalid_details_path',
				__( 'Item not found or outside gallery directory.', 'admiror-folder-gallery' )
			);
		}

		if ( 'folder' === $kind ) {
			if ( ! is_dir( $real_target ) ) {
				return new WP_Error(
					'afgp_not_a_folder',
					__( 'Selected item is not a folder.', 'admiror-folder-gallery' )
				);
			}

			return AFGP_Manifest::update_item_details(
				$real_target,
				'folder',
				'',
				$title,
				$description
			);
		}

		if ( ! is_file( $real_target ) ) {
			return new WP_Error(
				'afgp_not_an_image',
				__( 'Selected item is not a file.', 'admiror-folder-gallery' )
			);
		}

		return AFGP_Manifest::update_item_details(
			dirname( $real_target ),
			'image',
			basename( $real_target ),
			$title,
			$description
		);
	}
}