<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/page-themes-shared.php';

call_user_func(
	static function () use ( $themes, $active_slug, $selected_slug ) {
		folder_gallery_render_theme_manager_page(
			array(
				'themes'          => $themes,
				'active_slug'     => $active_slug,
				'selected_slug'   => $selected_slug,
				'prefix'          => 'fg-gt',
				'wrap_class'      => 'fg-gallery-themes-wrap',
				'folder_prefix'   => 'gallery-themes/',
				'shortcode_attr'  => 'gallery',
				'save_action'     => 'fg_save_gallery_theme_settings',
				'settings_getter' => static function ( $slug ) {
					return FG_Gallery_Theme_Manager::get_theme_settings( $slug );
				},
				'i18n'            => array(
					/* translators: %s: maximum upload file size, e.g. 64 MB */
					'upload_help'        => __( 'Upload a theme ZIP archive containing a single theme folder (for example: my-theme/theme.json). Maximum upload size: %s', 'admiror-folder-gallery' ),
					'toolbar_label'      => __( 'Gallery theme actions', 'admiror-folder-gallery' ),
					'delete_title'       => __( 'Delete selected theme (Delete)', 'admiror-folder-gallery' ),
					'empty_list'         => __( 'No gallery themes found in the gallery-themes directory.', 'admiror-folder-gallery' ),
					'active_col_title'   => __( 'Active gallery theme', 'admiror-folder-gallery' ),
					'select_placeholder' => __( 'Select a gallery theme to view its details and settings.', 'admiror-folder-gallery' ),
					'no_settings'        => __( 'This theme does not define configurable settings.', 'admiror-folder-gallery' ),
					'messages'           => array(
						'theme_activated'       => array( 'type' => 'success', 'text' => __( 'Gallery theme activated.', 'admiror-folder-gallery' ) ),
						'theme_settings_saved'  => array( 'type' => 'success', 'text' => __( 'Theme settings saved.', 'admiror-folder-gallery' ) ),
						'theme_installed'       => array( 'type' => 'success', 'text' => __( 'Gallery theme installed.', 'admiror-folder-gallery' ) ),
						'theme_deleted'         => array( 'type' => 'success', 'text' => __( 'Gallery theme deleted.', 'admiror-folder-gallery' ) ),
						'invalid_theme'         => array( 'type' => 'error', 'text' => __( 'Selected gallery theme could not be found.', 'admiror-folder-gallery' ) ),
						'install_error'         => array( 'type' => 'error', 'text' => __( 'Could not install the uploaded gallery theme ZIP archive.', 'admiror-folder-gallery' ) ),
						'delete_error'          => array( 'type' => 'error', 'text' => __( 'Could not delete the selected gallery theme.', 'admiror-folder-gallery' ) ),
					),
				),
			)
		);
	}
);