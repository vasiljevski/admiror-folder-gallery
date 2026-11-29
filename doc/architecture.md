# Architecture

## Class responsibilities

| Class | Responsibility |
|---|---|
| `FG_Storage` | Resolves the gallery base directory and public URL; creates the root directory and index guard. |
| `FG_Plugin` | Loads plugin dependencies and initializes admin/frontend hooks. |
| `FG_Scanner` | Performs admin filesystem operations: scan, delete, upload, ZIP import, copy/paste, rename, and detail save. |
| `FG_Manifest` | Reads/writes and sanitizes per-folder `manifest.json` metadata. |
| `FG_Image_Sizes` | Inspects image dimensions, validates limits, generates variants, renames/deletes variants. |
| `FG_Frontend_Shortcode` | Validates shortcode roots/subfolders and builds standardized gallery data. |
| `FG_Gallery_Theme_Manager` | Discovers, activates, configures, installs, renders, and deletes gallery themes. |
| `FG_Lightbox_Theme_Manager` | Discovers, activates, configures, installs, renders, and attributes lightbox themes. |
| `FG_Theme_Workspace_Helper` | Shared theme discovery, settings schema parsing, ZIP installation, and theme deletion. |
| `FG_Admin_Menu` | Registers WordPress admin pages/AJAX routes and renders admin views. |

## Bootstrap

`admiror-folder-gallery.php`:

1. Verifies `ABSPATH`.
2. Defines version, filesystem path, and plugin URL constants.
3. Loads storage and plugin classes.
4. Registers storage initialization on activation.
5. Runs `FG_Plugin`.
6. Adds plugin-row and plugin-list branding.

Dependency loading is centralized in `FG_Plugin::load_dependencies()`. The admin menu is initialized only for admin requests, while the shortcode is initialized for all plugin-enabled WordPress requests.

## Gallery storage boundary

Most filesystem operations follow the same pattern:

1. Resolve `FG_Storage::get_base_dir()`.
2. Resolve the requested target path.
3. Use `realpath()` for the base and target.
4. Confirm the target equals or is beneath the real base directory.
5. Reject invalid paths, files, or folder names.

Frontend subfolder navigation also validates that the selected subfolder remains beneath the shortcode's root.

This boundary uses real filesystem paths, so it addresses symlinks and `..` traversal rather than relying only on string cleaning.

## Manifest model

The manifest format is versioned and contains:

```json
{
  "version": 1,
  "title": "Folder title",
  "description": "<p>Folder description</p>",
  "sizes_meta": {
    "small_height": 320,
    "medium_height": 900
  },
  "images": {
    "photo.jpg": {
      "title": "Image title",
      "description": "<p>Image description</p>"
    }
  }
}
```

Reading a manifest:

- Unsupported image keys are ignored.
- Image names are reduced with `basename()`.
- Titles use `sanitize_text_field()`.
- Descriptions use `wp_kses()` with a deliberately narrow tag/attribute allowlist.
- Missing image entries are added when syncing against actual files.
- Removed files are pruned during sync.

## Image variant pipeline

Variant configuration options:

- Small height: `50-4000` px, default `320`.
- Medium height: `50-4000` px, default `900`.
- Large-image limit: `8/12/16/24/32/48` MP, default `12`.

For each source image:

1. Skip names that are already generated variants.
2. Skip files beyond the configured megapixel limit.
3. Preserve images shorter than/equal to the target height by copying instead of resizing.
4. Generate the medium variant from the original.
5. Prefer generating the small variant from the medium variant to reduce memory use.
6. Immediately release image editor objects and run garbage collection.

Variant processing is not an image security analyzer. Upload validation verifies WordPress MIME/extension checks and content type, and the image editor is only invoked after those checks.

## Shortcode rendering

The normalized gallery payload includes:

- Instance/query keys.
- Root, current, and breadcrumb paths.
- Folder and image arrays.
- Manifest-derived titles/descriptions.
- Small/medium variant URLs.
- Gallery/lightbox theme slugs and settings.

Themes receive `$gallery_data` and may use:

- `FG_Lightbox_Theme_Manager::get_link_attributes()` for standardized lightbox attributes.
- Standard WordPress escaping/localization functions.
- Theme settings under `$gallery_data['theme_settings']` or `$gallery_data['lightbox_settings']`.

## Theme discovery

A theme directory is valid only when it contains `template.php` and, for discovery, `theme.json` is optional. Theme metadata is read and sanitized from JSON. If no manifest is present, discovery uses fallback name/version values.

Theme assets must be declared in `theme.json` or default to `style.css`/`script.js` when they exist. Relative asset paths are resolved and URL-encoded.

Theme settings support:

- `boolean`
- `text`
- `number`
- `select`

Settings are stored under per-theme WordPress options and re-sanitized against their schema before use.

## Admin request path

Admin operations use:

- A dedicated nonce for gallery explorer requests.
- A dedicated nonce for theme admin requests.
- `manage_options` authorization.
- AJAX or `admin-post.php` handlers.
- JSON or redirect responses.

Theme, settings, and core image operations do not expose WordPress REST endpoints.
