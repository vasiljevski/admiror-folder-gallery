# Admiror Folder Gallery — Architecture

## Root & Assets

* **`admiror-folder-gallery.php`** — Main plugin entry file containing the WordPress plugin header (name, version, author, license) that loads the core classes and initializes the plugin.
* **`README.md` / `LICENSE` / `index.html`** — Repository documentation, GPL license file, and an empty `index.html` to prevent direct directory listing on the server.
* **`gallery-themes/` & `lightbox-themes/`** — Built-in themes controlling gallery layout on the frontend and full-size image viewing inside the lightbox.
* **`public/`** — Public CSS, JavaScript, and assets enqueued on the frontend when a gallery shortcode is rendered.

## Plugin Core (`includes/`)

* **`class-plugin.php`** — Central plugin orchestrator; registers WordPress hooks, loads dependencies, and wires together admin, AJAX, and frontend components.
* **`class-storage.php`** — Manages the base gallery directory (`folder-gallery` inside `uploads`), validates paths, and checks write permissions and storage status.
* **`class-folder-scanner.php`** — Scans folders and images on disk, syncs them with `manifest.json`, and executes file and archive operations (image/ZIP imports, folder creation, copy/paste, renaming, deletion, and saving item details).
* **`class-uploader.php`** — Handles admin AJAX endpoints (`fg_upload_images`, `fg_upload_zip`), validates nonces and user capabilities, sanitizes upload payloads, and delegates file processing to `FG_Scanner`.
* **`class-folder-manifest.php`** — Reads, updates, and writes `manifest.json` inside each folder (storing titles, descriptions, selected sorting mode, and custom image order).
* **`class-image-sizes.php`** — Generates, updates, and deletes `small` and `medium` image variants, inspects megapixel dimensions, and flags oversized images.
* **`class-settings.php`** — Registers and persists general plugin settings (variant dimensions, megapixel limit, default themes, and gallery behavior).
* **`class-gallery-theme-manager.php`** — Loads, validates, and installs (including via ZIP upload) gallery layout themes.
* **`class-lightbox-theme-manager.php`** — Loads, validates, and installs themes for displaying enlarged images inside the lightbox viewer.
* **`class-theme-workspace-helper.php`** — Helper class for working with theme files and editing themes directly from the admin workspace editor.
* **`class-frontend-shortcode.php`** — Registers and renders the `[folder_gallery]` shortcode on the frontend based on the selected folder, sorting, and theme.

## Administration (`admin/`)

* **`class-admin-menu.php`** — Creates WordPress admin menu pages, enqueues admin CSS/JS assets, renders admin view templates, and handles explorer/theme AJAX and form actions.
* **`views/page-galleries.php`** — HTML/PHP template for the admin gallery file explorer (navigation bar, toolbar, folder/image table, and details panel for editing titles and descriptions).
* **`assets/js/admin.js`** — Client-side logic for the admin interface: folder navigation, AJAX calls for image/ZIP uploads, drag-and-drop sorting, keyboard shortcuts (Copy/Paste/Rename/Delete), and saving item details.