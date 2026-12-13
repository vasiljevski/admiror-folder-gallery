# Developing a gallery theme

## Try a custom theme

Copy [examples/contact-sheet](examples/contact-sheet) into the WordPress uploads directory under `admiror-folder-gallery/gallery-themes/contact-sheet/`. Open Gallery Themes and preview it on a page with the shortcode below. Replace `trips` with an existing gallery path.

```text
[admiror_gallery path="trips" gallery="contact-sheet" lightbox="none" subfolders="0"]
```

Discovery uses the directory name as the slug and requires a file named `template.php`. Use a unique lowercase slug. When a bundled theme version increases, synchronization replaces the matching uploads folder. Keep custom themes in separate directories under version control. The admin ZIP installer accepts metadata and images only. Deploy executable templates, CSS and JavaScript through your normal site deployment process.

The same layout works in `admiror-folder-gallery/lightbox-themes/<slug>/`. See the [GLightbox implementation](lightbox-themes/glightbox) for a complete example. Use the gallery or lightbox admin screen to activate a default. The shortcode attributes `gallery` and `lightbox` select themes for one instance. The `sort`, `subfolders` and `breadcrumb` attributes override folder or site defaults.

## Metadata and settings

Use [theme.json](examples/contact-sheet/theme.json) for the name, version, author, description and settings. Increment the version when assets change. Declare theme-relative paths in the ordered `styles` and `scripts` lists. The conventional filenames are `style.css` and `script.js`. Declare registered WordPress script handles in `script_deps`. Optional screenshots use `screenshot.png`, `screenshot.jpg` or `screenshot.webp`. Set `supports_lightbox` to false for a gallery that never opens a lightbox.

Each settings key passes through WordPress `sanitize_key`, so use lowercase identifiers. A field takes `type`, `label`, `description` and `default`. The workspace generates the controls and stores settings separately for each theme.

| Type | Additional fields |
| --- | --- |
| text, boolean | Use a string or JSON boolean default |
| integer, number | Optional min, max and positive step |
| select | Use an options map from value to label, or a list of value and label objects |

## Gallery template

The template runs once per shortcode with a local `$gallery_data` array. Use local variables or a closure so multiple galleries can render on the same page. Escape URLs with `esc_url`, attributes with `esc_attr`, plain text with `esc_html` and descriptions with `wp_kses_post`.

| Keys | Contents |
| --- | --- |
| instance_id, group_id, query_key | Unique instance number, lightbox grouping identifier and navigation parameter |
| root_path, current_path, sorting | Gallery-relative paths and effective sort mode |
| show_breadcrumb, show_subfolders | Effective display flags |
| current_folder | name, path, title and description |
| breadcrumbs | Ordered entries with label, path, url and current |
| folders | Entries with name, title, description, path, url and mtime |
| images | Ordered entries with name, title, description, path, url, ext, mtime and variants |
| theme, theme_settings | Selected slug, name and version plus resolved settings |
| requested_lightbox, lightbox, lightbox_settings | Requested override, resolved slug and settings |

Each image has `small` and `medium` variants with `exists`, `url`, `width` and `height`. Fall back to the original URL when a preview is missing. The helper `AFGP_Image_Sizes::responsive_attributes()` prints srcset and sizes when two different preview widths exist. Preserve the full image URL as the link target.

## Lightbox integration

Use the [masonry template](gallery-themes/masonry/template.php) as a reference. Its wrapper uses the class `afgp-gallery`, `data-afgp-gallery-id` for the group and `data-afgp-lightbox` for the selected provider. The method `AFGP_Lightbox_Theme_Manager::get_link_attributes( $image, $gallery_data )` supplies item attributes for each image link.

The lightbox template receives `$lightbox_data` with `group_id`, `images`, `theme` and `settings`. Scope initialization to the group, support keyboard dismissal and return focus to the activating link. Verify with two galleries on one page, a missing preview and a folder with no images.
