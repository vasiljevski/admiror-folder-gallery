<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Plugin {

	public function run() {
		$this->load_dependencies();

		AFGP_Storage::ensure_base_dir_exists();
		AFGP_Gallery_Theme_Manager::sync_bundled_themes( true );
		AFGP_Lightbox_Theme_Manager::sync_bundled_themes( true );

		if ( is_admin() ) {
			$admin_menu = new AFGP_Admin_Menu();
			$admin_menu->init();
			( new AFGP_Gallery_Controller() )->init();
			( new AFGP_Theme_Controller() )->init();
			( new AFGP_Settings_Controller() )->init();
			
			$uploader = new AFGP_Uploader();
			$uploader->init();
		}

		$frontend_shortcode = new AFGP_Frontend_Shortcode();
		$frontend_shortcode->init();
	}

	private function load_dependencies() {
		require_once AFGP_PATH . 'includes/class-image-formats.php';
		require_once AFGP_PATH . 'includes/class-storage.php';
		require_once AFGP_PATH . 'includes/class-zip-importer.php';
		require_once AFGP_PATH . 'includes/class-folder-scanner.php';
		require_once AFGP_PATH . 'includes/class-folder-manifest.php';
		require_once AFGP_PATH . 'includes/class-image-sizes.php';
		require_once AFGP_PATH . 'includes/class-theme-workspace-helper.php';
		require_once AFGP_PATH . 'includes/trait-theme-operations.php';
		require_once AFGP_PATH . 'includes/class-gallery-theme-manager.php';
		require_once AFGP_PATH . 'includes/class-lightbox-theme-manager.php';
		require_once AFGP_PATH . 'includes/class-settings.php';
		require_once AFGP_PATH . 'includes/class-frontend-shortcode.php';
		require_once AFGP_PATH . 'includes/class-ajax-errors.php';
		require_once AFGP_PATH . 'includes/class-uploader.php';
		require_once AFGP_PATH . 'admin/class-gallery-controller.php';
		require_once AFGP_PATH . 'admin/class-theme-controller.php';
		require_once AFGP_PATH . 'admin/class-settings-controller.php';
		require_once AFGP_PATH . 'admin/class-admin-menu.php';
	}
}
