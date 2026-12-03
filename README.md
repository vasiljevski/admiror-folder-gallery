# Admiror Folder Gallery

Free and open-source WordPress plugin (`GPLv2 or later`) that creates responsive galleries directly from folders of images in `wp-content/uploads/folder-gallery/`.

- **Website:** https://wordpress-folder-gallery.com
- **Support the project (Ko-fi):** https://ko-fi.com/F7W62BDISX

## Documentation

Comprehensive implementation and maintenance documentation is available in the [doc](./doc) directory:

- [Overview](./doc/overview.md)
- [Architecture](./doc/architecture.md)
- [Security assessment](./doc/security.md)
- [Administrator guide](./doc/admin-guide.md)
- [Theme development](./doc/theme-development.md)
- [PHP API reference](./doc/api-reference.md)

## Potential improvements

- Add PHPUnit and WordPress integration tests for filesystem operations, shortcodes, uploads, and theme management.
- Add ZIP decompression limits for archive entry count and total decompressed size.
- Add explicit byte limits for gallery ZIP imports and theme ZIP uploads.
- Add database-backed indexing and pagination for very large galleries.
- Optionally integrate folders with the WordPress Media Library.
- Add REST API endpoints only if external gallery management is required.
- Add formal theme development validation and schema documentation.
- Add caching for directory scans and manifest reads.
- Add an audit log for uploads, deletions, renames, settings changes, and theme changes.
- Document server configuration that prevents PHP execution in the gallery upload directory.

## Residual security considerations

- Theme installation is effectively a trusted-code operation because themes contain executable PHP templates.
- Gallery and theme ZIP imports need host-level decompression and disk-usage limits to reduce ZIP-bomb or resource-exhaustion risks.
- Gallery files are stored under WordPress uploads and original images remain publicly downloadable.
- Existing symlinks and rapid filesystem changes can introduce hosting-specific race or TOCTOU risks.
- The plugin has no dedicated audit log.
- No automated test suite is currently included, so filesystem and security behavior should be covered by future integration tests.

