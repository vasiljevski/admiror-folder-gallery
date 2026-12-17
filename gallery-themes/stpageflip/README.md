# Flipbook Gallery Theme

Interactive page-flip book gallery powered by **StPageFlip (`page-flip`)**. Each image in the active folder is rendered as an individual page with an optional title, description, and page number.

## Features

- Responsive book layout using StPageFlip's `stretch` sizing and automatic single-page portrait mode on narrow screens.
- Optional hard covers for the first and last pages.
- Configurable page width and height, title, description, page number, text alignment, and bottom navigation.
- Folder breadcrumbs, folder header, and subfolder navigation.
- Touch and mouse page-turn interaction.

## Theme settings (`theme.json`)

| Key | Type | Default | Description |
| :--- | :--- | :--- | :--- |
| `pageWidth` | `integer` | `550` | Reference width of a single page in pixels. |
| `pageHeight` | `integer` | `733` | Reference height of a single page in pixels. |
| `useHardcover` | `boolean` | `false` | Treats the first and last pages as rigid hard covers. |
| `startFromRight` | `boolean` | `true` | Starts the book with the first page on the right. |
| `showTitle` | `boolean` | `true` | Displays the image title. |
| `showDescription` | `boolean` | `true` | Displays the image description. |
| `showPageNumber` | `boolean` | `true` | Displays the page number on each page. |
| `textAlign` | `select` | `left` | Alignment for titles and descriptions: `left`, `center`, `right`, or `justify`. |
| `showNavigation` | `boolean` | `true` | Displays previous/next buttons and the page counter below the flipbook. |
| `pagePadding` | `string` | `16px` | Inner page padding, such as `16px`, `1rem`, or `0`. |
| `pageColor` | `string` | `#ffffff` | Page background color. |

## Files

- `theme.json` — Theme manifest and configurable settings schema.
- `template.php` — Frontend markup for breadcrumbs, subfolders, pages, and controls.
- `script.js` — Initializes `St.PageFlip` and updates navigation controls.
- `style.css` — Layout, responsive book stage, page styling, and navigation controls.
- `page-flip.browser.js` — Bundled StPageFlip browser build.

## Third-party library and license

This theme bundles **StPageFlip (`page-flip`)** for page-turn animation and touch/mouse interaction:

- **Author:** Nodlik (https://github.com/Nodlik)
- **Repository:** https://github.com/Nodlik/StPageFlip
- **Documentation:** https://nodlik.github.io/StPageFlip/
- **License:** MIT License (GPLv3 compatible)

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
```
