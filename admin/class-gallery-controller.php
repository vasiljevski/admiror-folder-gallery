<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Gallery_Controller {
	public function init() {
		add_action( 'wp_ajax_afgp_scan_folder', array( $this, 'ajax_scan_folder' ) );
		add_action( 'wp_ajax_afgp_delete_item', array( $this, 'ajax_delete_item' ) );
		add_action( 'wp_ajax_afgp_create_folder', array( $this, 'ajax_create_folder' ) );
		add_action( 'wp_ajax_afgp_paste_item', array( $this, 'ajax_paste_item' ) );
		add_action( 'wp_ajax_afgp_rename_item', array( $this, 'ajax_rename_item' ) );
		add_action( 'wp_ajax_afgp_save_details', array( $this, 'ajax_save_details' ) );
		add_action( 'wp_ajax_afgp_regenerate_sizes', array( $this, 'ajax_regenerate_sizes' ) );
		add_action( 'wp_ajax_afgp_set_sorting', array( $this, 'ajax_set_sorting' ) );
		add_action( 'wp_ajax_afgp_save_custom_order', array( $this, 'ajax_save_custom_order' ) );
		add_action( 'wp_ajax_afgp_download_zip', array( $this, 'ajax_download_zip' ) );
	}

	/**
	 * Resolve and strictly validate a gallery path against the galleries root directory.
	 *
	 * @param string $raw_path   Raw relative path input.
	 * @param string $error_code WP_Error code if invalid.
	 * @return array{real_base: string, real_target: string, clean_rel: string}|WP_Error
	 */
	private function resolve_valid_gallery_dir( $raw_path, $error_code = 'afgp_invalid_path' ) {
		$base_dir = AFGP_Storage::get_galleries_dir();
		if ( is_wp_error( $base_dir ) ) {
			return $base_dir;
		}

		$clean_rel   = trim( str_replace( '\\', '/', (string) $raw_path ), '/' );
		$target_dir  = '' === $clean_rel ? $base_dir : trailingslashit( $base_dir ) . $clean_rel;
		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if (
			false === $real_base ||
			false === $real_target ||
			( $real_target !== $real_base && 0 !== strpos( $real_target, rtrim( $real_base, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR ) ) ||
			! is_dir( $real_target )
		) {
			return new WP_Error(
				$error_code,
				__( 'Invalid folder path.', 'admiror-folder-gallery' )
			);
		}

		return array(
			'real_base'   => $real_base,
			'real_target' => $real_target,
			'clean_rel'   => $clean_rel,
		);
	}

	public function ajax_download_zip() {
		check_ajax_referer( 'afgp_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		if ( ! class_exists( 'ZipArchive' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'ZIP archive support is not available on this server.', 'admiror-folder-gallery' ) ),
				500
			);
		}

		$target_path = isset( $_REQUEST['path'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['path'] ) ) : '';
		$resolved    = $this->resolve_valid_gallery_dir( $target_path, 'afgp_invalid_zip_path' );

		if ( is_wp_error( $resolved ) ) {
			wp_send_json_error( array( 'message' => $resolved->get_error_message() ), 400 );
		}

		$real_target = $resolved['real_target'];
		$clean_rel   = $resolved['clean_rel'];

		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$tmp_zip = wp_tempnam( 'afgp_export_' );
		if ( ! is_string( $tmp_zip ) || '' === $tmp_zip ) {
			wp_send_json_error( array( 'message' => __( 'Could not create temporary ZIP file.', 'admiror-folder-gallery' ) ), 500 );
		}

		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp_zip, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			if ( file_exists( $tmp_zip ) ) {
				wp_delete_file( $tmp_zip );
			}
			wp_send_json_error( array( 'message' => __( 'Could not create ZIP archive.', 'admiror-folder-gallery' ) ), 500 );
		}

		try {
			$added_count = AFGP_Zip_Importer::add_gallery_entries( $zip, $real_target );
			$closed = $zip->close();
		} catch ( Throwable $error ) {
			unset( $zip );
			$closed = false;
		}

		if ( ! $closed || false === $added_count || ! is_file( $tmp_zip ) ) {
			wp_delete_file( $tmp_zip );
			wp_send_json_error( array( 'message' => __( 'Incomplete archive. Check gallery readability and temporary disk space.', 'admiror-folder-gallery' ) ), 500 );
		}

		if ( 0 === $added_count ) {
			wp_delete_file( $tmp_zip );
			wp_send_json_error( array( 'message' => __( 'No exportable files found in this folder.', 'admiror-folder-gallery' ) ), 400 );
		}

		$folder_label  = '' === $clean_rel ? 'galleries' : basename( $real_target );
		$download_name = sanitize_file_name( $folder_label );
		if ( '' === $download_name ) {
			$download_name = 'galleries';
		}
		if ( '.zip' !== substr( strtolower( $download_name ), -4 ) ) {
			$download_name .= '.zip';
		}

		while ( ob_get_level() > 0 ) {
			@ob_end_clean(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}

		$zip_size = (int) @filesize( $tmp_zip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . $download_name . '"' );
		if ( $zip_size > 0 ) {
			header( 'Content-Length: ' . (string) $zip_size );
		}
		header( 'X-Content-Type-Options: nosniff' );

		$handle = @fopen( $tmp_zip, 'rb' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( false !== $handle ) {
			while ( ! feof( $handle ) ) {
				$chunk = fread( $handle, 65536 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
				if ( false === $chunk ) {
					break;
				}
				echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				flush();
			}
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		}

		if ( file_exists( $tmp_zip ) ) {
			wp_delete_file( $tmp_zip );
		}
		exit;
	}

	public function ajax_set_sorting() {
		check_ajax_referer( 'afgp_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$target_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$sorting     = isset( $_POST['sorting'] ) ? sanitize_key( wp_unslash( $_POST['sorting'] ) ) : 'custom';
		$resolved    = $this->resolve_valid_gallery_dir( $target_path );

		if ( is_wp_error( $resolved ) ) {
			wp_send_json_error( array( 'message' => $resolved->get_error_message() ), 400 );
		}

		$updated = AFGP_Manifest::update_sorting( $resolved['real_target'], $sorting, null );
		if ( is_wp_error( $updated ) ) {
			wp_send_json_error( array( 'message' => $updated->get_error_message() ), 400 );
		}

		wp_send_json_success( $updated );
	}

	public function ajax_save_custom_order() {
		check_ajax_referer( 'afgp_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$target_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$set_custom  = ! empty( $_POST['set_custom'] );
		$clean_order = array();

		if ( isset( $_POST['order'] ) && is_array( $_POST['order'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each array item is unslashed and sanitized with sanitize_file_name() below.
			foreach ( $_POST['order'] as $order_entry ) {
				if ( ! is_scalar( $order_entry ) ) {
					continue;
				}
				$clean_name = sanitize_file_name( basename( wp_unslash( (string) $order_entry ) ) );
				if ( '' !== $clean_name ) {
					$clean_order[] = $clean_name;
				}
			}
		}

		$resolved = $this->resolve_valid_gallery_dir( $target_path );
		if ( is_wp_error( $resolved ) ) {
			wp_send_json_error( array( 'message' => $resolved->get_error_message() ), 400 );
		}

		$real_target  = $resolved['real_target'];
		$manifest     = AFGP_Manifest::read_raw_manifest( $real_target );
		$next_sorting = $set_custom ? 'custom' : ( isset( $manifest['sorting'] ) ? $manifest['sorting'] : 'custom' );
		$updated      = AFGP_Manifest::update_sorting( $real_target, $next_sorting, $clean_order );

		if ( is_wp_error( $updated ) ) {
			wp_send_json_error( array( 'message' => $updated->get_error_message() ), 400 );
		}

		wp_send_json_success( $updated );
	}

	public function ajax_regenerate_sizes() {
		check_ajax_referer( 'afgp_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$target_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$result      = AFGP_Scanner::regenerate_folder_sizes(
			$target_path,
			empty( $_POST['automatic'] ),
			array(
				'offset' => absint( $_POST['offset'] ?? 0 ),
				'signature' => sanitize_text_field( wp_unslash( $_POST['signature'] ?? '' ) ),
				'incomplete' => ! empty( $_POST['incomplete'] ),
			)
		);

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() ),
				400
			);
		}

		wp_send_json_success( $result );
	}

	public function ajax_save_details() {
		check_ajax_referer( 'afgp_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$target_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$kind        = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : 'image';
		$title       = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below via AFGP_Manifest::sanitize_description() / wp_kses_post().
		$raw_desc    = isset( $_POST['description'] ) ? wp_unslash( $_POST['description'] ) : '';
		$description = class_exists( 'AFGP_Manifest' )
			? AFGP_Manifest::sanitize_description( $raw_desc )
			: wp_kses_post( $raw_desc );

		$saved = AFGP_Scanner::save_details( $target_path, $kind, $title, $description );

		if ( is_wp_error( $saved ) ) {
			wp_send_json_error(
				array( 'message' => $saved->get_error_message() ),
				400
			);
		}

		wp_send_json_success( $saved );
	}

	public function ajax_scan_folder() {
		check_ajax_referer( 'afgp_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$relative_path     = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$fallback_to_root  = ! empty( $_POST['fallback_to_root'] );
		$result            = AFGP_Scanner::scan( $relative_path );

		if ( is_wp_error( $result ) && 'afgp_manifest_read' !== $result->get_error_code() && $fallback_to_root && '' !== trim( $relative_path, '/' ) ) {
			$relative_path = '';
			$result        = AFGP_Scanner::scan( '' );
		}

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		$date_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

		$folders = array();
		foreach ( $result['folders'] as $folder ) {
			$folders[] = array(
				'name'        => $folder['name'],
				'title'       => isset( $folder['title'] ) ? $folder['title'] : '',
				'description' => isset( $folder['description'] ) ? $folder['description'] : '',
				'path'        => $folder['path'],
				'mtime'       => isset( $folder['mtime'] ) ? (int) $folder['mtime'] : 0,
				'date'        => $folder['mtime'] ? wp_date( $date_format, $folder['mtime'] ) : '—',
				'type'        => $folder['type'],
				'image_count' => (int) $folder['image_count'],
			);
		}

		$images = array();
		foreach ( $result['images'] as $image ) {
			$images[] = array(
				'name'        => $image['name'],
				'title'       => isset( $image['title'] ) ? $image['title'] : '',
				'description' => isset( $image['description'] ) ? $image['description'] : '',
				'path'        => $image['path'],
				'url'         => $image['url'],
				'mtime'       => isset( $image['mtime'] ) ? (int) $image['mtime'] : 0,
				'date'        => $image['mtime'] ? wp_date( $date_format, $image['mtime'] ) : '—',
				'type'        => $image['type'],
				'size'        => size_format( $image['filesize'], 1 ),
				'width'       => isset( $image['width'] ) ? (int) $image['width'] : 0,
				'height'      => isset( $image['height'] ) ? (int) $image['height'] : 0,
				'megapixels'  => isset( $image['megapixels'] ) ? (float) $image['megapixels'] : 0.0,
				'too_large'   => ! empty( $image['too_large'] ),
				'variants'    => isset( $image['variants'] ) ? $image['variants'] : array(),
			);
		}

		wp_send_json_success(
			array(
				'path'         => trim( str_replace( '\\', '/', $relative_path ), '/' ),
				'sorting'      => isset( $result['sorting'] ) ? $result['sorting'] : 'custom',
				'custom_order' => isset( $result['custom_order'] ) ? $result['custom_order'] : array(),
				'needs_sizes' => $result['needs_sizes'],
				'folders'      => $folders,
				'images'       => $images,
			)
		);
	}

	public function ajax_delete_item() {
		check_ajax_referer( 'afgp_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$paths = array();

		if ( isset( $_POST['paths'] ) && is_array( $_POST['paths'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each element is sanitized via sanitize_text_field().
			$raw_paths = wp_unslash( $_POST['paths'] );
			foreach ( $raw_paths as $raw_path ) {
				$clean = sanitize_text_field( (string) $raw_path );
				if ( '' !== $clean ) {
					$paths[] = $clean;
				}
			}
		} elseif ( isset( $_POST['path'] ) ) {
			$clean = sanitize_text_field( wp_unslash( $_POST['path'] ) );
			if ( '' !== $clean ) {
				$paths[] = $clean;
			}
		}

		$result = AFGP_Scanner::delete_items( $paths );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() ),
				400
			);
		}

		wp_send_json_success( $result );
	}

	public function ajax_create_folder() {
		check_ajax_referer( 'afgp_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$parent_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$folder_name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';

		$created = AFGP_Scanner::create_folder( $parent_path, $folder_name );

		if ( is_wp_error( $created ) ) {
			wp_send_json_error(
				array( 'message' => $created->get_error_message() ),
				400
			);
		}

		wp_send_json_success( $created );
	}

	public function ajax_paste_item() {
		check_ajax_referer( 'afgp_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$target_path  = isset( $_POST['target_path'] ) ? sanitize_text_field( wp_unslash( $_POST['target_path'] ) ) : '';
		$source_paths = array();

		if ( isset( $_POST['source_paths'] ) && is_array( $_POST['source_paths'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each element is sanitized via sanitize_text_field().
			$raw_sources = wp_unslash( $_POST['source_paths'] );
			foreach ( $raw_sources as $raw_src ) {
				$clean = sanitize_text_field( (string) $raw_src );
				if ( '' !== $clean ) {
					$source_paths[] = $clean;
				}
			}
		} elseif ( isset( $_POST['source_path'] ) ) {
			$clean = sanitize_text_field( wp_unslash( $_POST['source_path'] ) );
			if ( '' !== $clean ) {
				$source_paths[] = $clean;
			}
		}

		if ( empty( $source_paths ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Nothing to paste.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		$pasted = 0;
		$errors = array();

		foreach ( $source_paths as $src ) {
			$res = AFGP_Scanner::paste_item( $src, $target_path );
			if ( is_wp_error( $res ) ) {
				$errors[] = $res->get_error_message();
			} else {
				$pasted++;
			}
		}

		if ( 0 === $pasted && ! empty( $errors ) ) {
			wp_send_json_error(
				array( 'message' => implode( ' ', $errors ) ),
				400
			);
		}

		wp_send_json_success(
			array(
				'pasted' => $pasted,
				'errors' => $errors,
			)
		);
	}

	public function ajax_rename_item() {
		check_ajax_referer( 'afgp_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$target_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$new_name    = isset( $_POST['new_name'] ) ? sanitize_text_field( wp_unslash( $_POST['new_name'] ) ) : '';

		$renamed = AFGP_Scanner::rename_item( $target_path, $new_name );

		if ( is_wp_error( $renamed ) ) {
			wp_send_json_error(
				array( 'message' => $renamed->get_error_message() ),
				400
			);
		}

		wp_send_json_success( $renamed );
	}
}
