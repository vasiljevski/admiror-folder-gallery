<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Settings {

	const OPTION_SHOW_BREADCRUMB = 'afgp_show_breadcrumb';
	const OPTION_SHOW_SUBFOLDERS = 'afgp_show_subfolders';

	/**
	 * Whether breadcrumbs are shown by default on the frontend.
	 *
	 * @return bool
	 */
	public static function get_show_breadcrumb() {
		$raw = get_option( self::OPTION_SHOW_BREADCRUMB, 1 );
		return (bool) self::parse_bool_flag( $raw, true );
	}

	/**
	 * Persist the default breadcrumb visibility option.
	 *
	 * @param bool $show Whether to show breadcrumbs by default.
	 * @return bool
	 */
	public static function set_show_breadcrumb( $show ) {
		return update_option( self::OPTION_SHOW_BREADCRUMB, $show ? 1 : 0 );
	}

	/**
	 * Whether subfolders are shown by default on the frontend.
	 *
	 * @return bool
	 */
	public static function get_show_subfolders() {
		$raw = get_option( self::OPTION_SHOW_SUBFOLDERS, 1 );
		return (bool) self::parse_bool_flag( $raw, true );
	}

	/**
	 * Persist the default subfolder visibility option.
	 *
	 * @param bool $show Whether to show subfolders by default.
	 * @return bool
	 */
	public static function set_show_subfolders( $show ) {
		return update_option( self::OPTION_SHOW_SUBFOLDERS, $show ? 1 : 0 );
	}

	/**
	 * Parse a boolean flag from shortcode or option values.
	 * Accepts true/false, 1/0, yes/no, on/off (case-insensitive).
	 * Returns $default when empty or unrecognized.
	 *
	 * @param mixed $value   Raw input value.
	 * @param bool  $default Fallback boolean when value is empty or invalid.
	 * @return bool
	 */
	public static function parse_bool_flag( $value, $default = true ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_int( $value ) ) {
			return 0 !== $value;
		}
		if ( ! is_scalar( $value ) ) {
			return (bool) $default;
		}

		$normalized = strtolower( trim( (string) $value ) );
		if ( '' === $normalized ) {
			return (bool) $default;
		}

		if ( in_array( $normalized, array( 'true', '1', 'yes', 'on' ), true ) ) {
			return true;
		}

		if ( in_array( $normalized, array( 'false', '0', 'no', 'off' ), true ) ) {
			return false;
		}

		return (bool) $default;
	}
}