# Flipbook Gallery Theme

Interactive page-flip book gallery theme powered by **StPageFlip (`page-flip`)**. Each image in the active folder is rendered as an individual page with an optional title, description, and page number below the image.

## Features

- **Responsive Book Layout:** Scales smoothly inside its container (`size: "stretch"`) and automatically switches to single-page portrait mode on narrower screens.
- **Hard Covers:** Optional hard cover behavior (`useCover`) for the first and last pages.
- **Page Metadata:** Toggle image title, image description, and page numbering independently.
- **Text Alignment:** Supports `left`, `center`, `right`, and `justify` alignment for titles and descriptions.
- **Full Navigation Support:** Includes folder breadcrumbs, folder header (title and description), subfolder chips, and previous/next page controls with page counter.

## Theme Settings (`theme.json`)

| Key | Type | Default | Description |
| :--- | :--- | :--- | :--- |
| `pageWidth` | `number` | `550` | Base width of a single page in pixels used to calculate aspect ratio. |
| `pageHeight` | `number` | `733` | Base height of a single page in pixels used to calculate aspect ratio. |
| `useCover` | `boolean` | `true` | Treats the first and last pages as hard covers (`data-density="hard"`). |
| `showTitle` | `boolean` | `true` | Displays the image title below the image. |
| `showDescription` | `boolean` | `true` | Displays the image description below the image. |
| `showPageNumber` | `boolean` | `true` | Displays the current page number (`current / total`) at the bottom of each page. |
| `textAlign` | `select` | `left` | Horizontal alignment for image title and description (`left`, `center`, `right`, `justify`). |

## Files

- `theme.json` — Theme manifest and configurable settings schema.
- `template.php` — Frontend markup renderer for breadcrumbs, subfolders, book pages, and controls.
- `script.js` — Initializes `St.PageFlip` instances and wires pagination buttons and page status updates.
- `style.css` — Layout, responsive book stage, page styling, and navigation controls.
- `page-flip.browser.min.js` — Bundled StPageFlip browser build.

## Third-Party Library & License

This theme bundles **StPageFlip (`page-flip`)** for the page-turning animation and touch/mouse interaction:

- **Library:** StPageFlip (`page-flip`)
- **Author:** Nodlik (https://github.com/Nodlik)
- **Repository:** https://github.com/Nodlik/StPageFlip
- **Documentation:** https://nodlik.github.io/StPageFlip/
- **License:** MIT License (GPLv2+ compatible)

### MIT License (StPageFlip)

```text
MIT License

Copyright (c) 2020 Nodlik

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.# Flipbook Gallery Theme

Interactive page-flip book gallery theme powered by **StPageFlip (`page-flip`)**. Each image in the active folder is rendered as an individual page with an optional title, description, and page number below the image.

## Features

- **Responsive Book Layout:** Scales smoothly inside its container (`size: "stretch"`) and automatically switches to single-page portrait mode on narrower screens.
- **Hard Covers:** Optional hard cover behavior (`useCover`) for the first and last pages.
- **Page Metadata:** Toggle image title, image description, and page numbering independently.
- **Text Alignment:** Supports `left`, `center`, `right`, and `justify` alignment for titles and descriptions.
- **Full Navigation Support:** Includes folder breadcrumbs, folder header (title and description), subfolder chips, and previous/next page controls with page counter.

## Theme Settings (`theme.json`)

| Key | Type | Default | Description |
| :--- | :--- | :--- | :--- |
| `pageWidth` | `number` | `550` | Base width of a single page in pixels used to calculate aspect ratio. |
| `pageHeight` | `number` | `733` | Base height of a single page in pixels used to calculate aspect ratio. |
| `useCover` | `boolean` | `true` | Treats the first and last pages as hard covers (`data-density="hard"`). |
| `showTitle` | `boolean` | `true` | Displays the image title below the image. |
| `showDescription` | `boolean` | `true` | Displays the image description below the image. |
| `showPageNumber` | `boolean` | `true` | Displays the current page number (`current / total`) at the bottom of each page. |
| `textAlign` | `select` | `left` | Horizontal alignment for image title and description (`left`, `center`, `right`, `justify`). |

## Files

- `theme.json` — Theme manifest and configurable settings schema.
- `template.php` — Frontend markup renderer for breadcrumbs, subfolders, book pages, and controls.
- `script.js` — Initializes `St.PageFlip` instances and wires pagination buttons and page status updates.
- `style.css` — Layout, responsive book stage, page styling, and navigation controls.
- `page-flip.browser.min.js` — Bundled StPageFlip browser build.

## Third-Party Library & License

This theme bundles **StPageFlip (`page-flip`)** for the page-turning animation and touch/mouse interaction:

- **Library:** StPageFlip (`page-flip`)
- **Author:** Nodlik (https://github.com/Nodlik)
- **Repository:** https://github.com/Nodlik/StPageFlip
- **Documentation:** https://nodlik.github.io/StPageFlip/
- **License:** MIT License (GPLv2+ compatible)

### MIT License (StPageFlip)

```text
MIT License

Copyright (c) 2020 Nodlik

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.