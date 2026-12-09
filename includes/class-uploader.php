<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Uploader {

	public function init() {
		add_action( 'wp_ajax_afgp_upload_images', array( $this, 'ajax_upload_images' ) );
		add_action( 'wp_ajax_afgp_upload_zip', array( $this, 'ajax_upload_zip' ) );
	}

	public function ajax_upload_images() {
		if ( ! check_ajax_referer( 'afgp_scan_folder_nonce', 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Security check failed (invalid or expired nonce). Refresh the page and try again.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Upload array structure is validated and fields are sanitized per item below.
		$files_data = isset( $_FILES['images'] ) ? $_FILES['images'] : null;

		if ( ! is_array( $files_data ) || empty( $files_data['name'] ) || ! is_array( $files_data['name'] ) ) {
			wp_send_json_error(
				array( 'message' => __( 'No image files received.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		$normalized_files = array();
		$file_count       = count( $files_data['name'] );

		for ( $i = 0; $i < $file_count; $i++ ) {
			$normalized_files[] = array(
				'name'     => isset( $files_data['name'][ $i ] ) ? sanitize_file_name( wp_unslash( $files_data['name'][ $i ] ) ) : '',
				'type'     => isset( $files_data['type'][ $i ] ) ? sanitize_text_field( wp_unslash( $files_data['type'][ $i ] ) ) : '',
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Do not wp_unslash() Windows tmp_name paths before is_uploaded_file()/wp_handle_upload().
				'tmp_name' => isset( $files_data['tmp_name'][ $i ] ) ? (string) $files_data['tmp_name'][ $i ] : '',
				'error'    => isset( $files_data['error'][ $i ] ) ? (int) $files_data['error'][ $i ] : UPLOAD_ERR_NO_FILE,
				'size'     => isset( $files_data['size'][ $i ] ) ? (int) $files_data['size'][ $i ] : 0,
			);
		}

		$target_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$result      = AFGP_Scanner::upload_images( $target_path, $normalized_files );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() ),
				400
			);
		}

		wp_send_json_success( $result );
	}

	public function ajax_upload_zip() {
		if ( ! check_ajax_referer( 'afgp_scan_folder_nonce', 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Security check failed (invalid or expired nonce). Refresh the page and try again.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Permission denied.', 'admiror-folder-gallery' ) ),
				403
			);
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Upload fields are sanitized/handled below.
		$zip_data = isset( $_FILES['zip_file'] ) ? $_FILES['zip_file'] : null;

		if ( ! is_array( $zip_data ) ) {
			wp_send_json_error(
				array( 'message' => __( 'No ZIP file received.', 'admiror-folder-gallery' ) ),
				400
			);
		}

		$file = array(
			'name'     => isset( $zip_data['name'] ) ? sanitize_file_name( wp_unslash( $zip_data['name'] ) ) : '',
			'type'     => isset( $zip_data['type'] ) ? sanitize_text_field( wp_unslash( $zip_data['type'] ) ) : '',
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Temporary file path must remain un-sanitized.
			'tmp_name' => isset( $zip_data['tmp_name'] ) ? (string) $zip_data['tmp_name'] : '',
			'error'    => isset( $zip_data['error'] ) ? (int) $zip_data['error'] : UPLOAD_ERR_NO_FILE,
			'size'     => isset( $zip_data['size'] ) ? (int) $zip_data['size'] : 0,
		);

		$target_path = isset( $_POST['path'] ) ? sanitize_text_field( wp_unslash( $_POST['path'] ) ) : '';
		$result      = AFGP_Scanner::upload_zip( $target_path, $file );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() ),
				400
			);
		}

		wp_send_json_success( $result );
	}
}