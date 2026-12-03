# PHP API Reference

This is a source-level API reference for plugin developers and maintainers.

## Entry point constants

Defined in `admiror-folder-gallery.php`:

- `FOLDER_GALLERY_VERSION`
- `FOLDER_GALLERY_PATH`
- `FOLDER_GALLERY_URL`

The plugin rejects direct HTTP/PHP execution outside WordPress with `ABSPATH` guards.

## Shortcode

Shortcode: `[folder_gallery]`

Attributes:

- `path`: initial relative gallery folder.
- `gallery`: gallery theme slug.
- `lightbox`: lightbox theme slug or `none`/`off`/`false`.

Each shortcode instance receives a distinct `fg_path`/`fg_path_N` query parameter for subfolder navigation.

## Storage

### `FG_Storage`

- `get_base_dir()`: returns the real public storage base path or `WP_Error`.
- `get_base_url()`: returns the public upload URL or `WP_Error`.
- `ensure_base_dir_exists()`: creates the base and root `index.html`.

Constant:

- `FG_Storage::FOLDER_NAME = 'folder-gallery'`

## Scanner

### `FG_Scanner`

- `scan( $relative_path )`
- `regenerate_folder_sizes( $relative_path )`
- `delete( $relative_path )`
- `delete_items( $relative_paths )`
- `upload_images( $relative_path, $files )`
- `create_folder( $relative_path, $folder_name )`
- `paste_item( $source_relative_path, $target_folder_relative_path )`
- `upload_zip( $relative_path, $file )`
- `rename_item( $relative_path, $new_name )`
- `save_details( $relative_path, $kind, $title, $description )`

Mutation methods return arrays or `WP_Error`. Relative paths must resolve beneath the gallery root.

## Manifests

### `FG_Manifest`

- `is_supported_image_file( $filename )`
- `sanitize_description( $html )`
- `default_manifest()`
- `read_raw_manifest( $dir_path )`
- `read_and_sync( $dir_path, $disk_image_names, $write_if_changed )`
- `update_sizes_meta( $dir_path, $small_height, $medium_height )`
- `write( $dir_path, $manifest )`
- `update_item_details( $dir_path, $kind, $item_name, $title, $description )`
- `handle_image_rename( $parent_dir, $old_name, $new_name )`
- `handle_image_delete( $parent_dir, $file_name )`
- `copy_image_metadata( $src_dir, $src_name, $dst_dir, $dst_name )`

Supported image extensions are `jpg`, `jpeg`, `png`, `webp`, and `gif`.

## Image variants

### `FG_Image_Sizes`

Configuration:

- `OPTION_SMALL_HEIGHT`
- `OPTION_MEDIUM_HEIGHT`
- `OPTION_MAX_IMAGE_MP`

Methods include:

- `get_small_height()`
- `get_medium_height()`
- `get_max_image_mp()`
- `inspect_image_dimensions( $file_path )`
- `is_generated_variant( $filename )`
- `get_variant_filename( $filename, $size )`
- `generate_for_image( $file_path, $force_small, $force_medium )`
- `process_directory( $dir_path, $force, $manifest )`
- `delete_for_image( $dir_path, $filename )`
- `rename_for_image( $dir_path, $old_name, $new_name )`
- `get_variants_info( $dir_path, $dir_url, $filename )`

## Gallery themes

### `FG_Gallery_Theme_Manager`

- `get_available_themes()`
- `get_active_theme_slug()`
- `set_active_theme( $slug )`
- `resolve_theme( $requested_slug )`
- `get_theme_settings_schema( $slug )`
- `get_theme_settings( $slug )`
- `update_theme_settings( $slug, $raw )`
- `install_theme_from_zip( $zip_path )`
- `delete_theme( $slug )`
- `render( $gallery_data, $requested_slug )`

WordPress options:

- `folder_gallery_active_gallery_theme`
- `folder_gallery_gallery_theme_settings_<slug>`

## Lightbox themes

### `FG_Lightbox_Theme_Manager`

- `get_available_themes()`
- `get_active_theme_slug()`
- `set_active_theme( $slug )`
- `resolve_theme( $requested_slug )`
- `resolve_active_for_gallery( $requested_slug )`
- `get_theme_settings_schema( $slug )`
- `get_theme_settings( $slug )`
- `update_theme_settings( $slug, $raw )`
- `install_theme_from_zip( $zip_path )`
- `delete_theme( $slug )`
- `get_link_attributes( $image, $gallery_data )`
- `render( $gallery_data, $requested_slug )`

WordPress options:

- `folder_gallery_active_lightbox_theme`
- `folder_gallery_lightbox_theme_settings_<slug>`

## Shared theme helper

### `FG_Theme_Workspace_Helper`

- `discover_themes( $themes_dir, $themes_url )`
- `parse_theme_assets( $decoded, $key, $default_file, $theme_dir )`
- `parse_settings_schema( $decoded )`
- `sanitize_setting_value( $value, $field )`
- `get_theme_settings( $slug, $themes, $settings_prefix )`
- `update_theme_settings( $slug, $raw, $themes, $settings_prefix )`
- `install_theme_from_zip( $zip_path, $themes_dir )`
- `delete_theme( $slug, $active_slug, $themes_dir, $settings_prefix )`

## Ajax actions

Gallery explorer:

- `fg_scan_folder`
- `fg_delete_item`
- `fg_upload_images`
- `fg_create_folder`
- `fg_paste_item`
- `fg_upload_zip`
- `fg_rename_item`
- `fg_save_details`
- `fg_regenerate_sizes`

Gallery themes:

- `fg_activate_gallery_theme`
- `fg_save_gallery_theme_settings`
- `fg_install_gallery_theme_zip`
- `fg_delete_gallery_theme`

Lightbox themes:

- `fg_activate_lightbox_theme`
- `fg_save_lightbox_theme_settings`
- `fg_install_lightbox_theme_zip`
- `fg_delete_lightbox_theme`

All handlers are admin-only and should be called with their current nonce and `manage_options` session.
