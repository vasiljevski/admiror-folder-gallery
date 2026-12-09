# Admiror Folder Gallery — Architecture

## Root & Assets

* **`admiror-folder-gallery.php`** — Main plugin entry file defining constants (`AFGP_VERSION`, `AFGP_PATH`, `AFGP_URL`), initializing `AFGP_Plugin`, registering activation storage setup (`AFGP_Storage::ensure_base_dir_exists`), enqueuing `plugins.php` styles via `wp_register_style()` / `wp_add_inline_style()` / `wp_enqueue_style()`, and adding plugin row meta links.
* **`README.md` / `LICENSE` / `index.html`** — Plugin documentation, GPLv2 or later license file, and `index.html` files across directories to prevent directory listing.
* **`gallery-themes/` & `lightbox-themes/`** — Bundled gallery themes (`masonry`, `simple`, `stpageflip`, `swiper`) and lightbox themes (`glightbox`) with `theme.json` and `template.php`, synced into the uploads storage directory and enqueued via `wp_enqueue_style()` and `wp_enqueue_script()`.
* **`public/`** — Public frontend assets and helper files.

## Plugin Core (`includes/`)

* **`class-plugin.php`** — Loads dependencies (`AFGP_Storage`, `AFGP_Zip_Importer`, `AFGP_Folder_Scanner`, `AFGP_Folder_Manifest`, `AFGP_Image_Sizes`, `AFGP_Theme_Workspace_Helper`, `AFGP_Gallery_Theme_Manager`, `AFGP_Lightbox_Theme_Manager`, `AFGP_Settings`, `AFGP_Frontend_Shortcode`, `AFGP_Uploader`, `AFGP_Admin_Menu`), ensures base storage directories exist, syncs bundled gallery and lightbox themes, and initializes admin and shortcode components.
* **`class-storage.php`** — Manages plugin storage under `wp_upload_dir()` (`admiror-folder-gallery/galleries`, `gallery-themes`, `lightbox-themes`), enforces strict `realpath()` path validation with trailing directory separators, writes `index.html` protection files, and syncs bundled themes using `WP_Filesystem`.
* **`class-zip-importer.php`** — Validates ZIP paths, blocks unsafe paths and disallowed/executable entries, streams/imports gallery archives into `uploads/admiror-folder-gallery/galleries`, merges `manifest.json` metadata, and installs theme ZIP archives into `uploads/admiror-folder-gallery/{gallery-themes|lightbox-themes}`.
* **`class-folder-scanner.php` & `class-scanner.php`** — Scans folders and image files on disk, sorts items (`custom`, `name_asc`, `name_desc`, `date_desc`, `date_asc`), syncs with `manifest.json`, and handles folder/image operations.
* **`class-uploader.php`** — Registers and handles `wp_ajax_afgp_upload_images` and `wp_ajax_afgp_upload_zip` with nonce (`afgp_scan_folder_nonce`) and `manage_options` capability checks, sanitizing upload fields and delegating to `AFGP_Scanner`.
* **`class-folder-manifest.php`** — Reads, sanitizes (`wp_kses` / `sanitize_text_field`), syncs, and writes `manifest.json` via `WP_Filesystem` strictly within validated gallery directories (`AFGP_Storage::resolve_safe_gallery_dir()`), storing folder/image titles, descriptions, sorting mode, `custom_order`, and `sizes_meta`.
* **`class-image-sizes.php`** — Manages `small` and `medium` image variants, height/megapixel settings, variant detection, and regeneration.
* **`class-settings.php`** — Manages plugin options (`afgp_show_breadcrumb`, `afgp_show_subfolders`) and boolean flag parsing.
* **`class-gallery-theme-manager.php`** — Discovers, resolves, activates, configures, deletes, and renders gallery themes, enqueuing theme styles and scripts and appending active lightbox output.
* **`class-lightbox-theme-manager.php`** — Discovers, resolves, activates, configures, deletes, and renders lightbox themes (such as `glightbox`), building `data-afgp-lightbox-*` link attributes and enqueuing theme assets.
* **`class-theme-workspace-helper.php`** — Discovers theme metadata/schemas, reads and updates per-theme settings options, and deletes non-active themes.
* **`class-frontend-shortcode.php`** — Registers and renders `[folder_gallery]` (`path`, `gallery`, `lightbox`, `sort`, `breadcrumb`, `subfolders`) with strict path boundary checks (`realpath()`), multi-instance query isolation (`afgp_path`, `afgp_path_2`, ...), breadcrumb generation, and scroll-position preservation via `wp_register_script()` / `wp_add_inline_script()` / `wp_enqueue_script()`.

## Administration (`admin/`)

* **`class-admin-menu.php`** — Registers the top-level menu (`Admiror Folder Gallery` at position `81.9`) and submenus (`Galleries`, `Gallery Themes`, `Lightbox Themes`, `Settings`), enqueues admin CSS/JS (`afgp-admin`, `quicktags`) and localized config objects (`fgAdminConfig`, `fgGalleryThemesConfig`, `fgLightboxThemesConfig`, `fgSettingsConfig`), renders admin views, and handles AJAX and `admin-post.php` actions with nonce and `manage_options` verification.
* **`views/page-galleries.php`** — Admin gallery explorer view (upload/MP limits, navigation bar, breadcrumbs, shortcode copy control, toolbar, folder/image table with `S`/`M` variant previews, and details editor).
* **`views/page-gallery-themes.php`, `views/page-lightbox-themes.php`, & `views/page-themes-shared.php`** — Master-detail theme manager UI for activating, uploading ZIPs, deleting non-active themes, and editing per-theme settings with nonce protection.
* **`views/page-settings.php`** — Admin settings form (`afgp_save_settings` with `wp_nonce_field( 'afgp_save_settings_nonce' )`) for image variant heights, large image MP limit, and default breadcrumb/subfolder display.
* **`assets/css/admin.css` & `assets/js/admin.js`** — Admin styles and client-side explorer/theme manager interactivity.