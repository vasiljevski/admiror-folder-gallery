<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait AFGP_Theme_Operations {
	/**
	 * Per-request cache of discovered themes.
	 *
	 * @var array<string, array>|null
	 */
	private static $themes_cache = null;

	/**
	 * Clear per-request discovered themes cache.
	 *
	 * @return void
	 */
	public static function clear_cache() {
		self::$themes_cache = null;
	}

	/**
	 * Discover all installed themes.
	 *
	 * @param bool $force_refresh Whether to bypass the per-request cache.
	 * @return array<string, array>
	 */
	public static function get_available_themes( $force_refresh = false ) {
		if ( ! $force_refresh && null !== self::$themes_cache ) {
			return self::$themes_cache;
		}

		self::$themes_cache = AFGP_Theme_Workspace_Helper::discover_themes(
			self::get_themes_dir(),
			self::get_themes_url()
		);

		return self::$themes_cache;
	}

	public static function install_theme_from_zip( $zip_path ) {
		$result = AFGP_Zip_Importer::install_theme_zip(
			$zip_path,
			self::get_themes_dir()
		);
		if ( ! empty( $result['ok'] ) ) {
			self::clear_cache();
		}
		return $result;
	}

	/**
	 * Set the active theme slug.
	 *
	 * @param string $slug Theme slug.
	 * @return bool
	 */
	public static function set_active_theme( $slug ) {
		$slug   = sanitize_key( (string) $slug );
		$themes = self::get_available_themes();

		if ( '' === $slug || ! isset( $themes[ $slug ] ) ) {
			return false;
		}

		return (bool) update_option( self::OPTION_ACTIVE_THEME, $slug );
	}

	/**
	 * Resolve the active theme (or optional shortcode override).
	 *
	 * @param string $requested_slug Optional theme slug passed via shortcode attribute.
	 * @return array|null
	 */
	public static function resolve_theme( $requested_slug = '' ) {
		$themes = self::get_available_themes();
		if ( empty( $themes ) ) {
			return null;
		}

		$requested_slug = sanitize_key( (string) $requested_slug );
		if ( '' !== $requested_slug && isset( $themes[ $requested_slug ] ) ) {
			return $themes[ $requested_slug ];
		}

		$active_slug = self::get_active_theme_slug();
		if ( '' !== $active_slug && isset( $themes[ $active_slug ] ) ) {
			return $themes[ $active_slug ];
		}

		return reset( $themes );
	}

	/**
	 * Get settings schema for a theme.
	 *
	 * @param string $slug Theme slug.
	 * @return array<string, array>
	 */
	public static function get_theme_settings_schema( $slug ) {
		$slug   = sanitize_key( (string) $slug );
		$themes = self::get_available_themes();

		if ( isset( $themes[ $slug ]['settings_schema'] ) && is_array( $themes[ $slug ]['settings_schema'] ) ) {
			return $themes[ $slug ]['settings_schema'];
		}

		return array();
	}

	/**
	 * Get resolved settings values for a theme.
	 *
	 * @param string $slug Theme slug.
	 * @return array<string, mixed>
	 */
	public static function get_theme_settings( $slug ) {
		return AFGP_Theme_Workspace_Helper::get_theme_settings(
			$slug,
			self::get_available_themes(),
			self::OPTION_THEME_SETTINGS_PREFIX
		);
	}

	/**
	 * Save settings values for a theme.
	 *
	 * @param string $slug Raw theme slug.
	 * @param array  $raw  Raw submitted values.
	 * @return array<string, mixed>
	 */
	public static function update_theme_settings( $slug, array $raw ) {
		return AFGP_Theme_Workspace_Helper::update_theme_settings(
			$slug,
			$raw,
			self::get_available_themes(),
			self::OPTION_THEME_SETTINGS_PREFIX
		);
	}

	/**
	 * Delete a non-active theme.
	 *
	 * @param string $slug Theme slug.
	 * @return array{ok: bool, error?: string}
	 */
	public static function delete_theme( $slug ) {
		$result = AFGP_Theme_Workspace_Helper::delete_theme(
			$slug,
			self::get_active_theme_slug(),
			self::get_themes_dir(),
			self::OPTION_THEME_SETTINGS_PREFIX
		);
		if ( ! empty( $result['ok'] ) ) {
			self::clear_cache();
		}
		return $result;
	}

	/**
	 * Build asset URL for a relative path inside a theme directory.
	 *
	 * @param array  $theme    Theme metadata array.
	 * @param string $rel_path Relative file path inside the theme directory.
	 * @return string
	 */
	private static function build_asset_url( array $theme, $rel_path ) {
		$encoded_parts = array_map( 'rawurlencode', explode( '/', $rel_path ) );
		return trailingslashit( $theme['url'] ) . implode( '/', $encoded_parts );
	}
}
