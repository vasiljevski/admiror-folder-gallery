<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Zip_Importer {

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
	 * Recursively delete a directory.
	 *
	 * @param string $dir_path Directory path.
	 * @return bool
	 */
	public static function delete_directory_recursive( $dir_path ) {
		if ( ! is_dir( $dir_path ) ) {
			return false;
		}

		$items = @scandir( $dir_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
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
	 * Resolve and validate target directory inside AFGP_Storage::get_galleries_dir().
	 *
	 * @param string $relative_path Relative path inside galleries.
	 * @return string|WP_Error Real target directory path.
	 */
	public static function resolve_target_dir( $relative_path ) {
		$base_dir = AFGP_Storage::get_galleries_dir();
		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$clean_rel   = trim( str_replace( '\\', '/', (string) $relative_path ), '/' );
		$target_dir  = '' === $clean_rel ? $base_dir : trailingslashit( $base_dir ) . $clean_rel;
		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if (
			false === $real_base ||
			false === $real_target ||
			( $real_target !== $real_base && 0 !== strpos( $real_target, $real_base . DIRECTORY_SEPARATOR ) ) ||
			! is_dir( $real_target )
		) {
			return new WP_Error(
				'afgp_invalid_zip_target',
				__( 'Invalid target folder for ZIP upload.', 'admiror-folder-gallery' )
			);
		}

		return $real_target;
	}

	/**
	 * Ensure a newly created gallery folder has index.html and default manifest.json.
	 *
	 * @param string $folder_path Real folder path on disk.
	 * @return void
	 */
	public static function prepare_gallery_folder( $folder_path ) {
		if ( ! is_dir( $folder_path ) ) {
			return;
		}

		if ( class_exists( 'AFGP_Storage' ) ) {
			AFGP_Storage::ensure_dir_with_index( $folder_path );
		}

		if ( class_exists( 'AFGP_Manifest' ) ) {
			$manifest_file = trailingslashit( $folder_path ) . AFGP_Manifest::FILENAME;
			if ( ! file_exists( $manifest_file ) ) {
				AFGP_Manifest::read_and_sync( $folder_path, array(), true );
			}
		}
	}

	/**
	 * Normalize and validate relative path segments inside a ZIP archive.
	 *
	 * @param string $entry_name Raw ZIP entry name.
	 * @return string[]|false
	 */
	private static function normalize_zip_entry_segments( $entry_name ) {
		if ( ! is_string( $entry_name ) || '' === $entry_name ) {
			return false;
		}

		if ( false !== strpos( $entry_name, "\0" ) ) {
			return false;
		}

		$norm = str_replace( '\\', '/', $entry_name );
		if ( 0 === strpos( $norm, '/' ) || preg_match( '/^[A-Za-z]:/', $norm ) ) {
			return false;
		}

		$trimmed = trim( $norm, '/' );
		if ( '' === $trimmed ) {
			return array();
		}

		$raw_parts = explode( '/', $trimmed );
		$clean     = array();

		foreach ( $raw_parts as $part ) {
			if ( '' === $part || '.' === $part || '..' === $part ) {
				return false;
			}
			$safe = sanitize_file_name( $part );
			if ( '' === $safe || '.' === $safe || '..' === $safe ) {
				return false;
			}
			$clean[] = $safe;
		}

		return $clean;
	}

	/**
	 * Check whether a file entry is allowed in a gallery ZIP archive.
	 *
	 * @param string   $filename Normalized file name.
	 * @param string[] $segments Normalized path segments.
	 * @return bool
	 */
	private static function is_allowed_gallery_zip_file( $filename, array $segments ) {
		if ( '' === $filename || '.' === $filename[0] ) {
			return false;
		}

		if ( AFGP_Image_Sizes::is_generated_variant( $filename ) ) {
			return false;
		}

		if ( class_exists( 'AFGP_Manifest' ) && AFGP_Manifest::FILENAME === $filename ) {
			return true;
		}

		$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		if ( ! AFGP_Image_Formats::supports( $ext ) ) {
			return false;
		}

		if ( preg_match( '/\.(php\d*|phtml|phar|cgi|pl|py|sh|exe|bat|cmd|js|html?|svg)\./i', $filename ) ) {
			return false;
		}

		return count( $segments ) > 0;
	}

	/** Queue gallery originals and metadata. Fail the export on any incomplete entry. */
	public static function add_gallery_entries( $zip, $root ) {
		$count = 0;
		$tree = new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS );
		$visible = new RecursiveCallbackFilterIterator(
			$tree,
			static function ( $entry ) {
				return ! $entry->isLink() && '.' !== $entry->getFilename()[0] && '__MACOSX' !== $entry->getFilename();
			}
		);
		foreach ( new RecursiveIteratorIterator( $visible, RecursiveIteratorIterator::SELF_FIRST ) as $entry ) {
			$name = $entry->getFilename();
			$path = str_replace( DIRECTORY_SEPARATOR, '/', substr( $entry->getPathname(), strlen( $root ) + 1 ) );
			if ( $entry->isDir() ) {
				if ( ! $zip->addEmptyDir( $path ) ) {
					return false;
				}
			} elseif ( AFGP_Manifest::FILENAME === $name || ( AFGP_Manifest::is_supported_image_file( $name ) && ! AFGP_Image_Sizes::is_generated_variant( $name ) ) ) {
				if ( ! $entry->isReadable() || ! $zip->addFile( $entry->getPathname(), $path ) ) {
					return false;
				}
				$count++;
			}
		}
		return $count;
	}

	/**
	 * Import an uploaded ZIP archive directly into a target gallery path inside uploads/.../galleries
	 * without extracting executable or disallowed files into temporary directories.
	 *
	 * @param string $relative_path Relative path inside galleries (empty for root).
	 * @param array  $file          Uploaded file entry from $_FILES.
	 * @return array|WP_Error
	 */
	public static function import_zip( $relative_path, array $file ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error(
				'afgp_zip_unavailable',
				__( 'ZipArchive extension is not available on the server.', 'admiror-folder-gallery' )
			);
		}

		$real_target = self::resolve_target_dir( $relative_path );
		if ( is_wp_error( $real_target ) ) {
			return $real_target;
		}

		$raw_name      = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( (string) $file['name'] ) ) : '';
		$original_name = '' !== $raw_name ? $raw_name : 'archive.zip';
		$upload_error  = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
		$tmp_name      = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
		$file_size     = isset( $file['size'] ) ? (int) $file['size'] : 0;

		if ( UPLOAD_ERR_OK !== $upload_error ) {
			return new WP_Error(
				'afgp_zip_upload_error',
				self::format_upload_error( $upload_error, $original_name )
			);
		}

		if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			return new WP_Error(
				'afgp_zip_missing_tmp',
				sprintf(
					/* translators: %s: archive file name */
					__( 'Temporary uploaded file is missing for ZIP archive: %s', 'admiror-folder-gallery' ),
					$original_name
				)
			);
		}

		$max_bytes = (int) wp_max_upload_size();
		$real_size = $file_size > 0 ? $file_size : (int) @filesize( $tmp_name ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( $max_bytes > 0 && $real_size > $max_bytes ) {
			return new WP_Error(
				'afgp_zip_too_large',
				sprintf(
					/* translators: 1: file name, 2: formatted maximum upload size */
					__( 'The file "%1$s" exceeds the maximum allowed upload size of %2$s.', 'admiror-folder-gallery' ),
					$original_name,
					size_format( $max_bytes )
				)
			);
		}

		$ext = strtolower( pathinfo( $original_name, PATHINFO_EXTENSION ) );
		if ( 'zip' !== $ext ) {
			return new WP_Error(
				'afgp_not_a_zip',
				__( 'Please select a valid .zip file.', 'admiror-folder-gallery' )
			);
		}

		$zip    = new ZipArchive();
		$opened = $zip->open( $tmp_name );
		if ( true !== $opened ) {
			return new WP_Error(
				'afgp_zip_open_failed',
				__( 'Invalid or corrupted ZIP archive.', 'admiror-folder-gallery' )
			);
		}

		$wp_filesystem = self::get_filesystem();
		$stats         = array(
			'errors' => array(),
			'images_imported' => 0,
			'folders_created' => 0,
			'skipped_files'   => 0,
		);

		$imported_by_dir  = array();
		$manifests_by_dir = array();

		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$entry_name = $zip->getNameIndex( $i );
			$segments   = self::normalize_zip_entry_segments( $entry_name );

			if ( false === $segments ) {
				$zip->close();
				return new WP_Error(
					'afgp_zip_unsafe_path',
					__( 'ZIP archive contains unsafe file paths.', 'admiror-folder-gallery' )
				);
			}

			if ( empty( $segments ) || in_array( '__MACOSX', $segments, true ) ) {
				continue;
			}

			$is_dir = ( '/' === substr( (string) $entry_name, -1 ) );
			if ( $is_dir ) {
				$parent_dir = self::ensure_zip_subfolders( $real_target, $segments, $stats );
				if ( false === $parent_dir ) {
					$stats['skipped_files']++;
				}
				continue;
			}

			$filename = $segments[ count( $segments ) - 1 ];
			if ( ! self::is_allowed_gallery_zip_file( $filename, $segments ) ) {
				$stats['skipped_files']++;
				continue;
			}

			$folder_segments = array_slice( $segments, 0, -1 );
			$dest_dir        = self::ensure_zip_subfolders( $real_target, $folder_segments, $stats );
			if ( false === $dest_dir ) {
				$stats['skipped_files']++;
				continue;
			}

			$stream = $zip->getStream( $entry_name );
			if ( false === $stream ) {
				$stats['skipped_files']++;
				continue;
			}

			$contents = '';
			while ( ! feof( $stream ) ) {
				$chunk = fread( $stream, 65536 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Reading ZipArchive stream resource.
				if ( false === $chunk ) {
					break;
				}
				$contents .= $chunk;
				if ( $max_bytes > 0 && strlen( $contents ) > $max_bytes ) {
					break;
				}
			}
			fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing ZipArchive stream resource.

			if ( '' === $contents || ( $max_bytes > 0 && strlen( $contents ) > $max_bytes ) ) {
				$stats['skipped_files']++;
				continue;
			}

			if ( class_exists( 'AFGP_Manifest' ) && AFGP_Manifest::FILENAME === $filename ) {
				$manifests_by_dir[ $dest_dir ] = self::parse_manifest_json_string( $contents );
				continue;
			}

			if ( null === $wp_filesystem ) {
				$stats['skipped_files']++;
				continue;
			}

			$unique_name = wp_unique_filename( $dest_dir, $filename );
			$dest_file   = $dest_dir . DIRECTORY_SEPARATOR . $unique_name;
			$written     = $wp_filesystem->put_contents( $dest_file, $contents, FS_CHMOD_FILE );

			if ( ! $written || ! is_file( $dest_file ) ) {
				if ( file_exists( $dest_file ) ) {
					wp_delete_file( $dest_file );
				}
				$stats['skipped_files']++;
				continue;
			}

			$checked = wp_check_filetype_and_ext( $dest_file, $unique_name, AFGP_Image_Formats::MIMES );
			if ( empty( $checked['ext'] ) || empty( $checked['type'] ) ) {
				wp_delete_file( $dest_file );
				$stats['skipped_files']++;
				continue;
			}

			$sizes = AFGP_Image_Sizes::generate_for_image( $dest_file, true );
			if ( ! $sizes['small'] || ! $sizes['medium'] ) {
				$stats['errors'][] = sprintf( __( 'Imported %s without all previews. Check dimensions and regenerate sizes.', 'admiror-folder-gallery' ), $unique_name );
			}
			$stats['images_imported']++;

			if ( ! isset( $imported_by_dir[ $dest_dir ] ) ) {
				$imported_by_dir[ $dest_dir ] = array();
			}
			$imported_by_dir[ $dest_dir ][ $filename ] = $unique_name;
		}

		$zip->close();

		$all_manifest_dirs = array_unique( array_merge( array_keys( $imported_by_dir ), array_keys( $manifests_by_dir ) ) );
		foreach ( $all_manifest_dirs as $dir_path ) {
			$name_map = isset( $imported_by_dir[ $dir_path ] ) ? $imported_by_dir[ $dir_path ] : array();
			$parsed   = isset( $manifests_by_dir[ $dir_path ] ) ? $manifests_by_dir[ $dir_path ] : null;
			if ( ! self::apply_imported_manifest( $dir_path, $parsed, $name_map ) ) {
				$stats['errors'][] = sprintf( __( 'Could not merge metadata for %s. Keep the ZIP and review the folder before retrying.', 'admiror-folder-gallery' ), basename( $dir_path ) );
			}
		}

		return $stats;
	}

	/**
	 * Ensure nested subfolders exist safely inside $real_target and return the resolved directory path.
	 *
	 * @param string   $real_target Resolved root destination inside galleries.
	 * @param string[] $segments    Folder path segments.
	 * @param array    $stats       Import stats counter array.
	 * @return string|false
	 */
	private static function ensure_zip_subfolders( $real_target, array $segments, array &$stats ) {
		$current_dir = $real_target;
		$base_prefix = rtrim( $real_target, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;

		foreach ( $segments as $part ) {
			$clean_folder = sanitize_file_name( $part );
			if ( '' === $clean_folder || '.' === $clean_folder || '..' === $clean_folder ) {
				return false;
			}

			$next_dir = $current_dir . DIRECTORY_SEPARATOR . $clean_folder;
			if ( ! file_exists( $next_dir ) ) {
				if ( ! wp_mkdir_p( $next_dir ) ) {
					return false;
				}
				$stats['folders_created']++;
				self::prepare_gallery_folder( $next_dir );
			}

			$real_next = realpath( $next_dir );
			if ( false === $real_next || 0 !== strpos( $real_next . DIRECTORY_SEPARATOR, $base_prefix ) ) {
				return false;
			}

			$current_dir = $real_next;
		}

		return $current_dir;
	}

	/**
	 * Install a gallery or lightbox theme ZIP into uploads/admiror-folder-gallery/{gallery-themes|lightbox-themes}.
	 *
	 * @param string $zip_path   Path to ZIP file on disk.
	 * @param string $themes_dir Target themes directory inside uploads/admiror-folder-gallery.
	 * @return array{ok: bool, slug?: string, error?: string}
	 */
	public static function install_theme_zip( $zip_path, $themes_dir ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return array(
				'ok'    => false,
				'error' => __( 'ZipArchive extension is not available on the server.', 'admiror-folder-gallery' ),
			);
		}

		if ( ! is_file( $zip_path ) || ! is_readable( $zip_path ) ) {
			return array(
				'ok'    => false,
				'error' => __( 'Uploaded ZIP file could not be read.', 'admiror-folder-gallery' ),
			);
		}

		$max_bytes = (int) wp_max_upload_size();
		$real_size = (int) @filesize( $zip_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( $max_bytes > 0 && $real_size > $max_bytes ) {
			return array(
				'ok'    => false,
				'error' => sprintf(
					/* translators: 1: file name, 2: formatted maximum upload size */
					__( 'The file "%1$s" exceeds the maximum allowed upload size of %2$s.', 'admiror-folder-gallery' ),
					sanitize_file_name( basename( $zip_path ) ),
					size_format( $max_bytes )
				),
			);
		}

		$ensured = AFGP_Storage::ensure_dir_with_index( $themes_dir );
		if ( is_wp_error( $ensured ) ) {
			return array(
				'ok'    => false,
				'error' => __( 'Target themes directory could not be created.', 'admiror-folder-gallery' ),
			);
		}

		$real_themes_dir = realpath( $themes_dir );
		if ( false === $real_themes_dir ) {
			return array(
				'ok'    => false,
				'error' => __( 'Target themes directory is invalid.', 'admiror-folder-gallery' ),
			);
		}

		$zip    = new ZipArchive();
		$opened = $zip->open( $zip_path );
		if ( true !== $opened ) {
			return array(
				'ok'    => false,
				'error' => __( 'Invalid or corrupted ZIP archive.', 'admiror-folder-gallery' ),
			);
		}

		$allowed_theme_ext = array( 'json', 'md', 'txt', 'jpg', 'jpeg', 'png', 'webp', 'gif' );
		$root_slugs        = array();
		$staged_files      = array();

		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$entry_name = $zip->getNameIndex( $i );
			$segments   = self::normalize_zip_entry_segments( $entry_name );

			if ( false === $segments ) {
				$zip->close();
				return array(
					'ok'    => false,
					'error' => __( 'ZIP archive contains unsafe file paths.', 'admiror-folder-gallery' ),
				);
			}

			if ( empty( $segments ) || in_array( '__MACOSX', $segments, true ) ) {
				continue;
			}

			$slug_candidate = sanitize_key( $segments[0] );
			if ( '' === $slug_candidate || $slug_candidate !== $segments[0] ) {
				$zip->close();
				return array(
					'ok'    => false,
					'error' => __( 'Theme folder name must contain only lowercase letters, numbers, or underscores.', 'admiror-folder-gallery' ),
				);
			}

			$root_slugs[ $slug_candidate ] = true;

			if ( '/' === substr( (string) $entry_name, -1 ) ) {
				continue;
			}

			if ( count( $segments ) < 2 ) {
				continue;
			}

			$filename = $segments[ count( $segments ) - 1 ];
			if ( '' === $filename || '.' === $filename[0] ) {
				continue;
			}

			$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
			if ( ! in_array( $ext, $allowed_theme_ext, true ) ) {
				continue;
			}

			if ( preg_match( '/\.(php\d*|phtml|phar|cgi|pl|py|sh|exe|bat|cmd)\./i', $filename ) ) {
				continue;
			}

			$stream = $zip->getStream( $entry_name );
			if ( false === $stream ) {
				continue;
			}

			$contents = '';
			while ( ! feof( $stream ) ) {
				$chunk = fread( $stream, 65536 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Reading ZipArchive stream resource.
				if ( false === $chunk ) {
					break;
				}
				$contents .= $chunk;
				if ( $max_bytes > 0 && strlen( $contents ) > $max_bytes ) {
					break;
				}
			}
			fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing ZipArchive stream resource.

			if ( $max_bytes > 0 && strlen( $contents ) > $max_bytes ) {
				continue;
			}

			$rel_inside     = implode( DIRECTORY_SEPARATOR, array_slice( $segments, 1 ) );
			$staged_files[] = array(
				'slug'     => $slug_candidate,
				'rel_path' => $rel_inside,
				'contents' => $contents,
			);
		}

		$zip->close();

		if ( 1 !== count( $root_slugs ) ) {
			return array(
				'ok'    => false,
				'error' => __( 'ZIP archive must contain a single theme folder (for example: masonry/theme.json).', 'admiror-folder-gallery' ),
			);
		}

		$slug_keys  = array_keys( $root_slugs );
		$slug       = $slug_keys[0];
		$target_dir = $real_themes_dir . DIRECTORY_SEPARATOR . $slug;

		if ( file_exists( $target_dir ) ) {
			return array(
				'ok'    => false,
				'error' => __( 'A theme with this folder name already exists.', 'admiror-folder-gallery' ),
			);
		}

		$has_json = false;
		foreach ( $staged_files as $sf ) {
			if ( 'theme.json' === basename( $sf['rel_path'] ) ) {
				$has_json = true;
				break;
			}
		}

		if ( ! $has_json || ! wp_mkdir_p( $target_dir ) ) {
			return array(
				'ok'    => false,
				'error' => __( 'Theme folder must include theme.json.', 'admiror-folder-gallery' ),
			);
		}

		$wp_filesystem = self::get_filesystem();
		if ( null === $wp_filesystem ) {
			return array(
				'ok'    => false,
				'error' => __( 'WordPress filesystem is not available.', 'admiror-folder-gallery' ),
			);
		}

		$base_prefix = rtrim( $real_themes_dir, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR . $slug . DIRECTORY_SEPARATOR;

		foreach ( $staged_files as $sf ) {
			$out_path   = $target_dir . DIRECTORY_SEPARATOR . $sf['rel_path'];
			$out_parent = dirname( $out_path );
			if ( ! is_dir( $out_parent ) && ! wp_mkdir_p( $out_parent ) ) {
				continue;
			}
			$real_parent = realpath( $out_parent );
			if ( false === $real_parent ) {
				continue;
			}
			$clean_out = $real_parent . DIRECTORY_SEPARATOR . basename( $out_path );
			if ( 0 !== strpos( $clean_out, $base_prefix ) ) {
				continue;
			}

			$wp_filesystem->put_contents( $clean_out, $sf['contents'], FS_CHMOD_FILE );
		}

		AFGP_Storage::ensure_dir_with_index( $target_dir );

		return array(
			'ok'   => true,
			'slug' => $slug,
		);
	}

	/**
	 * Parse and sanitize manifest.json content from a JSON string.
	 *
	 * @param string $raw Raw JSON string.
	 * @return array|null
	 */
	private static function parse_manifest_json_string( $raw ) {
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			return null;
		}

		$decoded = json_decode( $raw, true );
		if ( ! is_array( $decoded ) ) {
			return null;
		}

		$parsed = array(
			'has_title'       => array_key_exists( 'title', $decoded ) && is_string( $decoded['title'] ),
			'title'           => ( isset( $decoded['title'] ) && is_string( $decoded['title'] ) )
				? sanitize_text_field( $decoded['title'] )
				: '',
			'has_description' => array_key_exists( 'description', $decoded ) && is_string( $decoded['description'] ),
			'description'     => ( isset( $decoded['description'] ) && is_string( $decoded['description'] ) )
				? AFGP_Manifest::sanitize_description( $decoded['description'] )
				: '',
			'has_sorting'     => array_key_exists( 'sorting', $decoded ),
			'sorting'         => isset( $decoded['sorting'] )
				? AFGP_Manifest::sanitize_sorting( $decoded['sorting'], AFGP_Manifest::DEFAULT_SORTING )
				: AFGP_Manifest::DEFAULT_SORTING,
			'custom_order'    => isset( $decoded['custom_order'] )
				? AFGP_Manifest::sanitize_custom_order( $decoded['custom_order'] )
				: array(),
			'images'          => array(),
		);

		if ( isset( $decoded['images'] ) && is_array( $decoded['images'] ) ) {
			foreach ( $decoded['images'] as $img_name => $meta ) {
				if ( ! is_string( $img_name ) || '' === $img_name ) {
					continue;
				}
				$key = sanitize_file_name( basename( $img_name ) );
				if ( '' === $key || ! AFGP_Manifest::is_supported_image_file( $key ) ) {
					continue;
				}
				$meta_arr                  = is_array( $meta ) ? $meta : array();
				$parsed['images'][ $key ] = array(
					'title'       => isset( $meta_arr['title'] ) ? sanitize_text_field( (string) $meta_arr['title'] ) : '',
					'description' => isset( $meta_arr['description'] ) ? AFGP_Manifest::sanitize_description( (string) $meta_arr['description'] ) : '',
				);
			}
		}

		return $parsed;
	}

	/**
	 * Merge imported image metadata and folder metadata into destination manifest.json.
	 *
	 * @param string     $dest_dir          Destination folder path on disk.
	 * @param array|null $imported_manifest Parsed manifest from ZIP folder.
	 * @param array      $name_map          Map of [ original_clean_name => saved_unique_name ].
	 * @return void
	 */
	private static function apply_imported_manifest( $dest_dir, $imported_manifest, array $name_map ) {
		$manifest = AFGP_Manifest::read_raw_manifest( $dest_dir );
		$changed  = false;

		if ( is_array( $imported_manifest ) ) {
			if ( ! empty( $imported_manifest['has_title'] ) && '' === $manifest['title'] && '' !== $imported_manifest['title'] ) {
				$manifest['title'] = $imported_manifest['title'];
				$changed           = true;
			}
			if ( ! empty( $imported_manifest['has_description'] ) && '' === $manifest['description'] && '' !== $imported_manifest['description'] ) {
				$manifest['description'] = $imported_manifest['description'];
				$changed                 = true;
			}
			if ( ! empty( $imported_manifest['has_sorting'] ) && AFGP_Manifest::DEFAULT_SORTING === $manifest['sorting'] && AFGP_Manifest::DEFAULT_SORTING !== $imported_manifest['sorting'] ) {
				$manifest['sorting'] = $imported_manifest['sorting'];
				$changed             = true;
			}

			if ( ! empty( $imported_manifest['custom_order'] ) ) {
				foreach ( $imported_manifest['custom_order'] as $orig_ordered ) {
					$final_name = isset( $name_map[ $orig_ordered ] ) ? $name_map[ $orig_ordered ] : $orig_ordered;
					if ( AFGP_Manifest::is_supported_image_file( $final_name ) && ! in_array( $final_name, $manifest['custom_order'], true ) ) {
						$manifest['custom_order'][] = $final_name;
						$changed                      = true;
					}
				}
			}
		}

		foreach ( $name_map as $orig_name => $saved_name ) {
			$meta = ( is_array( $imported_manifest ) && isset( $imported_manifest['images'][ $orig_name ] ) )
				? $imported_manifest['images'][ $orig_name ]
				: array(
					'title'       => '',
					'description' => '',
				);

			if ( ! isset( $manifest['images'][ $saved_name ] ) ) {
				$manifest['images'][ $saved_name ] = $meta;
				$changed                           = true;
			} else {
				if ( '' === $manifest['images'][ $saved_name ]['title'] && '' !== $meta['title'] ) {
					$manifest['images'][ $saved_name ]['title'] = $meta['title'];
					$changed                                     = true;
				}
				if ( '' === $manifest['images'][ $saved_name ]['description'] && '' !== $meta['description'] ) {
					$manifest['images'][ $saved_name ]['description'] = $meta['description'];
					$changed                                           = true;
				}
			}

			if ( ! in_array( $saved_name, $manifest['custom_order'], true ) ) {
				$manifest['custom_order'][] = $saved_name;
				$changed                      = true;
			}
		}

		return ! isset( $manifest['_error'] ) && ( ! $changed || AFGP_Manifest::write( $dest_dir, $manifest ) );
	}

	/**
	 * Convert a PHP upload error code into a localized error message.
	 *
	 * @param int    $error_code PHP UPLOAD_ERR_* code.
	 * @param string $file_name  Original archive name.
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
}