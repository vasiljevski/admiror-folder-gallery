# Administrator Guide

## Installation

1. Place the plugin in `wp-content/plugins/admiror-folder-gallery/`.
2. Activate **Admiror Folder Gallery** in WordPress.
3. Open **Admiror Folder Gallery** in the WordPress admin menu.
4. The plugin creates `wp-content/uploads/folder-gallery/` on activation or when the galleries page is opened.

No database tables are created. Plugin state is stored in WordPress options and gallery state is stored on disk.

## Gallery explorer

The **Galleries** page is a master/detail file explorer.

### Navigate

- Click a folder to open it.
- Use the breadcrumb trail or Back button to move upward.
- The Copy shortcode button copies a shortcode for the current folder.

### Upload images

Use **New Image** and select one or more files. Supported formats:

- JPEG
- PNG
- WebP
- GIF

WordPress's upload limit applies. The plugin also reports configured variant limits and dimensions.

### Upload a ZIP

Use **Upload ZIP** to import a folder structure containing images.

The import:

- Recreates supported subfolders.
- Imports supported image types.
- Sanitizes folder and file names.
- Generates variants where size and megapixel limits permit.

Unsafe paths and unsupported/metadata files are skipped or rejected.

### Create and organize folders

Use **New Folder** to create a subfolder.

Folders and files support:

- Rename.
- Copy.
- Paste.
- Delete.
- Multi-selection for copy and delete operations.

Copying a folder recursively copies manifests and image metadata. Pasting generated variants as standalone files is blocked.

### Edit title and description

Select exactly one folder or image to edit:

- Plain-text title.
- Restricted HTML description.

Descriptions support a small set of formatting tags. Unsupported tags are stripped.

Changes are saved to `manifest.json`. Unsaved changes trigger a discard prompt.

### Generate variants

Use **Generate Sizes** in the current folder to force-regenerate small and medium variants.

Variants are created from the original source image. Images above the configured megapixel limit are skipped.

## Themes

### Gallery themes

Open **Gallery Themes** to:

- Activate a theme.
- Edit theme settings.
- Install a theme ZIP.
- Delete a non-active theme.

The active theme is the default for shortcodes that omit `gallery`.

### Lightbox themes

Open **Lightbox Themes** to:

- Activate a lightbox.
- Configure lightbox settings.
- Install a lightbox theme ZIP.
- Delete a non-active theme.

Use `lightbox="none"` in a shortcode to disable the lightbox for that gallery.

## Settings

Open **Settings** to configure:

- Small variant maximum height.
- Medium variant maximum height.
- Maximum source megapixels allowed for variant generation.

Changing settings does not rewrite every variant immediately. Use **Generate Sizes** for folders that must be refreshed, or let normal folder scanning replace missing variants.

## Shortcodes

Default:

```text
[folder_gallery]
```

Start at a subfolder:

```text
[folder_gallery path="events/2026"]
```

Override gallery theme:

```text
[folder_gallery path="events" gallery="masonry"]
```

Disable lightbox:

```text
[folder_gallery lightbox="none"]
```

Select lightbox:

```text
[folder_gallery lightbox="glightbox"]
```

Attributes are sanitized and themes falling back to active defaults are subject to theme discovery.

## Operational notes

- Back up `wp-content/uploads/folder-gallery/` before destructive operations.
- Keep a source image for every generated variant; variants are derived files.
- External changes to the folder should be followed by an admin scan or frontend render, which reads source state and can sync manifests.
- Images above the configured megapixel limit remain in the gallery but do not receive variants.
- Theme installation is an administrator/trusted-code operation.
