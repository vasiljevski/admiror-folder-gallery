<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Admin_Menu {

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	private function enqueue_base_admin_assets() {
		wp_enqueue_style(
			'afgp-admin',
			AFGP_URL . 'admin/assets/css/admin.css',
			array(),
			AFGP_VERSION
		);

		wp_register_script( 'afgp-shared', AFGP_URL . 'admin/assets/js/shared.js', array(), AFGP_VERSION, true );
		foreach ( array( 'gallery', 'themes' ) as $module ) {
			wp_register_script( 'afgp-' . $module, AFGP_URL . 'admin/assets/js/' . $module . '.js', array( 'afgp-shared' ), AFGP_VERSION, true );
		}
		wp_enqueue_script(
			'afgp-admin',
			AFGP_URL . 'admin/assets/js/admin.js',
			array( 'afgp-gallery', 'afgp-themes' ),
			AFGP_VERSION,
			true
		);
	}

	public function enqueue_assets( $hook_suffix ) {
		if ( false !== strpos( (string) $hook_suffix, '_page_afgp-themes' ) ) {
			$this->enqueue_base_admin_assets();
			$max_upload_bytes = wp_max_upload_size();

			wp_localize_script(
				'afgp-admin',
				'afgpGalleryThemesConfig',
				array(
					'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
					'nonce'          => wp_create_nonce( 'afgp_gallery_themes_nonce' ),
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
						'noSettingsText'  => __( 'This theme does not define configurable settings.', 'admiror-folder-gallery' ),
					),
				)
			);
			return;
		}

		if ( false !== strpos( (string) $hook_suffix, '_page_afgp-lightbox-themes' ) ) {
			$this->enqueue_base_admin_assets();
			$max_upload_bytes = wp_max_upload_size();

			wp_localize_script(
				'afgp-admin',
				'afgpLightboxThemesConfig',
				array(
					'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
					'nonce'          => wp_create_nonce( 'afgp_lightbox_themes_nonce' ),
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
						'noSettingsText'  => __( 'This lightbox theme does not define configurable settings.', 'admiror-folder-gallery' ),
					),
				)
			);
			return;
		}

		if ( false !== strpos( (string) $hook_suffix, '_page_afgp-settings' ) ) {
			$this->enqueue_base_admin_assets();

			wp_localize_script(
				'afgp-admin',
				'afgpSettingsConfig',
				array(
					'i18n' => array(
						'copyShortcode'   => __( 'Copy', 'admiror-folder-gallery' ),
						'copiedShortcode' => __( 'Copied!', 'admiror-folder-gallery' ),
					),
				)
			);
			return;
		}

		if ( 'toplevel_page_admiror-folder-gallery' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script( 'quicktags' );
		$this->enqueue_base_admin_assets();

		$max_upload_bytes = wp_max_upload_size();

		wp_localize_script(
			'afgp-admin',
			'afgpAdminConfig',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'afgp_scan_folder_nonce' ),
				'userId'         => (int) get_current_user_id(),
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
					'sortCustom'      => __( 'Custom', 'admiror-folder-gallery' ),
					'sortNameAsc'     => __( 'Name (A–Z)', 'admiror-folder-gallery' ),
					'sortNameDesc'    => __( 'Name (Z–A)', 'admiror-folder-gallery' ),
					'sortDateDesc'    => __( 'Date (Newest first)', 'admiror-folder-gallery' ),
					'sortDateAsc'     => __( 'Date (Oldest first)', 'admiror-folder-gallery' ),
					/* translators: 1: images count, 2: folders count, 3: skipped files count */
					'zipImportStats'  => __( 'Imported %1$d image(s) and %2$d folder(s). Skipped files: %3$d', 'admiror-folder-gallery' ),
				),
			)
		);
	}

	public function register_menus() {
		$icon_path = trailingslashit( AFGP_PATH ) . 'admin/assets/images/menu-icon.svg';
		$menu_icon = 'dashicons-format-gallery';

		if ( is_readable( $icon_path ) ) {
			$svg_raw = file_get_contents( $icon_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( is_string( $svg_raw ) && '' !== trim( $svg_raw ) ) {
				$menu_icon = 'data:image/svg+xml;base64,' . base64_encode( trim( $svg_raw ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			}
		}

		add_menu_page(
			__( 'Admiror Folder Gallery', 'admiror-folder-gallery' ),
			__( 'Admiror Folder Gallery', 'admiror-folder-gallery' ),
			'manage_options',
			'admiror-folder-gallery',
			array( $this, 'render_galleries_page' ),
			$menu_icon,
			81.9
		);

		add_submenu_page(
			'admiror-folder-gallery',
			__( 'Galleries', 'admiror-folder-gallery' ),
			__( 'Galleries', 'admiror-folder-gallery' ),
			'manage_options',
			'admiror-folder-gallery',
			array( $this, 'render_galleries_page' )
		);

		$gallery_themes_count  = class_exists( 'AFGP_Gallery_Theme_Manager' )
			? count( AFGP_Gallery_Theme_Manager::get_available_themes() )
			: 0;
		$lightbox_themes_count = class_exists( 'AFGP_Lightbox_Theme_Manager' )
			? count( AFGP_Lightbox_Theme_Manager::get_available_themes() )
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
			'admiror-folder-gallery',
			__( 'Gallery Themes', 'admiror-folder-gallery' ),
			$gallery_menu_title,
			'manage_options',
			'afgp-themes',
			array( $this, 'render_gallery_themes_page' )
		);

		add_submenu_page(
			'admiror-folder-gallery',
			__( 'Lightbox Themes', 'admiror-folder-gallery' ),
			$lightbox_menu_title,
			'manage_options',
			'afgp-lightbox-themes',
			array( $this, 'render_lightbox_themes_page' )
		);

		add_submenu_page(
			'admiror-folder-gallery',
			__( 'Settings', 'admiror-folder-gallery' ),
			__( 'Settings', 'admiror-folder-gallery' ),
			'manage_options',
			'afgp-settings',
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
			static function ( $__afgp_view_file, $__afgp_view_data ) {
				extract( $__afgp_view_data, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
				require $__afgp_view_file;
			},
			$view_file,
			$view_data
		);
	}

	public function render_galleries_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$storage_status = AFGP_Storage::ensure_base_dir_exists();
		$scan_result    = is_wp_error( $storage_status )
			? $storage_status
			: AFGP_Scanner::scan( '' );

		$this->render_view(
			AFGP_PATH . 'admin/views/page-galleries.php',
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

		$themes        = AFGP_Gallery_Theme_Manager::get_available_themes();
		$active_slug   = AFGP_Gallery_Theme_Manager::get_active_theme_slug();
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
			AFGP_PATH . 'admin/views/page-gallery-themes.php',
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

		$themes        = AFGP_Lightbox_Theme_Manager::get_available_themes();
		$active_slug   = AFGP_Lightbox_Theme_Manager::get_active_theme_slug();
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
			AFGP_PATH . 'admin/views/page-lightbox-themes.php',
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
		$this->render_view( AFGP_PATH . 'admin/views/page-settings.php' );
	}

}
