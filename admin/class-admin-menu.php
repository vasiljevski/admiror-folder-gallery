<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FG_Admin_Menu {

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_fg_scan_folder', array( $this, 'ajax_scan_folder' ) );
		add_action( 'wp_ajax_fg_delete_item', array( $this, 'ajax_delete_item' ) );
		add_action( 'wp_ajax_fg_create_folder', array( $this, 'ajax_create_folder' ) );
		add_action( 'wp_ajax_fg_paste_item', array( $this, 'ajax_paste_item' ) );
		add_action( 'wp_ajax_fg_rename_item', array( $this, 'ajax_rename_item' ) );
		add_action( 'wp_ajax_fg_save_details', array( $this, 'ajax_save_details' ) );
		add_action( 'wp_ajax_fg_regenerate_sizes', array( $this, 'ajax_regenerate_sizes' ) );
		add_action( 'wp_ajax_fg_set_sorting', array( $this, 'ajax_set_sorting' ) );
		add_action( 'wp_ajax_fg_save_custom_order', array( $this, 'ajax_save_custom_order' ) );
		add_action( 'wp_ajax_fg_download_zip', array( $this, 'ajax_download_zip' ) );

		// Gallery Themes actions (AJAX + POST fallback).
		add_action( 'wp_ajax_fg_activate_gallery_theme', array( $this, 'ajax_activate_gallery_theme' ) );
		add_action( 'wp_ajax_fg_save_gallery_theme_settings', array( $this, 'ajax_save_gallery_theme_settings' ) );
		add_action( 'wp_ajax_fg_install_gallery_theme_zip', array( $this, 'ajax_install_gallery_theme_zip' ) );
		add_action( 'wp_ajax_fg_delete_gallery_theme', array( $this, 'ajax_delete_gallery_theme' ) );

		add_action( 'admin_post_fg_activate_gallery_theme', array( $this, 'handle_activate_gallery_theme' ) );
		add_action( 'admin_post_fg_save_gallery_theme_settings', array( $this, 'handle_save_gallery_theme_settings' ) );
		add_action( 'admin_post_fg_install_gallery_theme_zip', array( $this, 'handle_install_gallery_theme_zip' ) );
		add_action( 'admin_post_fg_delete_gallery_theme', array( $this, 'handle_delete_gallery_theme' ) );
		add_action( 'admin_post_fg_save_settings', array( $this, 'handle_save_settings' ) );

		// Lightbox Themes actions (AJAX + POST fallback).
		add_action( 'wp_ajax_fg_activate_lightbox_theme', array( $this, 'ajax_activate_lightbox_theme' ) );
		add_action( 'wp_ajax_fg_save_lightbox_theme_settings', array( $this, 'ajax_save_lightbox_theme_settings' ) );
		add_action( 'wp_ajax_fg_install_lightbox_theme_zip', array( $this, 'ajax_install_lightbox_theme_zip' ) );
		add_action( 'wp_ajax_fg_delete_lightbox_theme', array( $this, 'ajax_delete_lightbox_theme' ) );

		add_action( 'admin_post_fg_activate_lightbox_theme', array( $this, 'handle_activate_lightbox_theme' ) );
		add_action( 'admin_post_fg_save_lightbox_theme_settings', array( $this, 'handle_save_lightbox_theme_settings' ) );
		add_action( 'admin_post_fg_install_lightbox_theme_zip', array( $this, 'handle_install_lightbox_theme_zip' ) );
		add_action( 'admin_post_fg_delete_lightbox_theme', array( $this, 'handle_delete_lightbox_theme' ) );
	}

	public function ajax_download_zip() {
		check_ajax_referer( 'fg_scan_folder_nonce', 'nonce' );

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

		$base_dir = FG_Storage::get_base_dir();
		if ( is_wp_error( $base_dir ) ) {
			wp_send_json_error( array( 'message' => $base_dir->get_error_message() ), 400 );
		}

		$clean_rel   = trim( str_replace( '\\', '/', $target_path ), '/' );
		$target_dir  = '' === $clean_rel ? $base_dir : trailingslashit( $base_dir ) . $clean_rel;
		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if ( false === $real_base || false === $real_target || 0 !== strpos( $real_target, $real_base ) || ! is_dir( $real_target ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid folder path.', 'admiror-folder-gallery' ) ), 400 );
		}

		$temp_dir = get_temp_dir();
		$tmp_zip  = wp_tempnam( 'fg_export_' );
		if ( ! is_string( $tmp_zip ) || '' === $tmp_zip ) {
			$tmp_zip = trailingslashit( $temp_dir ) . 'fg_export_' . wp_generate_password( 12, false, false ) . '.zip';
		}

		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp_zip, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			if ( file_exists( $tmp_zip ) ) {
				@unlink( $tmp_zip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
			wp_send_json_error( array( 'message' => __( 'Could not create ZIP archive.', 'admiror-folder-gallery' ) ), 500 );
		}

		$excluded_dirs  = array( 'small', 'medium', '.thumbs', '_thumbs', '__MACOSX' );
		$excluded_files = array( '.fg-manifest.json', '.DS_Store', 'Thumbs.db' );

		$real_target_norm = rtrim( str_replace( '\\', '/', $real_target ), '/' );
		$added_count      = 0;

		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator(
				$real_target,
				FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS
			),
			RecursiveIteratorIterator::SELF_FIRST
		);

		foreach ( $iterator as $file_info ) {
			$item_real = $file_info->getRealPath();
			if ( false === $item_real ) {
				continue;
			}

			$item_norm = str_replace( '\\', '/', $item_real );
			if ( 0 !== strpos( $item_norm, $real_target_norm . '/' ) ) {
				continue;
			}

			$rel_inside = ltrim( substr( $item_norm, strlen( $real_target_norm ) ), '/' );
			if ( '' === $rel_inside ) {
				continue;
			}

			$parts = explode( '/', $rel_inside );
			$skip  = false;

			foreach ( $parts as $idx => $part ) {
				if ( '' === $part || '.' === $part || '..' === $part || 0 === strpos( $part, '.' ) ) {
					$skip = true;
					break;
				}
				$is_last = ( count( $parts ) - 1 ) === $idx;
				if ( ! $is_last && in_array( strtolower( $part ), $excluded_dirs, true ) ) {
					$skip = true;
					break;
				}
				if ( $is_last && $file_info->isDir() && in_array( strtolower( $part ), $excluded_dirs, true ) ) {
					$skip = true;
					break;
				}
				if ( $is_last && $file_info->isFile() && in_array( $part, $excluded_files, true ) ) {
					$skip = true;
					break;
				}
			}

			if ( $skip ) {
				continue;
			}

			if ( $file_info->isDir() ) {
				$zip->addEmptyDir( $rel_inside );
			} elseif ( $file_info->isFile() && $file_info->isReadable() ) {
				$zip->addFile( $item_real, $rel_inside );
				$added_count++;
			}
		}

		// Ensure archive is valid even when folder has no files.
		if ( 0 === $added_count ) {
			$zip->addFromString( '.keep', '' );
		}

		$zip->close();

		if ( ! file_exists( $tmp_zip ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not finalize ZIP archive.', 'admiror-folder-gallery' ) ), 500 );
		}

		$folder_label  = '' === $clean_rel ? 'folder-gallery' : basename( $real_target );
		$download_name = sanitize_file_name( $folder_label );
		if ( '' === $download_name ) {
			$download_name = 'folder-gallery';
		}
		if ( '.zip' !== substr( strtolower( $download_name ), -4 ) ) {
			$download_name .= '.zip';
		}

		while ( ob_get_level() > 0 ) {
			@ob_end_clean(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}

		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="' . $download_name . '"' );
		header( 'Content-Length: ' . (string) filesize( $tmp_zip ) );
		header( 'X-Content-Type-Options: nosniff' );

		readfile( $tmp_zip ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile

		if ( file_exists( $tmp_zip ) ) {
			@unlink( $tmp_zip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
		exit;
	}

	public function ajax_set_sorting() {
		check_ajax_referer( 'fg_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$target_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$sorting     = isset( $_POST['sorting'] ) ? sanitize_key( wp_unslash( $_POST['sorting'] ) ) : 'custom';

		$base_dir = FG_Storage::get_base_dir();
		if ( is_wp_error( $base_dir ) ) {
			wp_send_json_error( array( 'message' => $base_dir->get_error_message() ), 400 );
		}

		$clean_rel   = trim( str_replace( '\\', '/', $target_path ), '/' );
		$target_dir  = '' === $clean_rel ? $base_dir : trailingslashit( $base_dir ) . $clean_rel;
		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if ( false === $real_base || false === $real_target || 0 !== strpos( $real_target, $real_base ) || ! is_dir( $real_target ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid folder path.', 'admiror-folder-gallery' ) ), 400 );
		}

		$updated = FG_Manifest::update_sorting( $real_target, $sorting, null );
		if ( is_wp_error( $updated ) ) {
			wp_send_json_error( array( 'message' => $updated->get_error_message() ), 400 );
		}

		wp_send_json_success( $updated );
	}

	public function ajax_save_custom_order() {
		check_ajax_referer( 'fg_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$target_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$set_custom  = ! empty( $_POST['set_custom'] );
		$raw_order   = array();

		if ( isset( $_POST['order'] ) && is_array( $_POST['order'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized via FG_Manifest::sanitize_custom_order().
			$raw_order = wp_unslash( $_POST['order'] );
		}

		$base_dir = FG_Storage::get_base_dir();
		if ( is_wp_error( $base_dir ) ) {
			wp_send_json_error( array( 'message' => $base_dir->get_error_message() ), 400 );
		}

		$clean_rel   = trim( str_replace( '\\', '/', $target_path ), '/' );
		$target_dir  = '' === $clean_rel ? $base_dir : trailingslashit( $base_dir ) . $clean_rel;
		$real_base   = realpath( $base_dir );
		$real_target = realpath( $target_dir );

		if ( false === $real_base || false === $real_target || 0 !== strpos( $real_target, $real_base ) || ! is_dir( $real_target ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid folder path.', 'admiror-folder-gallery' ) ), 400 );
		}

		$manifest     = FG_Manifest::read_raw_manifest( $real_target );
		$next_sorting = $set_custom ? 'custom' : ( isset( $manifest['sorting'] ) ? $manifest['sorting'] : 'custom' );
		$updated      = FG_Manifest::update_sorting( $real_target, $next_sorting, $raw_order );

		if ( is_wp_error( $updated ) ) {
			wp_send_json_error( array( 'message' => $updated->get_error_message() ), 400 );
		}

		wp_send_json_success( $updated );
	}

	public function ajax_regenerate_sizes() {
		check_ajax_referer( 'fg_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$target_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$result      = FG_Scanner::regenerate_folder_sizes( $target_path );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() ),
				400
			);
		}

		wp_send_json_success( $result );
	}

	public function ajax_save_details() {
		check_ajax_referer( 'fg_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$target_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$kind        = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : 'image';
		$title       = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below via FG_Manifest::sanitize_description() / wp_kses_post().
		$raw_desc    = isset( $_POST['description'] ) ? wp_unslash( $_POST['description'] ) : '';
		$description = class_exists( 'FG_Manifest' )
			? FG_Manifest::sanitize_description( $raw_desc )
			: wp_kses_post( $raw_desc );

		$saved = FG_Scanner::save_details( $target_path, $kind, $title, $description );

		if ( is_wp_error( $saved ) ) {
			wp_send_json_error(
				array( 'message' => $saved->get_error_message() ),
				400
			);
		}

		wp_send_json_success( $saved );
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( false !== strpos( (string) $hook_suffix, '_page_folder-gallery-themes' ) ) {
			wp_enqueue_style(
				'folder-gallery-admin',
				FOLDER_GALLERY_URL . 'admin/assets/css/admin.css',
				array(),
				FOLDER_GALLERY_VERSION
			);

			wp_enqueue_script(
				'folder-gallery-admin',
				FOLDER_GALLERY_URL . 'admin/assets/js/admin.js',
				array(),
				FOLDER_GALLERY_VERSION,
				true
			);

			$max_upload_bytes = wp_max_upload_size();

			wp_localize_script(
				'folder-gallery-admin',
				'fgGalleryThemesConfig',
				array(
					'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
					'nonce'          => wp_create_nonce( 'fg_gallery_themes_nonce' ),
					'maxUploadBytes' => (int) $max_upload_bytes,
					'maxUploadLabel' => size_format( $max_upload_bytes ),
					'i18n'           => array(
						'unsavedConfirm'  => __( 'You have unsaved theme settings. Discard changes and continue?', 'admiror-folder-gallery' ),
						/* translators: %s: gallery theme name */
						'confirmDelete'   => __( 'Are you sure you want to permanently delete the "%s" gallery theme?', 'admiror-folder-gallery' ),
						'cannotDeleteAct' => __( 'Cannot delete the currently active gallery theme.', 'admiror-folder-gallery' ),
						'activateError'   => __( 'Could not activate the selected gallery theme.', 'admiror-folder-gallery' ),
						'saveError'       => __( 'Could not save gallery theme settings.', 'admiror-folder-gallery' ),
						'saveSuccess'     => __( 'Settings saved.', 'admiror-folder-gallery' ),
						'installError'    => __( 'Could not install the gallery theme ZIP archive.', 'admiror-folder-gallery' ),
						'deleteError'     => __( 'Could not delete the selected gallery theme.', 'admiror-folder-gallery' ),
						/* translators: 1: uploaded file name, 2: formatted maximum upload size */
						'fileTooLarge'    => __( 'The file "%1$s" exceeds the maximum allowed upload size of %2$s.', 'admiror-folder-gallery' ),
						'copyShortcode'   => __( 'Copy', 'admiror-folder-gallery' ),
						'copiedShortcode' => __( 'Copied!', 'admiror-folder-gallery' ),
					),
				)
			);
			return;
		}

		if ( false !== strpos( (string) $hook_suffix, '_page_folder-gallery-lightbox-themes' ) ) {
			wp_enqueue_style(
				'folder-gallery-admin',
				FOLDER_GALLERY_URL . 'admin/assets/css/admin.css',
				array(),
				FOLDER_GALLERY_VERSION
			);

			wp_enqueue_script(
				'folder-gallery-admin',
				FOLDER_GALLERY_URL . 'admin/assets/js/admin.js',
				array(),
				FOLDER_GALLERY_VERSION,
				true
			);

			$max_upload_bytes = wp_max_upload_size();

			wp_localize_script(
				'folder-gallery-admin',
				'fgLightboxThemesConfig',
				array(
					'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
					'nonce'          => wp_create_nonce( 'fg_lightbox_themes_nonce' ),
					'maxUploadBytes' => (int) $max_upload_bytes,
					'maxUploadLabel' => size_format( $max_upload_bytes ),
					'i18n'           => array(
						'unsavedConfirm'  => __( 'You have unsaved lightbox theme settings. Discard changes and continue?', 'admiror-folder-gallery' ),
						/* translators: %s: lightbox theme name */
						'confirmDelete'   => __( 'Are you sure you want to permanently delete the "%s" lightbox theme?', 'admiror-folder-gallery' ),
						'cannotDeleteAct' => __( 'Cannot delete the currently active lightbox theme.', 'admiror-folder-gallery' ),
						'activateError'   => __( 'Could not activate the selected lightbox theme.', 'admiror-folder-gallery' ),
						'saveError'       => __( 'Could not save lightbox theme settings.', 'admiror-folder-gallery' ),
						'saveSuccess'     => __( 'Settings saved.', 'admiror-folder-gallery' ),
						'installError'    => __( 'Could not install the lightbox theme ZIP archive.', 'admiror-folder-gallery' ),
						'deleteError'     => __( 'Could not delete the selected lightbox theme.', 'admiror-folder-gallery' ),
						/* translators: 1: uploaded file name, 2: formatted maximum upload size */
						'fileTooLarge'    => __( 'The file "%1$s" exceeds the maximum allowed upload size of %2$s.', 'admiror-folder-gallery' ),
						'copyShortcode'   => __( 'Copy', 'admiror-folder-gallery' ),
						'copiedShortcode' => __( 'Copied!', 'admiror-folder-gallery' ),
					),
				)
			);
			return;
		}

		if ( false !== strpos( (string) $hook_suffix, '_page_folder-gallery-settings' ) ) {
			wp_enqueue_style(
				'folder-gallery-admin',
				FOLDER_GALLERY_URL . 'admin/assets/css/admin.css',
				array(),
				FOLDER_GALLERY_VERSION
			);

			wp_enqueue_script(
				'folder-gallery-admin',
				FOLDER_GALLERY_URL . 'admin/assets/js/admin.js',
				array(),
				FOLDER_GALLERY_VERSION,
				true
			);

			wp_localize_script(
				'folder-gallery-admin',
				'fgSettingsConfig',
				array(
					'i18n' => array(
						'copyShortcode'   => __( 'Copy', 'admiror-folder-gallery' ),
						'copiedShortcode' => __( 'Copied!', 'admiror-folder-gallery' ),
					),
				)
			);
			return;
		}

		// Load explorer assets only on the main Galleries screen.
		if ( 'toplevel_page_folder-gallery' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script( 'quicktags' );

		wp_enqueue_style(
			'folder-gallery-admin',
			FOLDER_GALLERY_URL . 'admin/assets/css/admin.css',
			array(),
			FOLDER_GALLERY_VERSION
		);

		wp_enqueue_script(
			'folder-gallery-admin',
			FOLDER_GALLERY_URL . 'admin/assets/js/admin.js',
			array(),
			FOLDER_GALLERY_VERSION,
			true
		);

		$max_upload_bytes = wp_max_upload_size();

		wp_localize_script(
			'folder-gallery-admin',
			'fgAdminConfig',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'fg_scan_folder_nonce' ),
				'maxUploadBytes' => (int) $max_upload_bytes,
				'maxUploadLabel' => size_format( $max_upload_bytes ),
				'i18n'           => array(
					'emptyFolder'     => __( 'This folder is empty.', 'admiror-folder-gallery' ),
					'folder'          => __( 'Folder', 'admiror-folder-gallery' ),
					/* translators: %d: number of images */
					'singleImage'     => __( '%d image', 'admiror-folder-gallery' ),
					/* translators: %d: number of images */
					'pluralImages'    => __( '%d images', 'admiror-folder-gallery' ),
					'unknownError'    => __( 'Could not load folder contents.', 'admiror-folder-gallery' ),
					'deleteError'     => __( 'Could not delete the selected item(s).', 'admiror-folder-gallery' ),
					'uploadError'     => __( 'Could not upload selected image(s).', 'admiror-folder-gallery' ),
					'zipError'        => __( 'Could not extract or import the ZIP archive.', 'admiror-folder-gallery' ),
					'downloadError'   => __( 'Could not download the ZIP archive.', 'admiror-folder-gallery' ),
					/* translators: 1: uploaded file name, 2: formatted maximum upload size */
					'fileTooLarge'    => __( 'The file "%1$s" exceeds the maximum allowed upload size of %2$s.', 'admiror-folder-gallery' ),
					'createFolderErr' => __( 'Could not create the new folder.', 'admiror-folder-gallery' ),
					'pasteError'      => __( 'Could not paste the copied item(s).', 'admiror-folder-gallery' ),
					'newFolderPrompt' => __( 'Enter a name for the new folder:', 'admiror-folder-gallery' ),
					/* translators: %s: folder name */
					'confirmFolder'   => __( 'Are you sure you want to delete the folder "%s" and all its contents?', 'admiror-folder-gallery' ),
					/* translators: %s: image name */
					'confirmImage'    => __( 'Are you sure you want to delete "%s"?', 'admiror-folder-gallery' ),
					/* translators: %d: number of selected items */
					'confirmMultiple' => __( 'Are you sure you want to delete %d selected items?', 'admiror-folder-gallery' ),
					'renamePrompt'    => __( 'Enter a new name:', 'admiror-folder-gallery' ),
					'renameError'     => __( 'Could not rename the selected item.', 'admiror-folder-gallery' ),
					'regenError'      => __( 'Could not regenerate image sizes for this folder.', 'admiror-folder-gallery' ),
					'smallVariant'    => __( 'Small', 'admiror-folder-gallery' ),
					'mediumVariant'   => __( 'Medium', 'admiror-folder-gallery' ),
					'imageTooLarge'   => __( 'Image too large', 'admiror-folder-gallery' ),
					'detailsEmpty'    => __( 'Select a folder or image to view and edit its details.', 'admiror-folder-gallery' ),
					/* translators: %d: number of selected items */
					'detailsMulti'    => __( '%d items selected. Select a single folder or image to edit details.', 'admiror-folder-gallery' ),
					'updateSaved'     => __( 'Details saved.', 'admiror-folder-gallery' ),
					'updateError'     => __( 'Could not save item details.', 'admiror-folder-gallery' ),
					'unsavedConfirm'  => __( 'You have unsaved changes. Discard them and continue?', 'admiror-folder-gallery' ),
					'copyShortcode'   => __( 'Copy', 'admiror-folder-gallery' ),
					'copiedShortcode' => __( 'Copied!', 'admiror-folder-gallery' ),
				),
			)
		);
	}

	public function ajax_scan_folder() {
		check_ajax_referer( 'fg_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$relative_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$result        = FG_Scanner::scan( $relative_path );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() ),
				400
			);
		}

		$date_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

		$folders = array();
		foreach ( $result['folders'] as $folder ) {
			$folders[] = array(
				'name'        => $folder['name'],
				'title'       => isset( $folder['title'] ) ? $folder['title'] : '',
				'description' => isset( $folder['description'] ) ? $folder['description'] : '',
				'path'        => $folder['path'],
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
				'folders'      => $folders,
				'images'       => $images,
			)
		);
	}

	public function register_menus() {
		$icon_path = trailingslashit( FOLDER_GALLERY_PATH ) . 'admin/assets/images/menu-icon.svg';
		$menu_icon = 'dashicons-format-gallery';

		if ( is_readable( $icon_path ) ) {
			$svg_raw = file_get_contents( $icon_path );
			if ( is_string( $svg_raw ) && '' !== trim( $svg_raw ) ) {
				$menu_icon = 'data:image/svg+xml;base64,' . base64_encode( trim( $svg_raw ) );
			}
		}

		add_menu_page(
			__( 'Admiror Folder Gallery', 'admiror-folder-gallery' ),
			__( 'Admiror Folder Gallery', 'admiror-folder-gallery' ),
			'manage_options',
			'folder-gallery',
			array( $this, 'render_galleries_page' ),
			$menu_icon,
			25
		);

		add_submenu_page(
			'folder-gallery',
			__( 'Galleries', 'admiror-folder-gallery' ),
			__( 'Galleries', 'admiror-folder-gallery' ),
			'manage_options',
			'folder-gallery',
			array( $this, 'render_galleries_page' )
		);

		$gallery_themes_count  = count( FG_Gallery_Theme_Manager::get_available_themes() );
		$lightbox_themes_count = class_exists( 'FG_Lightbox_Theme_Manager' )
			? count( FG_Lightbox_Theme_Manager::get_available_themes() )
			: 0;

		$gallery_menu_title = sprintf(
			/* translators: %s: number of installed gallery themes */
			__( 'Gallery Themes %s', 'admiror-folder-gallery' ),
			'<span class="awaiting-mod count-' . (int) $gallery_themes_count . '"><span class="plugin-count">' . (int) $gallery_themes_count . '</span></span>'
		);

		$lightbox_menu_title = sprintf(
			/* translators: %s: number of installed lightbox themes */
			__( 'Lightbox Themes %s', 'admiror-folder-gallery' ),
			'<span class="awaiting-mod count-' . (int) $lightbox_themes_count . '"><span class="plugin-count">' . (int) $lightbox_themes_count . '</span></span>'
		);

		add_submenu_page(
			'folder-gallery',
			__( 'Gallery Themes', 'admiror-folder-gallery' ),
			$gallery_menu_title,
			'manage_options',
			'folder-gallery-themes',
			array( $this, 'render_gallery_themes_page' )
		);

		add_submenu_page(
			'folder-gallery',
			__( 'Lightbox Themes', 'admiror-folder-gallery' ),
			$lightbox_menu_title,
			'manage_options',
			'folder-gallery-lightbox-themes',
			array( $this, 'render_lightbox_themes_page' )
		);

		add_submenu_page(
			'folder-gallery',
			__( 'Settings', 'admiror-folder-gallery' ),
			__( 'Settings', 'admiror-folder-gallery' ),
			'manage_options',
			'folder-gallery-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Render an admin view file with isolated local variable scope.
	 *
	 * @param string $view_file Absolute path to the view template.
	 * @param array  $view_data Variables to pass to the view.
	 */
	private function render_view( $view_file, array $view_data = array() ) {
		call_user_func(
			static function ( $__fg_view_file, $__fg_view_data ) {
				extract( $__fg_view_data, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
				require $__fg_view_file;
			},
			$view_file,
			$view_data
		);
	}

	public function render_galleries_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$storage_status = FG_Storage::ensure_base_dir_exists();
		$scan_result    = is_wp_error( $storage_status )
			? $storage_status
			: FG_Scanner::scan( '' );

		$this->render_view(
			FOLDER_GALLERY_PATH . 'admin/views/page-galleries.php',
			array(
				'storage_status' => $storage_status,
				'scan_result'    => $scan_result,
			)
		);
	}

	public function render_gallery_themes_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$themes        = FG_Gallery_Theme_Manager::get_available_themes();
		$active_slug   = FG_Gallery_Theme_Manager::get_active_theme_slug();
		$selected_slug = isset( $_GET['theme'] ) ? sanitize_key( wp_unslash( $_GET['theme'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' === $selected_slug || ! isset( $themes[ $selected_slug ] ) ) {
			if ( '' !== $active_slug && isset( $themes[ $active_slug ] ) ) {
				$selected_slug = $active_slug;
			} elseif ( ! empty( $themes ) ) {
				$first         = reset( $themes );
				$selected_slug = isset( $first['slug'] ) ? (string) $first['slug'] : '';
			} else {
				$selected_slug = '';
			}
		}

		$this->render_view(
			FOLDER_GALLERY_PATH . 'admin/views/page-gallery-themes.php',
			array(
				'themes'        => $themes,
				'active_slug'   => $active_slug,
				'selected_slug' => $selected_slug,
			)
		);
	}

	public function render_lightbox_themes_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$themes        = FG_Lightbox_Theme_Manager::get_available_themes();
		$active_slug   = FG_Lightbox_Theme_Manager::get_active_theme_slug();
		$selected_slug = isset( $_GET['theme'] ) ? sanitize_key( wp_unslash( $_GET['theme'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' === $selected_slug || ! isset( $themes[ $selected_slug ] ) ) {
			if ( '' !== $active_slug && isset( $themes[ $active_slug ] ) ) {
				$selected_slug = $active_slug;
			} elseif ( ! empty( $themes ) ) {
				$first         = reset( $themes );
				$selected_slug = isset( $first['slug'] ) ? (string) $first['slug'] : '';
			} else {
				$selected_slug = '';
			}
		}

		$this->render_view(
			FOLDER_GALLERY_PATH . 'admin/views/page-lightbox-themes.php',
			array(
				'themes'        => $themes,
				'active_slug'   => $active_slug,
				'selected_slug' => $selected_slug,
			)
		);
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$this->render_view( FOLDER_GALLERY_PATH . 'admin/views/page-settings.php' );
	}

	public function ajax_delete_item() {
		check_ajax_referer( 'fg_scan_folder_nonce', 'nonce' );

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

		$result = FG_Scanner::delete_items( $paths );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() ),
				400
			);
		}

		wp_send_json_success( $result );
	}

	public function ajax_create_folder() {
		check_ajax_referer( 'fg_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$parent_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$folder_name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';

		$created = FG_Scanner::create_folder( $parent_path, $folder_name );

		if ( is_wp_error( $created ) ) {
			wp_send_json_error(
				array( 'message' => $created->get_error_message() ),
				400
			);
		}

		wp_send_json_success( $created );
	}

	public function ajax_paste_item() {
		check_ajax_referer( 'fg_scan_folder_nonce', 'nonce' );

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
			$res = FG_Scanner::paste_item( $src, $target_path );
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
		check_ajax_referer( 'fg_scan_folder_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$target_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$new_name    = isset( $_POST['new_name'] ) ? sanitize_text_field( wp_unslash( $_POST['new_name'] ) ) : '';

		$renamed = FG_Scanner::rename_item( $target_path, $new_name );

		if ( is_wp_error( $renamed ) ) {
			wp_send_json_error(
				array( 'message' => $renamed->get_error_message() ),
				400
			);
		}

		wp_send_json_success( $renamed );
	}

	/* =========================================================================
	 * Gallery Themes Handlers (AJAX + admin-post fallbacks)
	 * ========================================================================= */

	public function ajax_activate_gallery_theme() {
		check_ajax_referer( 'fg_gallery_themes_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$slug = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		if ( ! FG_Gallery_Theme_Manager::set_active_theme( $slug ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Selected gallery theme could not be found.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		wp_send_json_success(
			array(
				'activeSlug' => FG_Gallery_Theme_Manager::get_active_theme_slug(),
				'message'    => __( 'Gallery theme activated.', 'admiror-folder-gallery' ),
			)
		);
	}

	public function ajax_save_gallery_theme_settings() {
		check_ajax_referer( 'fg_gallery_themes_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$slug   = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		$themes = FG_Gallery_Theme_Manager::get_available_themes();

		if ( '' === $slug || ! isset( $themes[ $slug ] ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Selected gallery theme could not be found.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		$raw_settings = array();
		if ( isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Keys and scalar values are sanitized inside the loop.
			foreach ( wp_unslash( $_POST['settings'] ) as $set_key => $set_val ) {
				$clean_key = sanitize_key( (string) $set_key );
				if ( '' !== $clean_key ) {
					$raw_settings[ $clean_key ] = is_scalar( $set_val ) ? sanitize_text_field( (string) $set_val ) : '';
				}
			}
		}

		$saved = FG_Gallery_Theme_Manager::update_theme_settings( $slug, $raw_settings );

		wp_send_json_success(
			array(
				'slug'     => $slug,
				'settings' => $saved,
				'message'  => __( 'Theme settings saved.', 'admiror-folder-gallery' ),
			)
		);
	}

	public function ajax_install_gallery_theme_zip() {
		if ( ! check_ajax_referer( 'fg_gallery_themes_nonce', 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Security check failed. Refresh the page and try again.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File upload fields are checked/sanitized below.
		$zip_data = isset( $_FILES['theme_zip'] ) ? $_FILES['theme_zip'] : null;

		if ( ! is_array( $zip_data ) ) {
			wp_send_json_error(
				array( 'message' => __( 'No ZIP file received.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		$error_code = isset( $zip_data['error'] ) ? (int) $zip_data['error'] : UPLOAD_ERR_NO_FILE;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary file path must remain un-sanitized.
		$tmp_name   = isset( $zip_data['tmp_name'] ) ? wp_unslash( $zip_data['tmp_name'] ) : '';
		$file_name  = isset( $zip_data['name'] ) ? sanitize_text_field( wp_unslash( $zip_data['name'] ) ) : '';

		if ( UPLOAD_ERR_OK !== $error_code || '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Upload failed or file is invalid.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		$ext = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );
		if ( 'zip' !== $ext ) {
			wp_send_json_error(
				array( 'message' => __( 'Only .zip archives are allowed.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		$result = FG_Gallery_Theme_Manager::install_theme_from_zip( $tmp_name );
		if ( empty( $result['ok'] ) ) {
			wp_send_json_error(
				array(
					'message' => isset( $result['error'] ) ? $result['error'] : __( 'Could not install gallery theme.', 'admiror-folder-gallery' ),
				),
				400
			);
		}

		wp_send_json_success(
			array(
				'slug'    => isset( $result['slug'] ) ? $result['slug'] : '',
				'message' => __( 'Gallery theme installed.', 'admiror-folder-gallery' ),
			)
		);
	}

	public function ajax_delete_gallery_theme() {
		check_ajax_referer( 'fg_gallery_themes_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$slug   = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		$result = FG_Gallery_Theme_Manager::delete_theme( $slug );

		if ( empty( $result['ok'] ) ) {
			wp_send_json_error(
				array(
					'message' => isset( $result['error'] ) ? $result['error'] : __( 'Could not delete gallery theme.', 'admiror-folder-gallery' ),
				),
				400
			);
		}

		wp_send_json_success(
			array(
				'slug'    => $slug,
				'message' => __( 'Gallery theme deleted.', 'admiror-folder-gallery' ),
			)
		);
	}

	public function handle_activate_gallery_theme() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, 'fg_activate_gallery_theme_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$theme_slug    = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		$redirect_base = admin_url( 'admin.php?page=folder-gallery-themes' );

		if ( ! FG_Gallery_Theme_Manager::set_active_theme( $theme_slug ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'fg_message' => 'invalid_theme',
					),
					$redirect_base
				)
			);
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'theme'      => $theme_slug,
					'fg_message' => 'theme_activated',
				),
				$redirect_base
			)
		);
		exit;
	}

	public function handle_save_gallery_theme_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		$slug  = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, 'fg_save_gallery_theme_settings_' . $slug ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$themes        = FG_Gallery_Theme_Manager::get_available_themes();
		$redirect_base = admin_url( 'admin.php?page=folder-gallery-themes' );

		if ( '' === $slug || ! isset( $themes[ $slug ] ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'fg_message' => 'invalid_theme',
					),
					$redirect_base
				)
			);
			exit;
		}

		$clean_post = array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Keys and scalar values are sanitized inside the loop.
		foreach ( wp_unslash( $_POST ) as $key => $val ) {
			$clean_key = sanitize_key( (string) $key );
			if ( '' === $clean_key || in_array( $clean_key, array( 'action', 'theme', '_wpnonce', '_wp_http_referer' ), true ) ) {
				continue;
			}
			$clean_post[ $clean_key ] = is_scalar( $val ) ? sanitize_text_field( (string) $val ) : '';
		}

		FG_Gallery_Theme_Manager::update_theme_settings( $slug, $clean_post );

		wp_safe_redirect(
			add_query_arg(
				array(
					'theme'      => $slug,
					'fg_message' => 'theme_settings_saved',
				),
				$redirect_base
			)
		);
		exit;
	}

	public function handle_install_gallery_theme_zip() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, 'fg_install_gallery_theme_zip_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$redirect_base = admin_url( 'admin.php?page=folder-gallery-themes' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary file path must remain un-sanitized.
		$tmp_name      = isset( $_FILES['theme_zip']['tmp_name'] ) ? wp_unslash( $_FILES['theme_zip']['tmp_name'] ) : '';

		if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'fg_message' => 'install_error',
					),
					$redirect_base
				)
			);
			exit;
		}

		$result = FG_Gallery_Theme_Manager::install_theme_from_zip( $tmp_name );
		if ( empty( $result['ok'] ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'fg_message' => 'install_error',
					),
					$redirect_base
				)
			);
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'theme'      => isset( $result['slug'] ) ? $result['slug'] : '',
					'fg_message' => 'theme_installed',
				),
				$redirect_base
			)
		);
		exit;
	}

	public function handle_delete_gallery_theme() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		$slug  = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, 'fg_delete_gallery_theme_' . $slug ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$redirect_base = admin_url( 'admin.php?page=folder-gallery-themes' );
		$result        = FG_Gallery_Theme_Manager::delete_theme( $slug );

		if ( empty( $result['ok'] ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'theme'      => $slug,
						'fg_message' => 'delete_error',
					),
					$redirect_base
				)
			);
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'fg_message' => 'theme_deleted',
				),
				$redirect_base
			)
		);
		exit;
	}

	/* =========================================================================
	 * Lightbox Themes Handlers (AJAX + admin-post fallbacks)
	 * ========================================================================= */

	public function ajax_activate_lightbox_theme() {
		check_ajax_referer( 'fg_lightbox_themes_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$slug = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		if ( ! FG_Lightbox_Theme_Manager::set_active_theme( $slug ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Selected lightbox theme could not be found.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		wp_send_json_success(
			array(
				'activeSlug' => FG_Lightbox_Theme_Manager::get_active_theme_slug(),
				'message'    => __( 'Lightbox theme activated.', 'admiror-folder-gallery' ),
			)
		);
	}

	public function ajax_save_lightbox_theme_settings() {
		check_ajax_referer( 'fg_lightbox_themes_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$slug   = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		$themes = FG_Lightbox_Theme_Manager::get_available_themes();

		if ( '' === $slug || ! isset( $themes[ $slug ] ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Selected lightbox theme could not be found.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		$raw_settings = array();
		if ( isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Keys and scalar values are sanitized inside the loop.
			foreach ( wp_unslash( $_POST['settings'] ) as $set_key => $set_val ) {
				$clean_key = sanitize_key( (string) $set_key );
				if ( '' !== $clean_key ) {
					$raw_settings[ $clean_key ] = is_scalar( $set_val ) ? sanitize_text_field( (string) $set_val ) : '';
				}
			}
		}

		$saved = FG_Lightbox_Theme_Manager::update_theme_settings( $slug, $raw_settings );

		wp_send_json_success(
			array(
				'slug'     => $slug,
				'settings' => $saved,
				'message'  => __( 'Lightbox theme settings saved.', 'admiror-folder-gallery' ),
			)
		);
	}

	public function ajax_install_lightbox_theme_zip() {
		if ( ! check_ajax_referer( 'fg_lightbox_themes_nonce', 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Security check failed. Refresh the page and try again.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File upload fields are checked/sanitized below.
		$zip_data = isset( $_FILES['theme_zip'] ) ? $_FILES['theme_zip'] : null;

		if ( ! is_array( $zip_data ) ) {
			wp_send_json_error(
				array( 'message' => __( 'No ZIP file received.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		$error_code = isset( $zip_data['error'] ) ? (int) $zip_data['error'] : UPLOAD_ERR_NO_FILE;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary file path must remain un-sanitized.
		$tmp_name   = isset( $zip_data['tmp_name'] ) ? wp_unslash( $zip_data['tmp_name'] ) : '';
		$file_name  = isset( $zip_data['name'] ) ? sanitize_text_field( wp_unslash( $zip_data['name'] ) ) : '';

		if ( UPLOAD_ERR_OK !== $error_code || '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Upload failed or file is invalid.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		$ext = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );
		if ( 'zip' !== $ext ) {
			wp_send_json_error(
				array( 'message' => __( 'Only .zip archives are allowed.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		$result = FG_Lightbox_Theme_Manager::install_theme_from_zip( $tmp_name );
		if ( empty( $result['ok'] ) ) {
			wp_send_json_error(
				array(
					'message' => isset( $result['error'] ) ? $result['error'] : __( 'Could not install lightbox theme.', 'admiror-folder-gallery' ),
				),
				400
			);
		}

		wp_send_json_success(
			array(
				'slug'    => isset( $result['slug'] ) ? $result['slug'] : '',
				'message' => __( 'Lightbox theme installed.', 'admiror-folder-gallery' ),
			)
		);
	}

	public function ajax_delete_lightbox_theme() {
		check_ajax_referer( 'fg_lightbox_themes_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$slug   = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		$result = FG_Lightbox_Theme_Manager::delete_theme( $slug );

		if ( empty( $result['ok'] ) ) {
			wp_send_json_error(
				array(
					'message' => isset( $result['error'] ) ? $result['error'] : __( 'Could not delete lightbox theme.', 'admiror-folder-gallery' ),
				),
				400
			);
		}

		wp_send_json_success(
			array(
				'slug'    => $slug,
				'message' => __( 'Lightbox theme deleted.', 'admiror-folder-gallery' ),
			)
		);
	}

	public function handle_activate_lightbox_theme() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, 'fg_activate_lightbox_theme_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$theme_slug    = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		$redirect_base = admin_url( 'admin.php?page=folder-gallery-lightbox-themes' );

		if ( ! FG_Lightbox_Theme_Manager::set_active_theme( $theme_slug ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'fg_message' => 'invalid_theme',
					),
					$redirect_base
				)
			);
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'theme'      => $theme_slug,
					'fg_message' => 'theme_activated',
				),
				$redirect_base
			)
		);
		exit;
	}

	public function handle_save_lightbox_theme_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		$slug  = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, 'fg_save_lightbox_theme_settings_' . $slug ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$themes        = FG_Lightbox_Theme_Manager::get_available_themes();
		$redirect_base = admin_url( 'admin.php?page=folder-gallery-lightbox-themes' );

		if ( '' === $slug || ! isset( $themes[ $slug ] ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'fg_message' => 'invalid_theme',
					),
					$redirect_base
				)
			);
			exit;
		}

		$clean_post = array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Keys and scalar values are sanitized inside the loop.
		foreach ( wp_unslash( $_POST ) as $key => $val ) {
			$clean_key = sanitize_key( (string) $key );
			if ( '' === $clean_key || in_array( $clean_key, array( 'action', 'theme', '_wpnonce', '_wp_http_referer' ), true ) ) {
				continue;
			}
			$clean_post[ $clean_key ] = is_scalar( $val ) ? sanitize_text_field( (string) $val ) : '';
		}

		FG_Lightbox_Theme_Manager::update_theme_settings( $slug, $clean_post );

		wp_safe_redirect(
			add_query_arg(
				array(
					'theme'      => $slug,
					'fg_message' => 'theme_settings_saved',
				),
				$redirect_base
			)
		);
		exit;
	}

	public function handle_install_lightbox_theme_zip() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, 'fg_install_lightbox_theme_zip_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$redirect_base = admin_url( 'admin.php?page=folder-gallery-lightbox-themes' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary file path must remain un-sanitized.
		$tmp_name      = isset( $_FILES['theme_zip']['tmp_name'] ) ? wp_unslash( $_FILES['theme_zip']['tmp_name'] ) : '';

		if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'fg_message' => 'install_error',
					),
					$redirect_base
				)
			);
			exit;
		}

		$result = FG_Lightbox_Theme_Manager::install_theme_from_zip( $tmp_name );
		if ( empty( $result['ok'] ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'fg_message' => 'install_error',
					),
					$redirect_base
				)
			);
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'theme'      => isset( $result['slug'] ) ? $result['slug'] : '',
					'fg_message' => 'theme_installed',
				),
				$redirect_base
			)
		);
		exit;
	}

	public function handle_delete_lightbox_theme() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		$slug  = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, 'fg_delete_lightbox_theme_' . $slug ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$redirect_base = admin_url( 'admin.php?page=folder-gallery-lightbox-themes' );
		$result        = FG_Lightbox_Theme_Manager::delete_theme( $slug );

		if ( empty( $result['ok'] ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'theme'      => $slug,
						'fg_message' => 'delete_error',
					),
					$redirect_base
				)
			);
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'fg_message' => 'theme_deleted',
				),
				$redirect_base
			)
		);
		exit;
	}

	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, 'fg_save_settings_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$raw_small  = isset( $_POST['small_height'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['small_height'] ) ) : FG_Image_Sizes::DEFAULT_SMALL_HEIGHT;
		$raw_medium = isset( $_POST['medium_height'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['medium_height'] ) ) : FG_Image_Sizes::DEFAULT_MEDIUM_HEIGHT;
		$raw_max_mp = isset( $_POST['max_image_mp'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['max_image_mp'] ) ) : FG_Image_Sizes::DEFAULT_MAX_IMAGE_MP;

		$small_height  = ( $raw_small >= 50 && $raw_small <= 4000 ) ? $raw_small : FG_Image_Sizes::DEFAULT_SMALL_HEIGHT;
		$medium_height = ( $raw_medium >= 50 && $raw_medium <= 4000 ) ? $raw_medium : FG_Image_Sizes::DEFAULT_MEDIUM_HEIGHT;
		$max_image_mp  = in_array( $raw_max_mp, FG_Image_Sizes::get_allowed_max_mp_options(), true )
			? $raw_max_mp
			: FG_Image_Sizes::DEFAULT_MAX_IMAGE_MP;

		$show_breadcrumb = ! empty( $_POST['show_breadcrumb'] ) ? 1 : 0;
		$show_subfolders = ! empty( $_POST['show_subfolders'] ) ? 1 : 0;

		update_option( FG_Image_Sizes::OPTION_SMALL_HEIGHT, $small_height );
		update_option( FG_Image_Sizes::OPTION_MEDIUM_HEIGHT, $medium_height );
		update_option( FG_Image_Sizes::OPTION_MAX_IMAGE_MP, $max_image_mp );

		if ( class_exists( 'FG_Settings' ) ) {
			FG_Settings::set_show_breadcrumb( (bool) $show_breadcrumb );
			FG_Settings::set_show_subfolders( (bool) $show_subfolders );
		} else {
			update_option( 'fg_show_breadcrumb', $show_breadcrumb );
			update_option( 'fg_show_subfolders', $show_subfolders );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => 'folder-gallery-settings',
					'fg_message' => 'settings_saved',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}