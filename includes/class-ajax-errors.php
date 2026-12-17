<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AFGP_Ajax_Errors {
	public static function send( WP_Error $error ) {
		$code = $error->get_error_code();
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( '[Admiror Folder Gallery] ' . sanitize_key( $code ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only logging of a sanitized error code.
		}
		wp_send_json_error(
			array(
				'code'    => $code,
				'message' => $error->get_error_message(),
			),
			400
		);
	}
}
