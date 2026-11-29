# Theme Development

## Theme types

The plugin supports two theme families:

- Gallery themes under `gallery-themes/<slug>/`.
- Lightbox themes under `lightbox-themes/<slug>/`.

A theme folder must contain `template.php`. Theme discovery reads optional `theme.json` metadata.

## Gallery theme package

```text
gallery-themes/example/
|-- theme.json
|-- template.php
|-- style.css
`-- script.js
```

Example `theme.json`:

```json
{
  "name": "Example",
  "description": "Example gallery layout",
  "version": "1.0.0",
  "author": "Your Name",
  "styles": ["style.css"],
  "scripts": ["script.js"],
  "script_deps": ["jquery"],
  "settings": {
    "columns": {
      "type": "number",
      "label": "Columns",
      "default": 3,
      "min": 1,
      "max": 6,
      "step": 1
    }
  }
}
```

Theme names and slugs are sanitized. ZIP installation requires a lowercase root folder containing only lowercase letters, numbers, or underscores.

## Gallery template contract

The gallery template receives `$gallery_data`:

```php
$breadcrumbs = $gallery_data['breadcrumbs'];
$folders     = $gallery_data['folders'];
$images      = $gallery_data['images'];
$theme       = $gallery_data['theme'];
$theme_settings = $gallery_data['theme_settings'];
$lightbox    = $gallery_data['lightbox'];
```

The standardized image array includes:

- `name`
- `title`
- `description`
- `url`
- `path`
- `variants`

The standardized folder array includes:

- `name`
- `title`
- `description`
- `path`
- `url`

The root HTML should guard against direct access with `ABSPATH`.

Use WordPress escaping functions:

- `esc_html()`, `esc_attr()`, `esc_url()`.
- `wp_kses_post()` for already restricted rich text if appropriate.
- `sanitize_key()` for identifiers.

## Lightbox link attributes

Gallery themes should call:

```php
FG_Lightbox_Theme_Manager::get_link_attributes(
    $image,
    $gallery_data
);
```

The result is an HTML attribute string. Themes can also output their own data attributes, but the helper provides the normalized title, description, source URL, and gallery group.

## Lightbox theme package

```text
lightbox-themes/example/
|-- theme.json
|-- template.php
|-- style.css
`-- script.js
```

The lightbox template receives `$lightbox_data`:

- `group_id`
- `images`
- `theme`
- `settings`

Lightbox scripts can bind to elements and `data-fg-lightbox-*` attributes produced by the theme integration.

## Settings schema

Supported field types:

- `boolean`
- `text`
- `number`
- `select`

Select options use a string-keyed JSON object. Number fields support `min`, `max`, and `step`. Every field requires a `default`.

Settings are stored and sanitized against this schema. Theme templates must not evaluate settings as code or inject raw CSS/HTML.

## Asset loading

Theme styles and scripts are enqueued with WordPress asset APIs. Scripts run in the footer.

Use `theme.json`:

- `styles`: array of relative CSS files.
- `scripts`: array of relative JavaScript files.
- `script_deps`: WordPress script handle dependencies.

`masonry` and `glightbox` are existing examples of dependency and settings integration.

## Security rules

- Treat themes as server-executable PHP.
- Never include ZIP-provided PHP files outside the expected template pattern.
- Escape all dynamic values.
- Do not accept arbitrary URLs in settings and output without `esc_url()`.
- Do not execute setting values or filenames as code.
- Do not use unsanitized `$_GET`, `$_POST`, or filesystem paths.
- Keep theme settings within the schema allowlist.
- Do not ship secrets or API keys in theme JavaScript.
