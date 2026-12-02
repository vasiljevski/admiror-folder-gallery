<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FG_Scanner {

	/**
	 * Allowed image extensions.
	 *
	 * @var string[]
	 */
	private static $allowed_extensions = array( 'jpg', 'jpeg', 'png', 'webp', 'gif' );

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
	 * Scan a directory and return sorted folders and images synced with manifest.json.
	 *
	 * @param string $relative_path Relative path inside folder-gallery (empty for root).
	 * @return array|WP_Error
	 */
	public static function scan( $relative_path = '' ) {
		$base_dir = FG_Storage::get_base_dir();
		$base_url = FG_Storage::get_base_url();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}
		if ( is_wp_error( $base_url ) ) {
			return $base_url;
		}

		$relative_path = trim( str_replace( '\\', '/', $relative_path ), '/' );
		$target_dir    = '' === $relative_path ? $base_dir : trailingslashit( $base_dir ) . $relative_path;
		$target_url    = '' === $relative_path ? $base_url : trailingslashit( $base_url ) . $relative_path;

		// Ensure the resolved path stays inside the base gallery directory.
		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if ( false === $real_base || false === $real_target || 0 !== strpos( $real_target, $real_base ) ) {
			return new WP_Error(
				'folder_gallery_invalid_path',
				__( 'Invalid folder path.', 'admiror-folder-gallery' )
			);
		}

		// Ensure an empty index.html exists in the scanned folder to block directory listing.
		$index_file    = $real_target . DIRECTORY_SEPARATOR . 'index.html';
		$wp_filesystem = self::get_filesystem();
		if ( ! file_exists( $index_file ) && null !== $wp_filesystem && $wp_filesystem->is_writable( $real_target ) ) {
			$chmod = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
			$wp_filesystem->put_contents( $index_file, '', $chmod );
		}

		$items = @scandir( $real_target );
		if ( false === $items ) {
			return new WP_Error(
				'folder_gallery_read_failed',
				__( 'Could not read folder contents.', 'admiror-folder-gallery' )
			);
		}

		$raw_folders      = array();
		$raw_images       = array();
		$disk_image_names = array();

		foreach ( $items as $item ) {
			// Skip current/parent directory entries, hidden files/folders, manifest.json, and generated size variants.
			if (
				'.' === $item[0] ||
				FG_Manifest::FILENAME === $item ||
				FG_Image_Sizes::is_generated_variant( $item )
			) {
				continue;
			}

			$full_path = $real_target . DIRECTORY_SEPARATOR . $item;

			if ( is_dir( $full_path ) ) {
				$raw_folders[] = array(
					'name'      => $item,
					'full_path' => $full_path,
				);
			} elseif ( is_file( $full_path ) ) {
				$ext = strtolower( pathinfo( $item, PATHINFO_EXTENSION ) );
				if ( ! in_array( $ext, self::$allowed_extensions, true ) ) {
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

		// Read and sync manifest.json for the current folder against actual images on disk.
		$manifest = FG_Manifest::read_and_sync( $real_target, $disk_image_names, true );

		// Ensure small and medium size variants exist and match current Settings dimensions.
		FG_Image_Sizes::process_directory( $real_target, false, $manifest );

		$folders = array();
		foreach ( $raw_folders as $f ) {
			$item         = $f['name'];
			$full_path    = $f['full_path'];
			$mtime        = @filemtime( $full_path );
			$sub_manifest = FG_Manifest::read_raw_manifest( $full_path );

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
			$mtime     = @filemtime( $full_path );
			$filesize  = @filesize( $full_path );
			$dim_info  = FG_Image_Sizes::inspect_image_dimensions( $full_path );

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
				'variants'    => FG_Image_Sizes::get_variants_info( $real_target, $target_url, $item ),
			);
		}

		// Natural case-insensitive sort by name.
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
			? FG_Manifest::sanitize_sorting( $manifest['sorting'], FG_Manifest::DEFAULT_SORTING )
			: FG_Manifest::DEFAULT_SORTING;
		$custom_order = isset( $manifest['custom_order'] ) && is_array( $manifest['custom_order'] )
			? $manifest['custom_order']
			: array();

		self::sort_items( $folders, $images, $sorting, $custom_order );

		return array(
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
		$mode = class_exists( 'FG_Manifest' )
			? FG_Manifest::sanitize_sorting( $sorting, FG_Manifest::DEFAULT_SORTING )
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
	 * @param string $relative_path Relative path inside folder-gallery (empty for root).
	 * @return array|WP_Error
	 */
	public static function regenerate_folder_sizes( $relative_path ) {
		$base_dir = FG_Storage::get_base_dir();
		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', (string) $relative_path ), '/' );
		$target_dir    = '' === $relative_path ? $base_dir : trailingslashit( $base_dir ) . $relative_path;

		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if ( false === $real_base || false === $real_target || 0 !== strpos( $real_target, $real_base ) || ! is_dir( $real_target ) ) {
			return new WP_Error(
				'folder_gallery_invalid_folder_path',
				__( 'Invalid folder path.', 'admiror-folder-gallery' )
			);
		}

		FG_Image_Sizes::process_directory( $real_target, true );

		return array(
			'regenerated' => true,
		);
	}

	/**
	 * Count allowed original image files directly inside the given directory.
	 *
	 * @param string $dir_path Absolute directory path.
	 * @return int
	 */
	private static function count_images_in_dir( $dir_path ) {
		$items = @scandir( $dir_path );
		if ( false === $items ) {
			return 0;
		}

		$count = 0;
		foreach ( $items as $item ) {
			if (
				'.' === $item[0] ||
				FG_Manifest::FILENAME === $item ||
				FG_Image_Sizes::is_generated_variant( $item )
			) {
				continue;
			}

			$full_path = $dir_path . DIRECTORY_SEPARATOR . $item;
			if ( is_file( $full_path ) ) {
				$ext = strtolower( pathinfo( $item, PATHINFO_EXTENSION ) );
				if ( in_array( $ext, self::$allowed_extensions, true ) ) {
					$count++;
				}
			}
		}

		return $count;
	}

	/**
	 * Delete a file or folder (recursively) inside the base gallery directory.
	 *
	 * @param string $relative_path Relative path inside folder-gallery.
	 * @return true|WP_Error
	 */
	public static function delete( $relative_path ) {
		$base_dir = FG_Storage::get_base_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', $relative_path ), '/' );
		if ( '' === $relative_path ) {
			return new WP_Error(
				'folder_gallery_cannot_delete_root',
				__( 'Cannot delete the root gallery folder.', 'admiror-folder-gallery' )
			);
		}

		$target_path = trailingslashit( $base_dir ) . $relative_path;

		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_path );

		// Ensure the target exists and is strictly inside (not equal to) the base directory.
		if (
			false === $real_base ||
			false === $real_target ||
			$real_target === $real_base ||
			0 !== strpos( $real_target, $real_base . DIRECTORY_SEPARATOR )
		) {
			return new WP_Error(
				'folder_gallery_invalid_delete_path',
				__( 'Invalid item path for deletion.', 'admiror-folder-gallery' )
			);
		}

		if ( is_dir( $real_target ) ) {
			if ( ! self::delete_directory_recursive( $real_target ) ) {
				return new WP_Error(
					'folder_gallery_delete_dir_failed',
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
					'folder_gallery_delete_file_failed',
					__( 'Could not delete the selected file.', 'admiror-folder-gallery' )
				);
			}

			FG_Image_Sizes::delete_for_image( $parent_dir, $file_name );
			FG_Manifest::handle_image_delete( $parent_dir, $file_name );
			return true;
		}

		return new WP_Error(
			'folder_gallery_item_not_found',
			__( 'Selected item was not found.', 'admiror-folder-gallery' )
		);
	}

	/**
	 * Recursively remove a directory and all of its contents.
	 *
	 * @param string $dir_path Real absolute path to directory.
	 * @return bool
	 */
	private static function delete_directory_recursive( $dir_path ) {
		$items = @scandir( $dir_path );
		if ( false === $items ) {
			return false;
		}

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}

			$full_path = $dir_path . DIRECTORY_SEPARATOR . $item;

			if ( is_dir( $full_path ) ) {
				if ( ! self::delete_directory_recursive( $full_path ) ) {
					return false;
				}
			} else {
				wp_delete_file( $full_path );
				if ( file_exists( $full_path ) ) {
					return false;
				}
			}
		}

		$wp_filesystem = self::get_filesystem();
		if ( null !== $wp_filesystem ) {
			return (bool) $wp_filesystem->rmdir( $dir_path, false );
		}

		return false;
	}

	/**
	 * Move or copy a file using WP_Filesystem when available, with safe PHP fallback.
	 *
	 * @param string $source      Source file path.
	 * @param string $destination Destination file path.
	 * @param bool   $delete_src  Whether to remove source after copy fallback.
	 * @return bool
	 */
	private static function transfer_file_safe( $source, $destination, $delete_src = false ) {
		if ( ! file_exists( $source ) ) {
			return false;
		}

		$wp_filesystem = self::get_filesystem();
		if ( null !== $wp_filesystem && $wp_filesystem->move( $source, $destination, true ) ) {
			return file_exists( $destination );
		}

		if ( @rename( $source, $destination ) ) {
			return file_exists( $destination );
		}

		if ( @copy( $source, $destination ) ) {
			if ( $delete_src ) {
				wp_delete_file( $source );
			}
			return file_exists( $destination );
		}

		return false;
	}

	/**
	 * Upload one or more image files into the target relative directory without adding Media attachments.
	 *
	 * @param string $relative_path Relative path inside folder-gallery (empty for root).
	 * @param array  $files         Normalized array of uploaded file entries from $_FILES.
	 * @return array|WP_Error       Summary with uploaded count and any per-file errors.
	 */
	public static function upload_images( $relative_path, $files ) {
		$base_dir = FG_Storage::get_base_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', $relative_path ), '/' );
		$target_dir    = '' === $relative_path ? $base_dir : trailingslashit( $base_dir ) . $relative_path;

		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if ( false === $real_base || false === $real_target || 0 !== strpos( $real_target, $real_base ) || ! is_dir( $real_target ) ) {
			return new WP_Error(
				'folder_gallery_invalid_upload_path',
				__( 'Invalid target folder for upload.', 'admiror-folder-gallery' )
			);
		}

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
			'gif'          => 'image/gif',
		);

		$uploaded       = 0;
		$errors         = array();
		$uploaded_names = array();

		foreach ( $files as $file ) {
			$original_name = isset( $file['name'] ) ? $file['name'] : '';
			$upload_error  = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
			$tmp_name      = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';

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

			$clean_name = sanitize_file_name( $original_name );
			if ( '' === $clean_name ) {
				$clean_name = 'image';
			}

			$unique_name = wp_unique_filename( $real_target, $clean_name );
			$destination = $real_target . DIRECTORY_SEPARATOR . $unique_name;

			$single_file = array(
				'name'     => $unique_name,
				'type'     => isset( $file['type'] ) ? $file['type'] : '',
				'tmp_name' => $tmp_name,
				'error'    => $upload_error,
				'size'     => isset( $file['size'] ) ? (int) $file['size'] : 0,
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
					'mimes'     => $allowed_mimes,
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

			if ( ! file_exists( $saved_file ) ) {
				$errors[] = sprintf(
					/* translators: %s: file name */
					__( 'Could not save file: %s', 'admiror-folder-gallery' ),
					$original_name
				);
				continue;
			}

			$destination = $saved_file;
			$unique_name = basename( $destination );

			FG_Image_Sizes::generate_for_image( $destination, true );
			$uploaded++;
			$uploaded_names[] = $unique_name;
		}

		if ( $uploaded > 0 ) {
			$manifest = FG_Manifest::read_raw_manifest( $real_target );
			foreach ( $uploaded_names as $u_name ) {
				if ( ! isset( $manifest['images'][ $u_name ] ) ) {
					$manifest['images'][ $u_name ] = array(
						'title'       => '',
						'description' => '',
					);
				}
			}
			FG_Manifest::write( $real_target, $manifest );
		}

		if ( 0 === $uploaded && ! empty( $errors ) ) {
			return new WP_Error( 'folder_gallery_upload_failed', implode( ' ', $errors ) );
		}

		return array(
			'uploaded' => $uploaded,
			'errors'   => $errors,
		);
	}

	/**
	 * Extract and import allowed folders and images from a ZIP archive using WordPress ZIP/filesystem APIs.
	 *
	 * @param string $relative_path Relative path inside folder-gallery (empty for root).
	 * @param array  $file          Uploaded file entry from $_FILES.
	 * @return array|WP_Error
	 */
	public static function upload_zip( $relative_path, $file ) {
		$base_dir = FG_Storage::get_base_dir();
		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', $relative_path ), '/' );
		$target_dir    = '' === $relative_path ? $base_dir : trailingslashit( $base_dir ) . $relative_path;

		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if ( false === $real_base || false === $real_target || 0 !== strpos( $real_target, $real_base ) || ! is_dir( $real_target ) ) {
			return new WP_Error(
				'folder_gallery_invalid_zip_target',
				__( 'Invalid target folder for ZIP upload.', 'admiror-folder-gallery' )
			);
		}

		$original_name = isset( $file['name'] ) ? $file['name'] : 'archive.zip';
		$upload_error  = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
		$tmp_name      = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';

		if ( UPLOAD_ERR_OK !== $upload_error ) {
			return new WP_Error(
				'folder_gallery_zip_upload_error',
				self::format_upload_error( $upload_error, $original_name )
			);
		}

		if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			return new WP_Error(
				'folder_gallery_zip_missing_tmp',
				sprintf(
					/* translators: %s: archive file name */
					__( 'Temporary uploaded file is missing for ZIP archive: %s', 'admiror-folder-gallery' ),
					$original_name
				)
			);
		}

		$ext = strtolower( pathinfo( $original_name, PATHINFO_EXTENSION ) );
		if ( 'zip' !== $ext ) {
			return new WP_Error(
				'folder_gallery_not_a_zip',
				__( 'Please select a valid .zip file.', 'admiror-folder-gallery' )
			);
		}

		if ( ! function_exists( 'unzip_file' ) || ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$wp_filesystem = self::get_filesystem();
		if ( null === $wp_filesystem ) {
			return new WP_Error(
				'folder_gallery_fs_unavailable',
				__( 'WordPress filesystem API is not available for ZIP extraction.', 'admiror-folder-gallery' )
			);
		}

		// Stage the uploaded archive via WordPress temp file helper before unzip_file().
		$staged_zip = wp_tempnam( $original_name );
		if ( ! $staged_zip || ! self::transfer_file_safe( $tmp_name, $staged_zip, false ) ) {
			if ( $staged_zip && file_exists( $staged_zip ) ) {
				wp_delete_file( $staged_zip );
			}
			return new WP_Error(
				'folder_gallery_zip_stage_failed',
				__( 'Could not prepare temporary ZIP archive.', 'admiror-folder-gallery' )
			);
		}

		$temp_root = trailingslashit( get_temp_dir() ) . 'fg-zip-' . wp_generate_password( 12, false );
		if ( ! wp_mkdir_p( $temp_root ) ) {
			wp_delete_file( $staged_zip );
			return new WP_Error(
				'folder_gallery_temp_dir_failed',
				__( 'Could not prepare temporary directory for ZIP extraction.', 'admiror-folder-gallery' )
			);
		}

		$unzipped = unzip_file( $staged_zip, $temp_root );
		wp_delete_file( $staged_zip );

		if ( is_wp_error( $unzipped ) ) {
			self::delete_directory_recursive( $temp_root );
			return new WP_Error(
				'folder_gallery_zip_extract_failed',
				$unzipped->get_error_message()
			);
		}

		$stats = array(
			'images_imported' => 0,
			'folders_created' => 0,
			'skipped_files'   => 0,
		);

		self::import_extracted_directory( $temp_root, $real_target, $stats );
		self::delete_directory_recursive( $temp_root );

		return $stats;
	}

	/**
	 * Create a new subfolder inside the target relative directory.
	 *
	 * @param string $relative_path Relative path inside folder-gallery (empty for root).
	 * @param string $folder_name   Requested folder name.
	 * @return array|WP_Error
	 */
	public static function create_folder( $relative_path, $folder_name ) {
		$base_dir = FG_Storage::get_base_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', $relative_path ), '/' );
		$target_dir    = '' === $relative_path ? $base_dir : trailingslashit( $base_dir ) . $relative_path;

		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if ( false === $real_base || false === $real_target || 0 !== strpos( $real_target, $real_base ) || ! is_dir( $real_target ) ) {
			return new WP_Error(
				'folder_gallery_invalid_parent_path',
				__( 'Invalid parent folder path.', 'admiror-folder-gallery' )
			);
		}

		// Sanitize folder name so no path traversal or unsafe characters get through.
		$clean_name = sanitize_file_name( trim( (string) $folder_name ) );
		if ( '' === $clean_name || '.' === $clean_name || '..' === $clean_name ) {
			return new WP_Error(
				'folder_gallery_invalid_folder_name',
				__( 'Please enter a valid folder name.', 'admiror-folder-gallery' )
			);
		}

		$new_folder_path = $real_target . DIRECTORY_SEPARATOR . $clean_name;

		if ( file_exists( $new_folder_path ) ) {
			return new WP_Error(
				'folder_gallery_folder_exists',
				__( 'A folder or file with that name already exists.', 'admiror-folder-gallery' )
			);
		}

		if ( ! wp_mkdir_p( $new_folder_path ) ) {
			return new WP_Error(
				'folder_gallery_create_folder_failed',
				__( 'Could not create the new folder.', 'admiror-folder-gallery' )
			);
		}

		// Add an empty index.html to prevent directory listing and initialize manifest.json.
		$index_file    = $new_folder_path . DIRECTORY_SEPARATOR . 'index.html';
		$wp_filesystem = self::get_filesystem();
		if ( ! file_exists( $index_file ) && null !== $wp_filesystem ) {
			$chmod = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
			$wp_filesystem->put_contents( $index_file, '', $chmod );
		}

		FG_Manifest::write(
			$new_folder_path,
			FG_Manifest::default_manifest()
		);

		return array(
			'name' => $clean_name,
			'path' => '' === $relative_path ? $clean_name : $relative_path . '/' . $clean_name,
		);
	}

	/**
	 * Copy a file or folder (recursively) into the target folder inside folder-gallery.
	 *
	 * @param string $source_relative_path        Relative path of item to copy.
	 * @param string $target_folder_relative_path Relative path of destination folder (empty for root).
	 * @return array|WP_Error
	 */
	public static function paste_item( $source_relative_path, $target_folder_relative_path ) {
		$base_dir = FG_Storage::get_base_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$source_rel = trim( str_replace( '\\', '/', $source_relative_path ), '/' );
		$target_rel = trim( str_replace( '\\', '/', $target_folder_relative_path ), '/' );

		if ( '' === $source_rel ) {
			return new WP_Error(
				'folder_gallery_invalid_source',
				__( 'Cannot copy the root gallery folder.', 'admiror-folder-gallery' )
			);
		}

		$real_base   = realpath( $base_dir );
		$real_source = realpath( trailingslashit( $base_dir ) . $source_rel );
		$target_dir  = '' === $target_rel ? $base_dir : trailingslashit( $base_dir ) . $target_rel;
		$real_target = realpath( $target_dir );

		if (
			false === $real_base ||
			false === $real_source ||
			false === $real_target ||
			$real_source === $real_base ||
			0 !== strpos( $real_source, $real_base . DIRECTORY_SEPARATOR ) ||
			( $real_target !== $real_base && 0 !== strpos( $real_target, $real_base . DIRECTORY_SEPARATOR ) ) ||
			! is_dir( $real_target )
		) {
			return new WP_Error(
				'folder_gallery_invalid_paste_path',
				__( 'Invalid source or destination path.', 'admiror-folder-gallery' )
			);
		}

		$source_name = basename( $real_source );

		if ( is_dir( $real_source ) ) {
			// Prevent copying a folder into itself or into one of its own descendants.
			$source_prefix = $real_source . DIRECTORY_SEPARATOR;
			$target_check  = $real_target . DIRECTORY_SEPARATOR;
			if ( $real_target === $real_source || 0 === strpos( $target_check, $source_prefix ) ) {
				return new WP_Error(
					'folder_gallery_copy_into_self',
					__( 'Cannot copy a folder into itself or its subfolder.', 'admiror-folder-gallery' )
				);
			}

			$dest_name = self::generate_unique_copy_name( $real_target, $source_name, true );
			$dest_path = $real_target . DIRECTORY_SEPARATOR . $dest_name;

			if ( ! self::copy_directory_recursive( $real_source, $dest_path ) ) {
				return new WP_Error(
					'folder_gallery_copy_dir_failed',
					__( 'Could not paste the selected folder.', 'admiror-folder-gallery' )
				);
			}

			self::ensure_variants_recursive( $dest_path );
		} elseif ( is_file( $real_source ) ) {
			if ( FG_Image_Sizes::is_generated_variant( $source_name ) ) {
				return new WP_Error(
					'folder_gallery_cannot_copy_variant',
					__( 'Cannot copy a generated image size variant directly.', 'admiror-folder-gallery' )
				);
			}

			$dest_name     = self::generate_unique_copy_name( $real_target, $source_name, false );
			$dest_path     = $real_target . DIRECTORY_SEPARATOR . $dest_name;
			$wp_filesystem = self::get_filesystem();

			if ( null === $wp_filesystem || ! $wp_filesystem->copy( $real_source, $dest_path, true ) ) {
				return new WP_Error(
					'folder_gallery_copy_file_failed',
					__( 'Could not paste the selected file.', 'admiror-folder-gallery' )
				);
			}

			FG_Image_Sizes::generate_for_image( $dest_path, true );
			FG_Manifest::copy_image_metadata(
				dirname( $real_source ),
				$source_name,
				$real_target,
				$dest_name
			);
		} else {
			return new WP_Error(
				'folder_gallery_source_missing',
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
	 * @return void
	 */
	private static function ensure_variants_recursive( $dir_path ) {
		if ( ! is_dir( $dir_path ) ) {
			return;
		}

		FG_Image_Sizes::process_directory( $dir_path, true );

		$items = @scandir( $dir_path );
		if ( false === $items ) {
			return;
		}

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item || '.' === $item[0] ) {
				continue;
			}
			$full_path = $dir_path . DIRECTORY_SEPARATOR . $item;
			if ( is_dir( $full_path ) ) {
				self::ensure_variants_recursive( $full_path );
			}
		}
	}

	/**
	 * Recursively copy a directory and its contents (including manifest.json files).
	 *
	 * @param string $source_dir Real path to source directory.
	 * @param string $dest_dir   Destination directory path.
	 * @return bool
	 */
	private static function copy_directory_recursive( $source_dir, $dest_dir ) {
		if ( ! wp_mkdir_p( $dest_dir ) ) {
			return false;
		}

		$items = @scandir( $source_dir );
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

			$src_item  = $source_dir . DIRECTORY_SEPARATOR . $item;
			$dest_item = $dest_dir . DIRECTORY_SEPARATOR . $item;

			if ( is_dir( $src_item ) ) {
				if ( ! self::copy_directory_recursive( $src_item, $dest_item ) ) {
					return false;
				}
			} elseif ( ! $wp_filesystem->copy( $src_item, $dest_item, true ) ) {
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
	 * Delete multiple files or folders inside the base gallery directory.
	 *
	 * @param string[] $relative_paths List of relative paths inside folder-gallery.
	 * @return array|WP_Error
	 */
	public static function delete_items( $relative_paths ) {
		if ( ! is_array( $relative_paths ) || empty( $relative_paths ) ) {
			return new WP_Error(
				'folder_gallery_no_items_to_delete',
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
			return new WP_Error( 'folder_gallery_bulk_delete_failed', implode( ' ', $errors ) );
		}

		return array(
			'deleted' => $deleted,
			'errors'  => $errors,
		);
	}

	/**
	 * Recursively copy allowed image files and subfolders from an extracted temp folder.
	 *
	 * @param string $source_dir Temporary extracted directory path.
	 * @param string $dest_dir   Real target directory inside folder-gallery.
	 * @param array  $stats      Counters updated by reference.
	 * @return void
	 */
	private static function import_extracted_directory( $source_dir, $dest_dir, &$stats ) {
		$items = @scandir( $source_dir );
		if ( false === $items ) {
			return;
		}

		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
			'gif'          => 'image/gif',
		);

		$wp_filesystem = self::get_filesystem();
		$imported_here = array();

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item || '.' === $item[0] || '__MACOSX' === $item ) {
				continue;
			}

			$src_path = $source_dir . DIRECTORY_SEPARATOR . $item;

			if ( is_dir( $src_path ) ) {
				$clean_folder = sanitize_file_name( $item );
				if ( '' === $clean_folder || '.' === $clean_folder || '..' === $clean_folder ) {
					continue;
				}

				$new_dest_dir = $dest_dir . DIRECTORY_SEPARATOR . $clean_folder;
				if ( ! file_exists( $new_dest_dir ) ) {
					if ( wp_mkdir_p( $new_dest_dir ) ) {
						$stats['folders_created']++;
						$index_file = $new_dest_dir . DIRECTORY_SEPARATOR . 'index.html';
						if ( ! file_exists( $index_file ) && null !== $wp_filesystem ) {
							$chmod = defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644;
							$wp_filesystem->put_contents( $index_file, '', $chmod );
						}
						FG_Manifest::write(
							$new_dest_dir,
							FG_Manifest::default_manifest()
						);
					} else {
						continue;
					}
				}

				$real_new_dest = realpath( $new_dest_dir );
				if ( false !== $real_new_dest ) {
					self::import_extracted_directory( $src_path, $real_new_dest, $stats );
				}
			} elseif ( is_file( $src_path ) ) {
				if ( FG_Image_Sizes::is_generated_variant( $item ) ) {
					$stats['skipped_files']++;
					continue;
				}

				$clean_name = sanitize_file_name( $item );
				if ( '' === $clean_name ) {
					$stats['skipped_files']++;
					continue;
				}

				$checked = wp_check_filetype_and_ext( $src_path, $clean_name, $allowed_mimes );
				if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
					$stats['skipped_files']++;
					continue;
				}

				$unique_name = wp_unique_filename( $dest_dir, $clean_name );
				$dest_file   = $dest_dir . DIRECTORY_SEPARATOR . $unique_name;

				if ( null !== $wp_filesystem && $wp_filesystem->copy( $src_path, $dest_file, true ) ) {
					FG_Image_Sizes::generate_for_image( $dest_file, true );
					$stats['images_imported']++;
					$imported_here[] = $unique_name;
				} else {
					$stats['skipped_files']++;
				}
			}
		}

		if ( ! empty( $imported_here ) ) {
			$manifest = FG_Manifest::read_raw_manifest( $dest_dir );
			foreach ( $imported_here as $u_name ) {
				if ( ! isset( $manifest['images'][ $u_name ] ) ) {
					$manifest['images'][ $u_name ] = array(
						'title'       => '',
						'description' => '',
					);
				}
			}
			FG_Manifest::write( $dest_dir, $manifest );
		}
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
	 * Rename a file or folder inside the base gallery directory.
	 *
	 * @param string $relative_path Relative path of the item inside folder-gallery.
	 * @param string $new_name      Requested new name.
	 * @return array|WP_Error
	 */
	public static function rename_item( $relative_path, $new_name ) {
		$base_dir = FG_Storage::get_base_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', $relative_path ), '/' );
		if ( '' === $relative_path ) {
			return new WP_Error(
				'folder_gallery_cannot_rename_root',
				__( 'Cannot rename the root gallery folder.', 'admiror-folder-gallery' )
			);
		}

		$target_path = trailingslashit( $base_dir ) . $relative_path;
		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_path );

		if (
			false === $real_base ||
			false === $real_target ||
			$real_target === $real_base ||
			0 !== strpos( $real_target, $real_base . DIRECTORY_SEPARATOR )
		) {
			return new WP_Error(
				'folder_gallery_invalid_rename_path',
				__( 'Invalid item path for renaming.', 'admiror-folder-gallery' )
			);
		}

		$parent_dir = dirname( $real_target );
		$raw_name   = trim( (string) $new_name );
		$is_file    = is_file( $real_target );

		// Preserve file extension for images if the user types only the base name.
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
				'folder_gallery_invalid_new_name',
				__( 'Please enter a valid name.', 'admiror-folder-gallery' )
			);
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
				'folder_gallery_rename_conflict',
				__( 'An item with that name already exists in this folder.', 'admiror-folder-gallery' )
			);
		}

		$wp_filesystem = self::get_filesystem();
		if ( null === $wp_filesystem || ! $wp_filesystem->move( $real_target, $new_full_path, false ) ) {
			return new WP_Error(
				'folder_gallery_rename_failed',
				__( 'Could not rename the selected item.', 'admiror-folder-gallery' )
			);
		}

		if ( $is_file ) {
			FG_Image_Sizes::rename_for_image( $parent_dir, $current_name, $clean_name );
			FG_Manifest::handle_image_rename( $parent_dir, $current_name, $clean_name );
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
	 * @param string $relative_path Relative path inside folder-gallery.
	 * @param string $kind          'folder' or 'image'.
	 * @param string $title         New display title.
	 * @param string $description   New HTML description.
	 * @return array|WP_Error
	 */
	public static function save_details( $relative_path, $kind, $title, $description ) {
		$base_dir = FG_Storage::get_base_dir();

		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$relative_path = trim( str_replace( '\\', '/', (string) $relative_path ), '/' );
		if ( '' === $relative_path ) {
			return new WP_Error(
				'folder_gallery_invalid_details_path',
				__( 'Invalid item path.', 'admiror-folder-gallery' )
			);
		}

		$target_path = trailingslashit( $base_dir ) . $relative_path;
		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_path );

		if (
			false === $real_base ||
			false === $real_target ||
			$real_target === $real_base ||
			0 !== strpos( $real_target, $real_base . DIRECTORY_SEPARATOR )
		) {
			return new WP_Error(
				'folder_gallery_invalid_details_path',
				__( 'Item not found or outside gallery directory.', 'admiror-folder-gallery' )
			);
		}

		if ( 'folder' === $kind ) {
			if ( ! is_dir( $real_target ) ) {
				return new WP_Error(
					'folder_gallery_not_a_folder',
					__( 'Selected item is not a folder.', 'admiror-folder-gallery' )
				);
			}

			return FG_Manifest::update_item_details(
				$real_target,
				'folder',
				'',
				$title,
				$description
			);
		}

		if ( ! is_file( $real_target ) ) {
			return new WP_Error(
				'folder_gallery_not_an_image',
				__( 'Selected item is not a file.', 'admiror-folder-gallery' )
			);
		}

		return FG_Manifest::update_item_details(
			dirname( $real_target ),
			'image',
			basename( $real_target ),
			$title,
			$description
		);
	}
}