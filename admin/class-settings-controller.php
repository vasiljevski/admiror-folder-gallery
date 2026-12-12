<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Settings_Controller {
	public function init() {
		add_action( 'admin_post_afgp_save_settings', array( $this, 'handle_save_settings' ) );
	}

	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, 'afgp_save_settings_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$raw_small  = isset( $_POST['small_height'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['small_height'] ) ) : AFGP_Image_Sizes::DEFAULT_SMALL_HEIGHT;
		$raw_medium = isset( $_POST['medium_height'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['medium_height'] ) ) : AFGP_Image_Sizes::DEFAULT_MEDIUM_HEIGHT;
		$raw_max_mp = isset( $_POST['max_image_mp'] ) ? (int) sanitize_text_field( wp_unslash( $_POST['max_image_mp'] ) ) : AFGP_Image_Sizes::DEFAULT_MAX_IMAGE_MP;

		$small_height  = ( $raw_small >= 50 && $raw_small <= 4000 ) ? $raw_small : AFGP_Image_Sizes::DEFAULT_SMALL_HEIGHT;
		$medium_height = ( $raw_medium >= 50 && $raw_medium <= 4000 ) ? $raw_medium : AFGP_Image_Sizes::DEFAULT_MEDIUM_HEIGHT;
		$max_image_mp  = in_array( $raw_max_mp, AFGP_Image_Sizes::get_allowed_max_mp_options(), true )
			? $raw_max_mp
			: AFGP_Image_Sizes::DEFAULT_MAX_IMAGE_MP;

		$show_breadcrumb = ! empty( $_POST['show_breadcrumb'] ) ? 1 : 0;
		$show_subfolders = ! empty( $_POST['show_subfolders'] ) ? 1 : 0;

		update_option( AFGP_Image_Sizes::OPTION_SMALL_HEIGHT, $small_height );
		update_option( AFGP_Image_Sizes::OPTION_MEDIUM_HEIGHT, $medium_height );
		update_option( AFGP_Image_Sizes::OPTION_MAX_IMAGE_MP, $max_image_mp );

		if ( class_exists( 'AFGP_Settings' ) ) {
			AFGP_Settings::set_show_breadcrumb( (bool) $show_breadcrumb );
			AFGP_Settings::set_show_subfolders( (bool) $show_subfolders );
		} else {
			update_option( 'afgp_show_breadcrumb', $show_breadcrumb );
			update_option( 'afgp_show_subfolders', $show_subfolders );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => 'afgp-settings',
					'afgp_message' => 'settings_saved',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
