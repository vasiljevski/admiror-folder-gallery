# Swiper Carousel Theme

Responsive carousel and slider gallery theme powered by **Swiper** (`swiper`). Displays folder images as slides with optional titles, descriptions, navigation arrows, pagination dots, autoplay, loop mode, and configurable text alignment.

## Features

- **Responsive Slider Layout:** Adapts slide count and spacing across breakpoints with optional automatic height (`autoHeight`).
- **Navigation & Pagination:** Toggle previous/next navigation arrows and pagination indicators (`bullets`, `fraction`, `progressbar`).
- **Playback Controls:** Optional `autoplay` and `loop` behavior.
- **Slide Metadata:** Toggle image title and description independently, with `left`, `center`, `right`, and `justify` text alignment.
- **Full Navigation Support:** Includes folder breadcrumbs, folder header (title and description), and subfolder chips.

## Files

- `theme.json` — Theme manifest and configurable settings schema.
- `template.php` — Frontend markup renderer for breadcrumbs, subfolders, slides, and controls.
- `script.js` — Initializes Swiper instances with configured options.
- `style.css` — Layout, slide styling, alignment rules, and navigation/pagination styles.
- Bundled Swiper JS/CSS assets (`swiper-bundle.min.js` / `swiper-bundle.min.css`).

## Third-Party Library & License

This theme uses **Swiper** for touch/mouse slider and carousel functionality:

- **Library:** Swiper (`swiper`)
- **Author:** Vladimir Kharlampidi (`nolimits4web`)
- **Website:** https://swiperjs.com
- **Repository:** https://github.com/nolimits4web/swiper
- **License:** MIT License (GPLv2+ compatible)

### MIT License (Swiper)

```text
MIT License

Copyright (c) 2019 Vladimir Kharlampidi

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