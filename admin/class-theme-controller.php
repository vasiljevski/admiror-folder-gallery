<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Theme_Controller {
	public function init() {
		add_action( 'wp_ajax_afgp_activate_gallery_theme', array( $this, 'ajax_activate_gallery_theme' ) );
		add_action( 'wp_ajax_afgp_save_gallery_theme_settings', array( $this, 'ajax_save_gallery_theme_settings' ) );
		add_action( 'admin_post_afgp_activate_gallery_theme', array( $this, 'handle_activate_gallery_theme' ) );
		add_action( 'admin_post_afgp_save_gallery_theme_settings', array( $this, 'handle_save_gallery_theme_settings' ) );
		add_action( 'wp_ajax_afgp_activate_lightbox_theme', array( $this, 'ajax_activate_lightbox_theme' ) );
		add_action( 'wp_ajax_afgp_save_lightbox_theme_settings', array( $this, 'ajax_save_lightbox_theme_settings' ) );
		add_action( 'admin_post_afgp_activate_lightbox_theme', array( $this, 'handle_activate_lightbox_theme' ) );
		add_action( 'admin_post_afgp_save_lightbox_theme_settings', array( $this, 'handle_save_lightbox_theme_settings' ) );
	}

	/* =========================================================================
	 * Shared Theme AJAX & POST Helpers
	 * ========================================================================= */

	private function handle_ajax_theme_activate( $nonce_action, $manager_class, $error_msg, $success_msg ) {
		check_ajax_referer( $nonce_action, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$slug = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		if ( ! call_user_func( array( $manager_class, 'set_active_theme' ), $slug ) ) {
			wp_send_json_error( array( 'message' => $error_msg ), 400 );
		}

		wp_send_json_success(
			array(
				'activeSlug' => call_user_func( array( $manager_class, 'get_active_theme_slug' ) ),
				'message'    => $success_msg,
			)
		);
	}

	private function handle_ajax_theme_save_settings( $nonce_action, $manager_class, $not_found_msg, $saved_msg ) {
		check_ajax_referer( $nonce_action, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$slug   = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		$themes = call_user_func( array( $manager_class, 'get_available_themes' ) );

		if ( '' === $slug || ! isset( $themes[ $slug ] ) ) {
			wp_send_json_error( array( 'message' => $not_found_msg ), 400 );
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

		$saved = call_user_func( array( $manager_class, 'update_theme_settings' ), $slug, $raw_settings );

		wp_send_json_success(
			array(
				'slug'     => $slug,
				'settings' => $saved,
				'message'  => $saved_msg,
			)
		);
	}

	private function handle_post_theme_activate( $nonce_action, $manager_class, $page_slug ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, $nonce_action ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$theme_slug    = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		$redirect_base = admin_url( 'admin.php?page=' . $page_slug );

		if ( ! call_user_func( array( $manager_class, 'set_active_theme' ), $theme_slug ) ) {
			wp_safe_redirect( add_query_arg( array( 'afgp_message' => 'invalid_theme' ), $redirect_base ) );
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'theme'      => $theme_slug,
					'afgp_message' => 'theme_activated',
				),
				$redirect_base
			)
		);
		exit;
	}

	private function handle_post_theme_save_settings( $nonce_prefix, $manager_class, $page_slug ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		$slug  = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, $nonce_prefix . $slug ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$themes        = call_user_func( array( $manager_class, 'get_available_themes' ) );
		$redirect_base = admin_url( 'admin.php?page=' . $page_slug );

		if ( '' === $slug || ! isset( $themes[ $slug ] ) ) {
			wp_safe_redirect( add_query_arg( array( 'afgp_message' => 'invalid_theme' ), $redirect_base ) );
			exit;
		}

		$raw_settings = array();
		if ( isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Keys and scalar values are sanitized inside the loop.
			foreach ( wp_unslash( $_POST['settings'] ) as $key => $val ) {
				$clean_key = sanitize_key( (string) $key );
				if ( '' !== $clean_key ) {
					$raw_settings[ $clean_key ] = is_scalar( $val ) ? sanitize_text_field( (string) $val ) : '';
				}
			}
		}

		call_user_func( array( $manager_class, 'update_theme_settings' ), $slug, $raw_settings );

		wp_safe_redirect(
			add_query_arg(
				array(
					'theme'      => $slug,
					'afgp_message' => 'theme_settings_saved',
				),
				$redirect_base
			)
		);
		exit;
	}

	/* =========================================================================
	 * Gallery Themes Handlers (AJAX + admin-post fallbacks)
	 * ========================================================================= */

	public function ajax_activate_gallery_theme() {
		$this->handle_ajax_theme_activate(
			'afgp_gallery_themes_nonce',
			'AFGP_Gallery_Theme_Manager',
			__( 'Selected gallery theme could not be found.', 'admiror-folder-gallery' ),
			__( 'Gallery theme activated.', 'admiror-folder-gallery' )
		);
	}

	public function ajax_save_gallery_theme_settings() {
		$this->handle_ajax_theme_save_settings(
			'afgp_gallery_themes_nonce',
			'AFGP_Gallery_Theme_Manager',
			__( 'Selected gallery theme could not be found.', 'admiror-folder-gallery' ),
			__( 'Theme settings saved.', 'admiror-folder-gallery' )
		);
	}

	public function handle_activate_gallery_theme() {
		$this->handle_post_theme_activate(
			'afgp_activate_gallery_theme_nonce',
			'AFGP_Gallery_Theme_Manager',
			'afgp-themes'
		);
	}

	public function handle_save_gallery_theme_settings() {
		$this->handle_post_theme_save_settings(
			'afgp_save_gallery_theme_settings_',
			'AFGP_Gallery_Theme_Manager',
			'afgp-themes'
		);
	}

	/* =========================================================================
	 * Lightbox Themes Handlers (AJAX + admin-post fallbacks)
	 * ========================================================================= */

	public function ajax_activate_lightbox_theme() {
		$this->handle_ajax_theme_activate(
			'afgp_lightbox_themes_nonce',
			'AFGP_Lightbox_Theme_Manager',
			__( 'Selected lightbox theme could not be found.', 'admiror-folder-gallery' ),
			__( 'Lightbox theme activated.', 'admiror-folder-gallery' )
		);
	}

	public function ajax_save_lightbox_theme_settings() {
		$this->handle_ajax_theme_save_settings(
			'afgp_lightbox_themes_nonce',
			'AFGP_Lightbox_Theme_Manager',
			__( 'Selected lightbox theme could not be found.', 'admiror-folder-gallery' ),
			__( 'Lightbox theme settings saved.', 'admiror-folder-gallery' )
		);
	}

	public function handle_activate_lightbox_theme() {
		$this->handle_post_theme_activate(
			'afgp_activate_lightbox_theme_nonce',
			'AFGP_Lightbox_Theme_Manager',
			'afgp-lightbox-themes'
		);
	}

	public function handle_save_lightbox_theme_settings() {
		$this->handle_post_theme_save_settings(
			'afgp_save_lightbox_theme_settings_',
			'AFGP_Lightbox_Theme_Manager',
			'afgp-lightbox-themes'
		);
	}
}
