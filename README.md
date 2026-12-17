# Admiror Folder Gallery
* Contributors: [Igor Kekeljevic](https://github.com/kekeljevic), [Nikola Vasiljevski](https://github.com/vasiljevski)
* Tags: gallery, folder, images, lightbox, responsive
* Requires at least: 7.1
* Tested up to: 7.2
* Requires PHP: 7.4
* Stable tag: 0.3.1
* Donate link: https://ko-fi.com/F7W62BDISX
* License: GPLv3 or later
* License URI: https://www.gnu.org/licenses/gpl-3.0.html

Create responsive galleries directly from image folders in uploads with gallery themes, lightbox themes, sorting, and metadata manifests.

## Description

Free and open-source WordPress plugin that creates responsive galleries directly from folders of images in `wp-content/uploads/`.

* **Website:** https://admiror-design-studio.com/
* **Support the project (Ko-fi):** https://ko-fi.com/F7W62BDISX

## Installation

1. Upload the plugin folder to `/wp-content/plugins/` or install it through WordPress.
2. Activate **Admiror Folder Gallery** in the Plugins menu.
3. Manage folders, images, bundled themes, and settings from the **Admiror Folder Gallery** admin menu. Theme files are shipped with plugin updates; the admin interface does not accept theme uploads.
## Original filenames

Reserve the suffixes `-afgp-small` and `-afgp-medium` before the extension for generated previews. Rename matching originals before uploading or copying them into storage. ZIP import and scans skip these names, and regeneration may replace them.

## Regression checks

Run `php tests/regression.php` with ext-zip and `php tests/themes.php` from the plugin root. These CLI tests use temporary storage and WordPress stand-ins. They check archive contents, gallery operations, metadata, shortcodes and theme activation. Run upload and import checks on a WordPress site to exercise HTTP file handling.

### Compatibility checks

The [CI workflow](.github/workflows/compatibility.yml) targets WordPress 7.1 with MySQL, PHP 7.4, 8.2 and 8.4, and both GD and Imagick. It also runs browser tests in Chromium, Firefox and WebKit. Consult the job results for each commit.

- Point `AFGP_WP` at a disposable installed WordPress root and run `php tests/wordpress.php`. The plugin initializes storage and loads bundled themes from its plugin directory. GD creates the fixture. Set `AFGP_EDITOR` to `gd` or `imagick` to select the resize implementation.
- Run `node tests/admin.cjs` and `node tests/vendor.cjs` with Node 24.
- Install playwright-core 1.66.0 and its selected browser, then run `node tests/browser.cjs`. The default engine is Chromium. Set `BROWSER_ENGINE` to change it or `BROWSER_CHANNEL=msedge` to use installed Edge. Set `PHP_BINARY` if PHP is outside PATH.
- Run `php tests/render.php 500` to time four templates with 500 synthetic images each, excluding WordPress startup, filesystem scans and browser rendering.

## WordPress.org release package

Keep development documentation, examples, and tests in the GitHub repository. Install WP-CLI's `wp-cli/dist-archive-command` package, then use `wp dist-archive` to build the WordPress.org archive from `.distignore`. Run Plugin Check against that archive rather than the full development checkout.

See the [theme developer guide](THEMES.md), [architecture](ARCHITECTURE.md) and [bundled dependency notices](THIRD_PARTY.txt).
