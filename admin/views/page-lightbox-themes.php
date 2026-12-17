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
				'prefix'          => 'afgp-lt',
				'wrap_class'      => 'afgp-lightbox-themes-wrap',
				'folder_prefix'   => 'lightbox-themes/',
				'shortcode_attr'  => 'lightbox',
				'save_action'     => 'afgp_save_lightbox_theme_settings',
				'settings_getter' => static function ( $slug ) {
					return AFGP_Lightbox_Theme_Manager::get_theme_settings( $slug );
				},
				'i18n'            => array(
					'empty_list'         => __( 'No lightbox themes found in the lightbox-themes directory.', 'admiror-folder-gallery' ),
					'active_col_title'   => __( 'Active lightbox theme', 'admiror-folder-gallery' ),
					'select_placeholder' => __( 'Select a lightbox theme to view its details and settings.', 'admiror-folder-gallery' ),
					'no_settings'        => __( 'This lightbox theme does not define configurable settings.', 'admiror-folder-gallery' ),
					'messages'           => array(
						'theme_activated'      => array( 'type' => 'success', 'text' => __( 'Lightbox theme activated.', 'admiror-folder-gallery' ) ),
						'theme_settings_saved' => array( 'type' => 'success', 'text' => __( 'Lightbox theme settings saved.', 'admiror-folder-gallery' ) ),
						'invalid_theme'        => array( 'type' => 'error', 'text' => __( 'Selected lightbox theme could not be found.', 'admiror-folder-gallery' ) ),
					),
				),
			)
		);
	}
);
