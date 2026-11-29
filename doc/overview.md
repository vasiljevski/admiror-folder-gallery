# Admiror Folder Gallery Overview

## Purpose

Admiror Folder Gallery is a WordPress plugin that renders responsive image galleries from folders stored in:

`wp-content/uploads/folder-gallery/`

The plugin provides:

- A WordPress admin file-explorer for uploading and organizing images.
- Nested folder navigation.
- Automatic small and medium image variants.
- Folder and image titles/descriptions stored in `manifest.json`.
- A `[folder_gallery]` shortcode for frontend rendering.
- Selectable gallery and lightbox themes.
- ZIP import for galleries and themes.

The plugin's current implementation is version `0.1.0`, requires WordPress `6.0+`, and requires PHP `7.4+`.

## Does it fit the purpose?

Yes. The code is purpose-built around its stated goal: it keeps source images and metadata in a predictable uploads subdirectory, creates derived image sizes, exposes a restricted admin workspace, and provides themeable frontend output. The main data flow is coherent and the plugin avoids using the WordPress Media Library as a metadata database.

The implementation is a good fit for:

- Client-managed folder galleries.
- Curated image collections.
- Sites that need a small set of server-side generated thumbnail sizes.
- Administrators who prefer a file-browser interface.

It is less suitable out of the box for:

- Very large libraries requiring database-backed search/pagination.
- Untrusted visitors uploading or managing files.
- Multi-author permissions below the WordPress `manage_options` capability.
- Distributed storage or object-storage-only WordPress installations.
- Applications requiring a REST API or Media Library integration.

## Runtime flow

1. WordPress loads `admiror-folder-gallery.php`.
2. The entry point defines plugin constants and loads storage/plugin classes.
3. `FG_Plugin::run()` loads dependencies.
4. On admin requests, `FG_Admin_Menu` registers menu pages and `wp_ajax_*` handlers.
5. `FG_Frontend_Shortcode` registers `[folder_gallery]`.
6. Shortcode rendering validates a gallery root and optional subfolder, reads manifests, gathers variants, and delegates HTML to a gallery theme.
7. The gallery theme delegates lightbox attributes/rendering to the active lightbox theme.

## Storage layout

```text
wp-content/uploads/folder-gallery/
|-- index.html
|-- manifest.json
|-- photo.jpg
|-- photo-fg-small.jpg
|-- photo-fg-medium.jpg
`-- subfolder/
    |-- index.html
    |-- manifest.json
    `-- photo.jpg
```

`manifest.json` is a per-directory JSON file with:

- Folder title and sanitized HTML description.
- Heights recorded for generated variants.
- Image-title and image-description entries keyed by image filename.

Generated variants use `-fg-small` and `-fg-medium` filename suffixes and are excluded from normal gallery item discovery.

## Main capabilities

### Admin gallery explorer

Administrators can:

- Browse folders.
- Upload JPEG, PNG, WebP, and GIF images.
- Upload and import `.zip` archives.
- Create and rename folders/items.
- Copy/paste items.
- Delete items.
- Edit titles and restricted HTML descriptions.
- Inspect dimensions and megapixel warnings.
- Regenerate image variants.
- Copy folder-specific shortcodes.

### Frontend gallery

The shortcode supports:

- `path`: restricts the gallery to a folder and descendants.
- `gallery`: overrides the gallery theme.
- `lightbox`: selects a lightbox theme or disables it with `none`, `off`, or `false`.

Multiple shortcodes on one page receive separate query keys and counters.

## Bundled themes

Gallery themes:

- `simple`: tabular gallery.
- `masonry`: responsive card masonry layout.
- `swiper`: full-width carousel.

Lightbox themes:

- `glightbox`: GLightbox-based modal viewer.

## Repository map

- `admiror-folder-gallery.php`: plugin bootstrap, constants, activation hook, plugin links.
- `includes/`: storage, scanning, manifests, image sizing, themes, and shortcode logic.
- `admin/`: admin menu, AJAX handlers, assets, and page templates.
- `public/`: public asset placeholders and reserved frontend class file.
- `gallery-themes/`: bundled gallery themes.
- `lightbox-themes/`: bundled lightbox themes.

