=== Admiror Folder Gallery ===
Contributors: igorkekeljevic, vasiljevski
Donate link: https://ko-fi.com/K2A82BI2XM
Tags: gallery, folder gallery, image gallery, lightbox, masonry
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create responsive WordPress galleries directly from folders of images in your uploads directory, complete with subfolder navigation and themes.

== Description ==

**Admiror Folder Gallery** lets you organize and publish image galleries directly from folders inside `wp-content/uploads/folder-gallery/` — without duplicating images into the WordPress Media Library or manually building gallery posts one by one.

Upload images or ZIP archives into folders, edit titles and descriptions per folder or image, and embed any gallery with a simple `[folder_gallery]` shortcode.

### Key Features

* **Folder-Based Management:** Browse, create, rename, copy, paste, and delete folders and images inside an intuitive two-pane admin explorer with keyboard shortcuts (`ArrowUp`, `ArrowDown`, `Enter`, `Backspace`, `Delete`, `F2`, `Ctrl/Cmd+C`, `Ctrl/Cmd+V`, `Ctrl/Cmd+S`).
* **Subfolder Navigation:** Visitors can navigate nested folders on the front end using built-in breadcrumbs and folder cards.
* **Automatic Image Variants & Memory Protection:** Generates `small` and `medium` height-constrained image variants automatically while skipping oversized images above a configurable megapixel threshold to prevent PHP memory exhaustion.
* **ZIP Archive Import:** Upload a `.zip` file directly into any folder in the explorer to extract images in bulk.
* **Customizable Gallery Themes:** Includes **Masonry**, **Swiper Carousel**, and **Simple** themes, plus support for installing custom gallery themes via ZIP.
* **Lightbox Support:** Includes **GLightbox** integration with configurable loop, zoom, drag, animation, and caption settings, plus support for custom lightbox themes.
* **Per-Item Metadata:** Store custom titles and rich descriptions for every folder and image in lightweight `manifest.json` files.

### Shortcode Usage

* `[folder_gallery]` — Displays the root `folder-gallery` directory using the active gallery theme.
* `[folder_gallery path="trips/greece"]` — Displays a specific subfolder inside `wp-content/uploads/folder-gallery/`.
* `[folder_gallery gallery="masonry"]` — Overrides the active gallery theme (`masonry`, `swiper`, `simple`, or a custom theme slug).
* `[folder_gallery lightbox="glightbox"]` — Overrides the active lightbox theme (`glightbox` or `none`).

### Third-Party Libraries

Admiror Folder Gallery bundles the following open-source libraries locally (no external CDN requests):

* **Masonry** (v4.2.2) by David DeSandro — Licensed under the MIT License (`gallery-themes/masonry/masonry.pkgd.min.js`).
* **Swiper** by Vladimir Kharlampidi — Licensed under the MIT License (`gallery-themes/swiper/swiper-bundle.min.js`, `gallery-themes/swiper/swiper-bundle.min.css`).
* **GLightbox** by Biati Digital — Licensed under the MIT License (`lightbox-themes/glightbox/glightbox.min.js`, `lightbox-themes/glightbox/glightbox.min.css`).

== Installation ==

1. Upload the `admiror-folder-gallery` folder to `/wp-content/plugins/`, or install the plugin ZIP file through **Plugins → Add New → Upload Plugin**.
2. Activate **Admiror Folder Gallery** through the **Plugins** menu in WordPress.
3. Open **Admiror Folder Gallery → Galleries** in the WordPress admin sidebar to create folders and upload images or ZIP archives.
4. Copy the generated `[folder_gallery]` shortcode and paste it into any page, post, or block.

== Frequently Asked Questions ==

= Where are gallery images stored? =

All galleries are stored inside `wp-content/uploads/folder-gallery/`. Each folder keeps its original images alongside generated `-fg-small` and `-fg-medium` variants and a `manifest.json` metadata file.

= Does Folder Gallery clutter the WordPress Media Library? =

No. Admiror Folder Gallery manages its own directory structure under `wp-content/uploads/folder-gallery/` independently from the Media Library.

= How does it handle very large high-resolution photos? =

Under **Folder Gallery → Settings**, you can set a **Large Image Limit (MP)** (default: `12 MP`). Images exceeding that resolution are flagged in the admin explorer and skipped during thumbnail generation so PHP does not run out of memory.

= Can I create my own gallery or lightbox theme? =

Yes. You can package a custom theme folder containing `theme.json`, `template.php`, `style.css`, and `script.js` into a `.zip` file and install it from **Folder Gallery → Gallery Themes** or **Folder Gallery → Lightbox Themes**.

== Screenshots ==

1. Two-pane Galleries Explorer with folder tree, image variant indicators, and live details editor.
2. Gallery Themes manager with live theme settings and shortcode generator.
3. Frontend Masonry gallery with folder cards, breadcrumbs, and GLightbox modal viewer.

== Changelog ==

= 0.1.0 =
* Initial public release.
* Added two-pane Folder Explorer with keyboard navigation, clipboard copy/paste, rename, and ZIP upload.
* Added automatic Small and Medium image variant generation with configurable megapixel memory guard.
* Added Masonry, Swiper Carousel, and Simple gallery themes plus GLightbox integration.
* Added `[folder_gallery]` shortcode with `path`, `gallery`, and `lightbox` attributes.

== Upgrade Notice ==

= 0.1.0 =
Initial release of Admiror Folder Gallery.
