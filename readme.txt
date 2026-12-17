=== Admiror Folder Gallery ===
Contributors: kekeljevic, vasiljevski
Tags: gallery, images, folders, lightbox, responsive
Requires at least: 7.1
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.3.1
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Create responsive image galleries from folders in uploads, with bundled layouts, lightboxes, sorting, and folder and image metadata.

== Description ==

Admiror Folder Gallery turns image folders in the WordPress uploads directory into responsive galleries. Choose from bundled gallery layouts and lightbox themes, display subfolders, and manage sorting and metadata.

= Features =

* Browse gallery folders and subfolders.
* Create galleries with the [admiror_gallery] shortcode.
* Choose bundled gallery themes and lightbox themes.
* Upload images or import gallery ZIP archives from the admin interface.
* Manage image previews, sorting, titles, and descriptions.

Gallery and lightbox themes are included in the plugin. New or updated themes are delivered as part of a plugin update; themes cannot be uploaded through the admin interface.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/admiror-folder-gallery` directory, or install the plugin through the WordPress Plugins screen.
2. Activate the plugin through the Plugins screen.
3. Add image folders through the plugin's Galleries screen.
4. Add the shortcode `[admiror_gallery path="trips"]` to a post or page, replacing `trips` with a folder in the gallery storage.
5. Select a bundled gallery theme and lightbox theme from the plugin's settings screens.

== Frequently Asked Questions ==

= Where do I put gallery images? =

Use the Galleries screen to upload images or import a ZIP archive. The plugin stores gallery content in its folder under `wp-content/uploads/admiror-folder-gallery/galleries/`.

= Can I upload or install a custom gallery or lightbox theme? =

No. Theme PHP and JavaScript files are not uploaded through WordPress. Themes are maintained in the plugin's `gallery-themes` or `lightbox-themes` directory and distributed through plugin updates.

= How do I select a theme for one gallery? =

Use the `gallery` and `lightbox` shortcode attributes, for example `[admiror_gallery path="trips" gallery="masonry" lightbox="glightbox"]`.

== Changelog ==

= 0.3.1 =
* Fix caption alignment markup in the Swiper gallery theme.
* Improve StPageFlip sizing and touch navigation.
* Harden gallery filesystem operations and report storage protection-file write failures.
* Update bundled theme and developer documentation.

= 0.3.0 =
* Add gallery and lightbox theme management and settings.
* Add gallery folder navigation, image metadata, sorting, uploads, and ZIP import.
