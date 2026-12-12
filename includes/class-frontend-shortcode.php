<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AFGP_Frontend_Shortcode {

	/**
	 * Allowed image extensions.
	 *
	 * @var string[]
	 */
	private static $allowed_extensions = array( 'jpg', 'jpeg', 'png', 'webp', 'gif' );

	/**
	 * Counter to isolate query parameters when multiple shortcodes appear on one page.
	 *
	 * @var int
	 */
	private static $instance_counter = 0;

	/**
	 * Tracks whether the shared scroll-preservation script has been enqueued.
	 *
	 * @var bool
	 */
	private static $scroll_script_enqueued = false;

	/**
	 * Register shortcode hook.
	 */
	public function init() {
		add_shortcode( 'admiror_gallery', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Render [admiror_gallery path="..." gallery="..."] using the active theme.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		self::$instance_counter++;
		$instance_id = self::$instance_counter;
		$query_key   = 1 === $instance_id ? 'afgp_path' : 'afgp_path_' . $instance_id;

		// Older admin screens copied folder= instead of path=.
		if ( is_array( $atts ) && ! isset( $atts['path'] ) && isset( $atts['folder'] ) ) {
			$atts['path'] = $atts['folder'];
		}

		$atts = shortcode_atts(
			array(
				'path'       => '',
				'gallery'    => '',
				'lightbox'   => '',
				'sort'       => '',
				'breadcrumb' => '',
				'subfolders' => '',
			),
			$atts,
			'admiror_gallery'
		);

		$default_breadcrumb = class_exists( 'AFGP_Settings' )
			? AFGP_Settings::get_show_breadcrumb()
			: (bool) get_option( 'afgp_show_breadcrumb', 1 );

		$default_subfolders = class_exists( 'AFGP_Settings' )
			? AFGP_Settings::get_show_subfolders()
			: (bool) get_option( 'afgp_show_subfolders', 1 );

		if ( class_exists( 'AFGP_Settings' ) ) {
			$show_breadcrumb = AFGP_Settings::parse_bool_flag( $atts['breadcrumb'], $default_breadcrumb );
			$show_subfolders = AFGP_Settings::parse_bool_flag( $atts['subfolders'], $default_subfolders );
		} else {
			$raw_breadcrumb_att = strtolower( trim( (string) $atts['breadcrumb'] ) );
			if ( in_array( $raw_breadcrumb_att, array( 'true', '1', 'yes', 'on' ), true ) ) {
				$show_breadcrumb = true;
			} elseif ( in_array( $raw_breadcrumb_att, array( 'false', '0', 'no', 'off' ), true ) ) {
				$show_breadcrumb = false;
			} else {
				$show_breadcrumb = $default_breadcrumb;
			}

			$raw_subfolders_att = strtolower( trim( (string) $atts['subfolders'] ) );
			if ( in_array( $raw_subfolders_att, array( 'true', '1', 'yes', 'on' ), true ) ) {
				$show_subfolders = true;
			} elseif ( in_array( $raw_subfolders_att, array( 'false', '0', 'no', 'off' ), true ) ) {
				$show_subfolders = false;
			} else {
				$show_subfolders = $default_subfolders;
			}
		}

		$base_dir = AFGP_Storage::get_galleries_dir();
		$base_url = AFGP_Storage::get_galleries_url();

		if ( is_wp_error( $base_dir ) || is_wp_error( $base_url ) ) {
			return '<p>' . esc_html__( 'Gallery storage is not available.', 'admiror-folder-gallery' ) . '</p>';
		}

		$real_base = realpath( $base_dir );
		if ( false === $real_base ) {
			return '<p>' . esc_html__( 'Gallery base directory was not found.', 'admiror-folder-gallery' ) . '</p>';
		}

		// Anchor root boundary strictly to the path defined in the shortcode.
		$root_rel      = self::normalize_relative_path( $atts['path'] );
		$root_dir      = '' === $root_rel ? $base_dir : trailingslashit( $base_dir ) . $root_rel;
		$real_root_dir = realpath( $root_dir );

		if (
			false === $real_root_dir ||
			( $real_root_dir !== $real_base && 0 !== strpos( $real_root_dir, $real_base . DIRECTORY_SEPARATOR ) ) ||
			! is_dir( $real_root_dir )
		) {
			return '<p>' . esc_html__( 'Invalid gallery folder path.', 'admiror-folder-gallery' ) . '</p>';
		}

		$requested_rel = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Frontend read-only subfolder navigation query parameter.
		if ( isset( $_GET[ $query_key ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Frontend read-only subfolder navigation query parameter.
			$requested_rel = self::normalize_relative_path( sanitize_text_field( wp_unslash( $_GET[ $query_key ] ) ) );
		}

		$current_rel      = $root_rel;
		$real_current_dir = $real_root_dir;

		if ( '' !== $requested_rel && self::is_within_root( $requested_rel, $root_rel ) ) {
			$candidate_dir      = trailingslashit( $base_dir ) . $requested_rel;
			$real_candidate_dir = realpath( $candidate_dir );

			if (
				false !== $real_candidate_dir &&
				( $real_candidate_dir === $real_root_dir || 0 === strpos( $real_candidate_dir, $real_root_dir . DIRECTORY_SEPARATOR ) ) &&
				is_dir( $real_candidate_dir )
			) {
				$current_rel      = $requested_rel;
				$real_current_dir = $real_candidate_dir;
			}
		}

		$current_url = '' === $current_rel ? $base_url : trailingslashit( $base_url ) . $current_rel;

		$items = @scandir( $real_current_dir );
		if ( false === $items ) {
			return '<p>' . esc_html__( 'Could not read gallery folder.', 'admiror-folder-gallery' ) . '</p>';
		}

		$manifest     = class_exists( 'AFGP_Manifest' )
			? AFGP_Manifest::read_raw_manifest( $real_current_dir )
			: array(
				'sorting'      => 'custom',
				'custom_order' => array(),
				'images'       => array(),
			);
		$allowed_tags = class_exists( 'AFGP_Manifest' )
			? AFGP_Manifest::get_allowed_description_tags()
			: wp_kses_allowed_html( 'post' );

		$manifest_sorting = class_exists( 'AFGP_Manifest' )
			? AFGP_Manifest::sanitize_sorting( isset( $manifest['sorting'] ) ? $manifest['sorting'] : 'custom', 'custom' )
			: 'custom';
		$custom_order     = isset( $manifest['custom_order'] ) && is_array( $manifest['custom_order'] )
			? $manifest['custom_order']
			: array();

		$raw_sort_att      = trim( (string) $atts['sort'] );
		$effective_sorting = ( '' !== $raw_sort_att && class_exists( 'AFGP_Manifest' ) )
			? AFGP_Manifest::sanitize_sorting( $raw_sort_att, $manifest_sorting )
			: $manifest_sorting;

		$has_sizes_class = class_exists( 'AFGP_Image_Sizes' );

		$folders = array();
		$images  = array();

		foreach ( $items as $item ) {
			if ( '.' === $item[0] || 'manifest.json' === $item ) {
				continue;
			}

			if ( $has_sizes_class && is_file( $real_current_dir . DIRECTORY_SEPARATOR . $item ) && AFGP_Image_Sizes::is_generated_variant( $item ) ) {
				continue;
			}

			$full_path = $real_current_dir . DIRECTORY_SEPARATOR . $item;

			if ( is_dir( $full_path ) ) {
				if ( ! $show_subfolders ) {
					continue;
				}

				$sub_manifest = class_exists( 'AFGP_Manifest' )
					? AFGP_Manifest::read_raw_manifest( $full_path )
					: array();
				$folder_rel   = '' === $current_rel ? $item : $current_rel . '/' . $item;
				$folder_mtime = @filemtime( $full_path );

				$folders[] = array(
					'name'        => $item,
					'title'       => isset( $sub_manifest['title'] ) ? $sub_manifest['title'] : '',
					'description' => isset( $sub_manifest['description'] ) ? wp_kses( $sub_manifest['description'], $allowed_tags ) : '',
					'path'        => $folder_rel,
					'url'         => self::build_folder_url( $query_key, $folder_rel, $root_rel ),
					'mtime'       => $folder_mtime ? (int) $folder_mtime : 0,
				);
			} elseif ( is_file( $full_path ) ) {
				$ext = strtolower( pathinfo( $item, PATHINFO_EXTENSION ) );
				if ( ! in_array( $ext, self::$allowed_extensions, true ) ) {
					continue;
				}

				$img_meta = isset( $manifest['images'][ $item ] ) && is_array( $manifest['images'][ $item ] )
					? $manifest['images'][ $item ]
					: array();

				$variants = $has_sizes_class
					? AFGP_Image_Sizes::get_variants_info( $real_current_dir, $current_url, $item )
					: array();

				$img_mtime = @filemtime( $full_path );

				$images[] = array(
					'name'        => $item,
					'title'       => isset( $img_meta['title'] ) ? $img_meta['title'] : '',
					'description' => isset( $img_meta['description'] ) ? wp_kses( $img_meta['description'], $allowed_tags ) : '',
					'path'        => '' === $current_rel ? $item : $current_rel . '/' . $item,
					'url'         => trailingslashit( $current_url ) . rawurlencode( $item ),
					'ext'         => strtoupper( $ext ),
					'mtime'       => $img_mtime ? (int) $img_mtime : 0,
					'variants'    => $variants,
				);
			}
		}

		if ( class_exists( 'AFGP_Scanner' ) ) {
			AFGP_Scanner::sort_items( $folders, $images, $effective_sorting, $custom_order );
		} else {
			usort(
				$folders,
				function ( $a, $b ) {
					return strnatcasecmp( $a['name'], $b['name'] );
				}
			);
			usort(
				$images,
				function ( $a, $b ) {
					return strnatcasecmp( $a['name'], $b['name'] );
				}
			);
		}

		$breadcrumbs = $show_breadcrumb
			? self::build_breadcrumbs( $base_dir, $root_rel, $current_rel, $query_key )
			: array();

		$gallery_data = array(
			'instance_id'     => $instance_id,
			'query_key'       => $query_key,
			'root_path'       => $root_rel,
			'current_path'    => $current_rel,
			'sorting'         => $effective_sorting,
			'show_breadcrumb' => $show_breadcrumb,
			'show_subfolders' => $show_subfolders,
			'current_folder'  => array(
				'name'        => '' === $current_rel ? __( 'Gallery', 'admiror-folder-gallery' ) : basename( $current_rel ),
				'title'       => isset( $manifest['title'] ) ? $manifest['title'] : '',
				'description' => isset( $manifest['description'] ) ? wp_kses( $manifest['description'], $allowed_tags ) : '',
				'path'        => $current_rel,
			),
			'breadcrumbs'     => $breadcrumbs,
			'folders'         => $folders,
			'images'          => $images,
		);

		$gallery_data['group_id']           = 'afgp-group-' . $instance_id . '-' . substr( md5( $current_rel ), 0, 8 );
		$gallery_data['requested_lightbox'] = $atts['lightbox'];

		self::enqueue_scroll_script();

		return AFGP_Gallery_Theme_Manager::render( $gallery_data, $atts['gallery'] );
	}

	/**
	 * Enqueue the shared frontend scroll-preservation script once per page.
	 */
	private static function enqueue_scroll_script() {
		if ( self::$scroll_script_enqueued ) {
			return;
		}
		self::$scroll_script_enqueued = true;

		$handle = 'afgp-scroll-preserve';

		if ( ! wp_script_is( $handle, 'registered' ) ) {
			wp_register_script( $handle, false, array(), '1.0.0', true );
		}

		$inline_js = <<<'JS'
(function (window, document) {
	'use strict';

	var STORAGE_PREFIX = 'afgp_scroll_position:';

	function getStorageKey() {
		return STORAGE_PREFIX + window.location.pathname;
	}

	function saveScrollPosition() {
		try {
			window.sessionStorage.setItem(getStorageKey(), String(window.scrollY || window.pageYOffset || 0));
		} catch (err) {}
	}

	function restoreScrollPosition() {
		var saved = null;
		try {
			saved = window.sessionStorage.getItem(getStorageKey());
			if (saved !== null) {
				window.sessionStorage.removeItem(getStorageKey());
			}
		} catch (err) {
			return;
		}

		if (saved === null) {
			return;
		}

		var targetY = parseInt(saved, 10);
		if (Number.isNaN(targetY) || targetY <= 0) {
			return;
		}

		window.requestAnimationFrame(function () {
			window.scrollTo(0, targetY);
			window.setTimeout(function () {
				window.scrollTo(0, targetY);
			}, 120);
		});
	}

	document.addEventListener('click', function (event) {
		if (
			event.defaultPrevented ||
			event.button !== 0 ||
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey ||
			event.altKey
		) {
			return;
		}

		var target = event.target && event.target.closest ? event.target.closest('a[href]') : null;
		if (!target || !target.closest('.afgp-gallery')) {
			return;
		}

		if (target.hasAttribute('data-afgp-lightbox-item')) {
			return;
		}

		if (target.target && target.target.toLowerCase() === '_blank') {
			return;
		}

		var url;
		try {
			url = new URL(target.href, window.location.href);
		} catch (err) {
			return;
		}

		if (url.origin === window.location.origin && url.pathname === window.location.pathname) {
			saveScrollPosition();
		}
	});

	if (document.readyState === 'complete') {
		restoreScrollPosition();
	} else {
		window.addEventListener('load', restoreScrollPosition);
	}
})(window, document);
JS;

		wp_add_inline_script( $handle, $inline_js );
		wp_enqueue_script( $handle );
	}

	/**
	 * Normalize a relative gallery path.
	 *
	 * @param string $path Raw path.
	 * @return string
	 */
	private static function normalize_relative_path( $path ) {
		$path = trim( str_replace( '\\', '/', (string) $path ), '/' );
		$path = preg_replace( '#/+#', '/', $path );
		return is_string( $path ) ? $path : '';
	}

	/**
	 * Check whether $candidate_rel is equal to or nested inside $root_rel.
	 *
	 * @param string $candidate_rel Candidate relative path.
	 * @param string $root_rel      Root boundary relative path.
	 * @return bool
	 */
	private static function is_within_root( $candidate_rel, $root_rel ) {
		if ( '' === $root_rel ) {
			return true;
		}
		return $candidate_rel === $root_rel || 0 === strpos( $candidate_rel, $root_rel . '/' );
	}

	/**
	 * Build a frontend navigation URL for a subfolder within this gallery instance.
	 *
	 * @param string $query_key  Query parameter key.
	 * @param string $target_rel Target relative path.
	 * @param string $root_rel   Root relative path.
	 * @return string
	 */
	private static function build_folder_url( $query_key, $target_rel, $root_rel ) {
		if ( $target_rel === $root_rel ) {
			return remove_query_arg( $query_key );
		}
		return add_query_arg( $query_key, $target_rel );
	}

	/**
	 * Build breadcrumb trail anchored at $root_rel as the top level.
	 *
	 * @param string $base_dir    Base gallery directory on disk.
	 * @param string $root_rel    Root relative path from shortcode.
	 * @param string $current_rel Current relative path being viewed.
	 * @param string $query_key   Query parameter key.
	 * @return array[]
	 */
	private static function build_breadcrumbs( $base_dir, $root_rel, $current_rel, $query_key ) {
		$crumbs = array();

		$root_disk     = '' === $root_rel ? $base_dir : trailingslashit( $base_dir ) . $root_rel;
		$root_manifest = class_exists( 'AFGP_Manifest' )
			? AFGP_Manifest::read_raw_manifest( $root_disk )
			: array();
		$root_fallback = '' === $root_rel ? __( 'Gallery', 'admiror-folder-gallery' ) : basename( $root_rel );
		$root_label    = ! empty( $root_manifest['title'] ) ? $root_manifest['title'] : $root_fallback;

		$crumbs[] = array(
			'label'   => $root_label,
			'path'    => $root_rel,
			'url'     => self::build_folder_url( $query_key, $root_rel, $root_rel ),
			'current' => ( $current_rel === $root_rel ),
		);

		if ( $current_rel === $root_rel ) {
			return $crumbs;
		}

		$sub_part = '' === $root_rel
			? $current_rel
			: ltrim( substr( $current_rel, strlen( $root_rel ) ), '/' );

		if ( '' === $sub_part ) {
			return $crumbs;
		}

		$segments    = explode( '/', $sub_part );
		$running_rel = $root_rel;
		$total       = count( $segments );

		foreach ( $segments as $index => $segment ) {
			$running_rel  = '' === $running_rel ? $segment : $running_rel . '/' . $segment;
			$seg_disk     = trailingslashit( $base_dir ) . $running_rel;
			$seg_manifest = class_exists( 'AFGP_Manifest' )
				? AFGP_Manifest::read_raw_manifest( $seg_disk )
				: array();
			$seg_label    = ! empty( $seg_manifest['title'] ) ? $seg_manifest['title'] : $segment;

			$crumbs[] = array(
				'label'   => $seg_label,
				'path'    => $running_rel,
				'url'     => self::build_folder_url( $query_key, $running_rel, $root_rel ),
				'current' => ( $index === $total - 1 ),
			);
		}

		return $crumbs;
	}
}