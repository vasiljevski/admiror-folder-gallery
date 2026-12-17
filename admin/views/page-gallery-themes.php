<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/page-themes-shared.php';

call_user_func(
	static function () use ( $themes, $active_slug, $selected_slug ) {
		afgp_render_theme_manager_page(
			array(
				'themes'          => $themes,
				'active_slug'     => $active_slug,
				'selected_slug'   => $selected_slug,
				'prefix'          => 'afgp-gt',
				'wrap_class'      => 'afgp-gallery-themes-wrap',
				'folder_prefix'   => 'gallery-themes/',
				'shortcode_attr'  => 'gallery',
				'save_action'     => 'afgp_save_gallery_theme_settings',
				'settings_getter' => static function ( $slug ) {
					return AFGP_Gallery_Theme_Manager::get_theme_settings( $slug );
				},
				'i18n'            => array(
					'empty_list'         => __( 'No gallery themes found in the gallery-themes directory.', 'admiror-folder-gallery' ),
					'active_col_title'   => __( 'Active gallery theme', 'admiror-folder-gallery' ),
					'select_placeholder' => __( 'Select a gallery theme to view its details and settings.', 'admiror-folder-gallery' ),
					'no_settings'        => __( 'This theme does not define configurable settings.', 'admiror-folder-gallery' ),
					'messages'           => array(
						'theme_activated'      => array( 'type' => 'success', 'text' => __( 'Gallery theme activated.', 'admiror-folder-gallery' ) ),
						'theme_settings_saved' => array( 'type' => 'success', 'text' => __( 'Theme settings saved.', 'admiror-folder-gallery' ) ),
						'invalid_theme'        => array( 'type' => 'error', 'text' => __( 'Selected gallery theme could not be found.', 'admiror-folder-gallery' ) ),
					),
				),
			)
		);
	}
);
