# Admiror Folder Gallery — Architecture

## Root & Assets

* **`admiror-folder-gallery.php`** — Main plugin entry file defining constants (`AFGP_VERSION`, `AFGP_PATH`, `AFGP_URL`), initializing `AFGP_Plugin`, registering activation storage setup (`AFGP_Storage::ensure_base_dir_exists`), enqueuing `plugins.php` styles via `wp_register_style()` / `wp_add_inline_style()` / `wp_enqueue_style()`, and adding plugin row meta links.
* **`readme.txt` / `README.md` / `LICENSE` / `THIRD_PARTY.txt` / `index.html`** — WordPress.org readme, developer documentation, GPLv3-or-later license file, third-party notices, and `index.html` files across directories to prevent directory listing.
* **`gallery-themes/` & `lightbox-themes/`** — Bundled gallery themes (`masonry`, `simple`, `stpageflip`, `swiper`) and lightbox themes (`glightbox`) discovered directly in the plugin directory and enqueued via `wp_enqueue_style()` and `wp_enqueue_script()`. Theme files are shipped through plugin updates, not uploaded through the admin interface.
* **`public/`** — Reserved frontend asset directories with `index.html` directory-listing guards.

## Plugin Core (`includes/`)

* **`class-plugin.php`** — Loads frontend dependencies on all requests and admin dependencies only in the dashboard, then initializes admin and shortcode components. Gallery storage is created on activation and checked when the Galleries screen is opened.
* **`class-storage.php`** — Manages gallery storage under `wp_upload_dir()/admiror-folder-gallery/galleries`, enforces `realpath()` path boundaries, writes `index.html` protection files, and reports filesystem write failures.
* **`class-zip-importer.php`** — Validates ZIP paths, blocks unsafe paths and disallowed/executable entries, streams/imports gallery archives into `uploads/admiror-folder-gallery/galleries`, merges `manifest.json` metadata, and safely removes gallery directories. It does not install theme ZIP archives.
* **`class-folder-scanner.php`** — Scans folders and image files on disk, sorts items (`custom`, `name_asc`, `name_desc`, `date_desc`, `date_asc`), syncs with `manifest.json`, and handles folder/image operations.
* **`class-uploader.php`** — Registers both gallery upload actions and delegates image and ZIP processing to `AFGP_Scanner`.
* **`class-folder-manifest.php`** — Reads, sanitizes (`wp_kses` / `sanitize_text_field`), syncs, and writes `manifest.json` via a revision check and locked local file replacement strictly within validated gallery directories (`AFGP_Storage::resolve_safe_gallery_dir()`), storing folder/image titles, descriptions, sorting mode, `custom_order`, and `sizes_meta`.
* **`class-image-sizes.php`** — Manages `small` and `medium` image variants, height/megapixel settings, variant detection, and regeneration.
* **`class-settings.php`** — Manages plugin options (`afgp_show_breadcrumb`, `afgp_show_subfolders`) and boolean flag parsing.
* **`class-gallery-theme-manager.php`** — Discovers, resolves, activates, configures, and renders bundled gallery themes, enqueuing theme styles and scripts and appending active lightbox output.
* **`class-lightbox-theme-manager.php`** — Discovers, resolves, activates, configures, and renders bundled lightbox themes (such as `glightbox`), building `data-afgp-lightbox-*` link attributes and enqueuing theme assets.
* **`class-theme-workspace-helper.php`** — Discovers bundled theme metadata and schemas and reads or updates per-theme settings options.
* **`class-frontend-shortcode.php`** — Registers and renders `[admiror_gallery]` (`path`, `gallery`, `lightbox`, `sort`, `breadcrumb`, `subfolders`) with strict path boundary checks (`realpath()`), multi-instance query isolation (`afgp_path`, `afgp_path_2`, ...), breadcrumb generation, and scroll-position preservation via `wp_register_script()` / `wp_add_inline_script()` / `wp_enqueue_script()`.

## Administration (`admin/`)

* **`class-admin-menu.php`** — Registers the top-level menu (`Admiror Folder Gallery` at position `81.9`) and submenus (`Galleries`, `Gallery Themes`, `Lightbox Themes`, `Settings`), enqueues admin CSS/JS (`afgp-admin`, `quicktags`) and localized config objects (`afgpAdminConfig`, `afgpGalleryThemesConfig`, `afgpLightboxThemesConfig`, `afgpSettingsConfig`), renders admin views.
* **Gallery, theme and settings controllers** register AJAX and form handlers independently. The uploader owns image and ZIP uploads.
* **`views/page-galleries.php`** — Admin gallery explorer view (upload/MP limits, navigation bar, breadcrumbs, shortcode copy control, toolbar, folder/image table with `S`/`M` variant previews, and details editor).
* **`views/page-gallery-themes.php`, `views/page-lightbox-themes.php`, & `views/page-themes-shared.php`** — Theme manager UI for activating bundled themes and editing per-theme settings with nonce protection; theme files cannot be uploaded or deleted in the admin.
* **`views/page-settings.php`** — Admin settings form (`afgp_save_settings` with `wp_nonce_field( 'afgp_save_settings_nonce' )`) for image variant heights, large image MP limit, and default breadcrumb/subfolder display.
* **`assets/css/admin.css` & `assets/js/` (shared utilities, gallery explorer, theme workspace and admin bootstrap)** — Admin styles and client-side explorer/theme manager interactivity.