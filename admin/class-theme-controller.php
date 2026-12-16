<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Theme_Controller {
	public function init() {
		add_action( 'wp_ajax_afgp_activate_gallery_theme', array( $this, 'ajax_activate_gallery_theme' ) );
		add_action( 'wp_ajax_afgp_save_gallery_theme_settings', array( $this, 'ajax_save_gallery_theme_settings' ) );
		add_action( 'wp_ajax_afgp_install_gallery_theme_zip', array( $this, 'ajax_install_gallery_theme_zip' ) );
		add_action( 'wp_ajax_afgp_delete_gallery_theme', array( $this, 'ajax_delete_gallery_theme' ) );
		add_action( 'admin_post_afgp_activate_gallery_theme', array( $this, 'handle_activate_gallery_theme' ) );
		add_action( 'admin_post_afgp_save_gallery_theme_settings', array( $this, 'handle_save_gallery_theme_settings' ) );
		add_action( 'admin_post_afgp_install_gallery_theme_zip', array( $this, 'handle_install_gallery_theme_zip' ) );
		add_action( 'admin_post_afgp_delete_gallery_theme', array( $this, 'handle_delete_gallery_theme' ) );
		add_action( 'wp_ajax_afgp_activate_lightbox_theme', array( $this, 'ajax_activate_lightbox_theme' ) );
		add_action( 'wp_ajax_afgp_save_lightbox_theme_settings', array( $this, 'ajax_save_lightbox_theme_settings' ) );
		add_action( 'wp_ajax_afgp_install_lightbox_theme_zip', array( $this, 'ajax_install_lightbox_theme_zip' ) );
		add_action( 'wp_ajax_afgp_delete_lightbox_theme', array( $this, 'ajax_delete_lightbox_theme' ) );
		add_action( 'admin_post_afgp_activate_lightbox_theme', array( $this, 'handle_activate_lightbox_theme' ) );
		add_action( 'admin_post_afgp_save_lightbox_theme_settings', array( $this, 'handle_save_lightbox_theme_settings' ) );
		add_action( 'admin_post_afgp_install_lightbox_theme_zip', array( $this, 'handle_install_lightbox_theme_zip' ) );
		add_action( 'admin_post_afgp_delete_lightbox_theme', array( $this, 'handle_delete_lightbox_theme' ) );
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

	private function handle_ajax_theme_install_zip( $nonce_action, $manager_class, $install_err_msg, $installed_msg ) {
		if ( ! check_ajax_referer( $nonce_action, 'nonce', false ) ) {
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
		$tmp_name   = isset( $zip_data['tmp_name'] ) ? (string) $zip_data['tmp_name'] : '';
		$file_name  = isset( $zip_data['name'] ) ? sanitize_file_name( wp_unslash( $zip_data['name'] ) ) : '';
		$file_size  = isset( $zip_data['size'] ) ? (int) $zip_data['size'] : 0;

		if ( UPLOAD_ERR_OK !== $error_code || '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Upload failed or file is invalid.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		$max_bytes = (int) wp_max_upload_size();
		$real_size = $file_size > 0 ? $file_size : (int) @filesize( $tmp_name ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( $max_bytes > 0 && $real_size > $max_bytes ) {
			wp_send_json_error(
				array(
					'message' => sprintf(
						/* translators: 1: file name, 2: formatted maximum upload size */
						__( 'The file "%1$s" exceeds the maximum allowed upload size of %2$s.', 'admiror-folder-gallery' ),
						$file_name,
						size_format( $max_bytes )
					),
				),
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

		$result = call_user_func( array( $manager_class, 'install_theme_from_zip' ), $tmp_name );
		if ( empty( $result['ok'] ) ) {
			wp_send_json_error(
				array(
					'message' => isset( $result['error'] ) ? $result['error'] : $install_err_msg,
				),
				400
			);
		}

		wp_send_json_success(
			array(
				'slug'    => isset( $result['slug'] ) ? $result['slug'] : '',
				'message' => $installed_msg,
			)
		);
	}

	private function handle_ajax_theme_delete( $nonce_action, $manager_class, $delete_err_msg, $deleted_msg ) {
		check_ajax_referer( $nonce_action, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		$slug   = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		$result = call_user_func( array( $manager_class, 'delete_theme' ), $slug );

		if ( empty( $result['ok'] ) ) {
			wp_send_json_error(
				array(
					'message' => isset( $result['error'] ) ? $result['error'] : $delete_err_msg,
				),
				400
			);
		}

		wp_send_json_success(
			array(
				'slug'    => $slug,
				'message' => $deleted_msg,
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

	private function handle_post_theme_install_zip( $nonce_action, $manager_class, $page_slug ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, $nonce_action ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$redirect_base = admin_url( 'admin.php?page=' . $page_slug );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary file path must remain un-sanitized.
		$tmp_name  = isset( $_FILES['theme_zip']['tmp_name'] ) ? (string) $_FILES['theme_zip']['tmp_name'] : '';
		$file_name = isset( $_FILES['theme_zip']['name'] ) ? sanitize_file_name( wp_unslash( (string) $_FILES['theme_zip']['name'] ) ) : '';
		$ext       = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );

		if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) || 'zip' !== $ext ) {
			wp_safe_redirect( add_query_arg( array( 'afgp_message' => 'install_error' ), $redirect_base ) );
			exit;
		}

		$result = call_user_func( array( $manager_class, 'install_theme_from_zip' ), $tmp_name );
		if ( empty( $result['ok'] ) ) {
			wp_safe_redirect( add_query_arg( array( 'afgp_message' => 'install_error' ), $redirect_base ) );
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'theme'        => isset( $result['slug'] ) ? $result['slug'] : '',
					'afgp_message' => 'theme_installed',
				),
				$redirect_base
			)
		);
		exit;
	}

	private function handle_post_theme_delete( $nonce_prefix, $manager_class, $page_slug ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'admiror-folder-gallery' ), 403 );
		}

		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		$slug  = isset( $_POST['theme'] ) ? sanitize_key( wp_unslash( $_POST['theme'] ) ) : '';
		if ( '' === $nonce || false === wp_verify_nonce( $nonce, $nonce_prefix . $slug ) ) {
			wp_die( esc_html__( 'Security check failed.', 'admiror-folder-gallery' ), 403 );
		}

		$redirect_base = admin_url( 'admin.php?page=' . $page_slug );
		$result        = call_user_func( array( $manager_class, 'delete_theme' ), $slug );

		if ( empty( $result['ok'] ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'theme'      => $slug,
						'afgp_message' => 'delete_error',
					),
					$redirect_base
				)
			);
			exit;
		}

		wp_safe_redirect( add_query_arg( array( 'afgp_message' => 'theme_deleted' ), $redirect_base ) );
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

	public function ajax_install_gallery_theme_zip() {
		$this->handle_ajax_theme_install_zip(
			'afgp_gallery_themes_nonce',
			'AFGP_Gallery_Theme_Manager',
			__( 'Could not install gallery theme.', 'admiror-folder-gallery' ),
			__( 'Gallery theme installed.', 'admiror-folder-gallery' )
		);
	}

	public function ajax_delete_gallery_theme() {
		$this->handle_ajax_theme_delete(
			'afgp_gallery_themes_nonce',
			'AFGP_Gallery_Theme_Manager',
			__( 'Could not delete gallery theme.', 'admiror-folder-gallery' ),
			__( 'Gallery theme deleted.', 'admiror-folder-gallery' )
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

	public function handle_install_gallery_theme_zip() {
		$this->handle_post_theme_install_zip(
			'afgp_install_gallery_theme_zip_nonce',
			'AFGP_Gallery_Theme_Manager',
			'afgp-themes'
		);
	}

	public function handle_delete_gallery_theme() {
		$this->handle_post_theme_delete(
			'afgp_delete_gallery_theme_',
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

	public function ajax_install_lightbox_theme_zip() {
		$this->handle_ajax_theme_install_zip(
			'afgp_lightbox_themes_nonce',
			'AFGP_Lightbox_Theme_Manager',
			__( 'Could not install lightbox theme.', 'admiror-folder-gallery' ),
			__( 'Lightbox theme installed.', 'admiror-folder-gallery' )
		);
	}

	public function ajax_delete_lightbox_theme() {
		$this->handle_ajax_theme_delete(
			'afgp_lightbox_themes_nonce',
			'AFGP_Lightbox_Theme_Manager',
			__( 'Could not delete lightbox theme.', 'admiror-folder-gallery' ),
			__( 'Lightbox theme deleted.', 'admiror-folder-gallery' )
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

	public function handle_install_lightbox_theme_zip() {
		$this->handle_post_theme_install_zip(
			'afgp_install_lightbox_theme_zip_nonce',
			'AFGP_Lightbox_Theme_Manager',
			'afgp-lightbox-themes'
		);
	}

	public function handle_delete_lightbox_theme() {
		$this->handle_post_theme_delete(
			'afgp_delete_lightbox_theme_',
			'AFGP_Lightbox_Theme_Manager',
			'afgp-lightbox-themes'
		);
	}
}
