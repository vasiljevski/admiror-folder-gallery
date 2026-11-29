# Security Assessment

## Scope

This document summarizes a source-level security review of the PHP, JavaScript, CSS, theme metadata, and file-upload/theme-installation paths present in this repository. It is not a penetration test or a WordPress.org Plugin Check certification.

## Security summary

No concrete exploitable vulnerability was identified in the reviewed code. The implementation has several defense-in-depth controls:

- Admin and AJAX mutations require `manage_options`.
- Mutating AJAX and admin-post operations use WordPress nonces.
- Gallery storage operations enforce a realpath boundary.
- Relative gallery paths are normalized.
- Image uploads are limited to JPEG, PNG, WebP, and GIF and pass WordPress MIME checks.
- ZIP gallery imports reject archive traversal paths.
- Theme ZIP installation rejects traversal paths and requires one correctly named root theme folder.
- Manifest descriptions use an allowlisted KSES policy.
- Template output uses WordPress escaping helpers.
- The gallery storage root and created subfolders receive an `index.html` guard.
- Generated variants are excluded from normal gallery item discovery.

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| No findings | — | — | — | No concrete security issue identified in the source review | 8/10 |

## Controls by threat

### Authorization

All plugin menu pages and mutating AJAX handlers are gated with `manage_options`. The plugin is therefore an administrator-level file and theme workspace; it is not designed for editor or author role access.

Admin-post fallback handlers also verify capabilities and nonces. Frontend shortcode navigation is read-only and does not mutate content.

### Cross-site request forgery

Gallery explorer requests use `fg_scan_folder_nonce`. Theme operations use `fg_gallery_themes_nonce`, and settings use `fg_save_settings_nonce`.

Theme and settings handlers should remain nonce-protected. Avoid removing nonce checks or broadening AJAX registrations to unauthenticated users.

### Path traversal

Filesystem operations rely on `realpath()` and compare resolved paths against the resolved gallery or theme base. Folder names and file names use WordPress filename sanitization.

ZIP gallery imports reject absolute paths, Windows drive-prefixed paths, and `..` path components before extraction. Theme ZIP imports perform the same lexical traversal checks and require a single top-level folder.

### Arbitrary file upload

Image uploads use `wp_check_filetype_and_ext()` plus an allowed MIME map and `is_uploaded_file()`.

ZIP image imports:

- Validate ZIP entry paths.
- Extract outside the public gallery directory into a temporary directory.
- Re-scan recursively.
- Import only supported image files and sanitized subfolders.

Theme ZIP installation writes to the plugin's theme directories. Because it can extract additional file types and PHP files, the capability boundary is critical: only trusted administrators with `manage_options` should have access to theme installation.

### Cross-site scripting

Folder and image metadata is sanitized before writing and before output. HTML descriptions are restricted to plain paragraphs, formatting, lists, blockquotes, simple spans, and links.

Most admin/front templates escape text and URLs/attributes. Theme templates are PHP code and must be maintained as trusted plugin code. A malicious or compromised theme can execute PHP and bypass template escaping, so theme ZIP installation is equivalent to installing executable server-side code.

### Directory listing

The plugin adds `index.html` files to the base and newly created folders. This is a benign guard, but the plugin cannot guarantee protection if the server is not configured to serve or honor index files.

## Medium/low residual risks

These items were not classified as confirmed vulnerabilities but are security-relevant design considerations:

1. **Theme PHP trust boundary:** Theme archives can add executable PHP under a server path and themes are included by name during rendering. Installation should remain restricted to trusted administrators.
2. **ZIP bomb/resource exhaustion:** ZIP imports validate paths but do not explicitly enforce archive entry count or decompressed-size limits.
3. **Large ZIP/timeouts:** Theme/gallery ZIP imports can consume disk, CPU, or time. WordPress upload limits and hosting limits are the only broad guards for the gallery ZIP path.
4. **Filename collisions and overwrite behavior:** Some operations have name-conflict protection; copy/paste uses generated unique names. Existing assets should not be overwritten unintentionally.
5. **Symlinks:** Realpath checks prevent out-of-base resolution for existing symlinks, but post-check TOCTOU changes and symlinked destinations can remain hosting-specific risks.
6. **Directly served original images:** The plugin stores public images under `wp-content/uploads`; generated variants do not hide or watermark originals.
7. **No audit log:** Administrative actions are not written to a dedicated plugin audit log.
8. **No automated test suite:** Security regressions can pass undetected without focused unit/integration tests.

## Recommended security operating practices

- Keep WordPress, PHP, and server extensions current.
- Restrict `manage_options` to fully trusted users.
- Disable theme installation if administrators do not need it.
- Review custom themes as server-executable code.
- Add server-side ZIP decompression limits if gallery/theme imports are exposed in a high-risk environment.
- Store uploads on normal WordPress storage that is included by backups.
- Configure the web server to prevent PHP execution in `wp-content/uploads/folder-gallery/`, while allowing static image delivery.
- Restrict directory listing at the web-server level.
- Back up the gallery directory and manifests before bulk operations.
