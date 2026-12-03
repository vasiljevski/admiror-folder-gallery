<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FG_Gallery_Theme_Manager {

	const OPTION_ACTIVE_THEME          = 'folder_gallery_active_gallery_theme';
	const OPTION_THEME_SETTINGS_PREFIX = 'folder_gallery_gallery_theme_settings_';
	const BUNDLED_THEMES               = array( 'masonry', 'simple', 'stpageflip', 'swiper' );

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
	 * Get the base filesystem path to the gallery themes directory.
	 *
	 * @return string
	 */
	public static function get_themes_dir() {
		$dir = FG_Storage::get_gallery_themes_dir();
		if ( is_wp_error( $dir ) ) {
			return trailingslashit( FOLDER_GALLERY_PATH ) . 'gallery-themes';
		}
		return $dir;
	}

	/**
	 * Get the base URL to the gallery themes directory.
	 *
	 * @return string
	 */
	public static function get_themes_url() {
		$url = FG_Storage::get_gallery_themes_url();
		if ( is_wp_error( $url ) ) {
			return trailingslashit( FOLDER_GALLERY_URL ) . 'gallery-themes';
		}
		return $url;
	}

	public static function sync_bundled_themes( $force_check = false ) {
		$target_dir = FG_Storage::get_gallery_themes_dir();
		if ( is_wp_error( $target_dir ) ) {
			return;
		}
		$source_dir = trailingslashit( FOLDER_GALLERY_PATH ) . 'gallery-themes';
		FG_Storage::sync_bundled_themes( self::BUNDLED_THEMES, $source_dir, $target_dir, $force_check );
		self::clear_cache();
	}

	/**
	 * Discover all installed gallery themes inside /gallery-themes/.
	 *
	 * @param bool $force_refresh Whether to bypass the per-request cache.
	 * @return array<string, array>
	 */
	public static function get_available_themes( $force_refresh = false ) {
		if ( ! $force_refresh && null !== self::$themes_cache ) {
			return self::$themes_cache;
		}

		self::$themes_cache = FG_Theme_Workspace_Helper::discover_themes(
			self::get_themes_dir(),
			self::get_themes_url()
		);

		return self::$themes_cache;
	}

	public static function install_theme_from_zip( $zip_path ) {
		$result = FG_Zip_Importer::install_theme_zip(
			$zip_path,
			self::get_themes_dir()
		);
		if ( ! empty( $result['ok'] ) ) {
			self::clear_cache();
		}
		return $result;
	}

	/**
	 * Get the active gallery theme slug.
	 *
	 * @return string
	 */
	public static function get_active_theme_slug() {
		$themes     = self::get_available_themes();
		$saved_slug = sanitize_key( (string) get_option( self::OPTION_ACTIVE_THEME, '' ) );

		if ( '' !== $saved_slug && isset( $themes[ $saved_slug ] ) ) {
			return $saved_slug;
		}

		if ( isset( $themes['simple'] ) ) {
			return 'simple';
		}

		if ( ! empty( $themes ) ) {
			$first = reset( $themes );
			return isset( $first['slug'] ) ? (string) $first['slug'] : '';
		}

		return '';
	}

	/**
	 * Set the active gallery theme slug.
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
	 * Get settings schema for a gallery theme.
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
	 * Get resolved settings values for a gallery theme.
	 *
	 * @param string $slug Theme slug.
	 * @return array<string, mixed>
	 */
	public static function get_theme_settings( $slug ) {
		return FG_Theme_Workspace_Helper::get_theme_settings(
			$slug,
			self::get_available_themes(),
			self::OPTION_THEME_SETTINGS_PREFIX
		);
	}

	/**
	 * Save settings values for a gallery theme.
	 *
	 * @param string $slug Raw theme slug.
	 * @param array  $raw  Raw submitted values.
	 * @return array<string, mixed>
	 */
	public static function update_theme_settings( $slug, array $raw ) {
		return FG_Theme_Workspace_Helper::update_theme_settings(
			$slug,
			$raw,
			self::get_available_themes(),
			self::OPTION_THEME_SETTINGS_PREFIX
		);
	}

	/**
	 * Delete a non-active gallery theme.
	 *
	 * @param string $slug Theme slug.
	 * @return array{ok: bool, error?: string}
	 */
	public static function delete_theme( $slug ) {
		$result = FG_Theme_Workspace_Helper::delete_theme(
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

	/**
	 * Enqueue theme CSS/JS if present and render its template.php with standardized $gallery_data.
	 *
	 * @param array  $gallery_data   Standardized gallery payload.
	 * @param string $requested_slug Optional shortcode gallery theme override.
	 * @return string
	 */
	public static function render( array $gallery_data, $requested_slug = '' ) {
		$theme = self::resolve_theme( $requested_slug );
		if ( null === $theme ) {
			return '<p>' . esc_html__( 'No gallery theme is available.', 'admiror-folder-gallery' ) . '</p>';
		}

		$base_handle = 'folder-gallery-theme-' . $theme['slug'];

		if ( ! empty( $theme['styles'] ) ) {
			foreach ( $theme['styles'] as $index => $style_rel ) {
				$handle = 0 === $index ? $base_handle : $base_handle . '-style-' . ( $index + 1 );
				wp_enqueue_style(
					$handle,
					self::build_asset_url( $theme, $style_rel ),
					array(),
					$theme['version']
				);
			}
		}

		if ( ! empty( $theme['scripts'] ) ) {
			$script_deps = isset( $theme['script_deps'] ) && is_array( $theme['script_deps'] ) ? $theme['script_deps'] : array();

			foreach ( $theme['scripts'] as $index => $script_rel ) {
				$handle = 0 === $index ? $base_handle : $base_handle . '-script-' . ( $index + 1 );
				wp_enqueue_script(
					$handle,
					self::build_asset_url( $theme, $script_rel ),
					$script_deps,
					$theme['version'],
					true
				);
			}
		}

		$gallery_data['theme'] = array(
			'slug'    => $theme['slug'],
			'name'    => $theme['name'],
			'version' => $theme['version'],
		);

		$gallery_data['theme_settings'] = self::get_theme_settings( $theme['slug'] );

		$requested_lightbox = isset( $gallery_data['requested_lightbox'] ) ? (string) $gallery_data['requested_lightbox'] : '';
		$lightbox_theme     = class_exists( 'FG_Lightbox_Theme_Manager' )
			? FG_Lightbox_Theme_Manager::resolve_active_for_gallery( $requested_lightbox )
			: null;

		$gallery_data['lightbox']          = null !== $lightbox_theme ? $lightbox_theme['slug'] : '';
		$gallery_data['lightbox_settings'] = ( null !== $lightbox_theme && class_exists( 'FG_Lightbox_Theme_Manager' ) )
			? FG_Lightbox_Theme_Manager::get_theme_settings( $lightbox_theme['slug'] )
			: array();

		ob_start();
		call_user_func(
			static function ( $__fg_template, $gallery_data ) {
				include $__fg_template;
			},
			$theme['template'],
			$gallery_data
		);
		$gallery_html = (string) ob_get_clean();

		if ( null !== $lightbox_theme && class_exists( 'FG_Lightbox_Theme_Manager' ) ) {
			$gallery_html .= FG_Lightbox_Theme_Manager::render( $gallery_data, $requested_lightbox );
		}

		return $gallery_html;
	}
}