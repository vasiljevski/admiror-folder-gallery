// Folder Gallery Admin Scripts
(function (window, document) {
	'use strict';

	var copyTextWithFeedback = window.AFGPAdmin.copyTextWithFeedback;
	var initGalleryExplorer = window.AFGPAdmin.initGalleryExplorer;
	var initThemeManagerWorkspace = window.AFGPAdmin.initThemeManagerWorkspace;

	function initSettingsShortcodeCopy() {
		var config = window.afgpSettingsConfig || {};
		var i18n = config.i18n || {};
		var copyButtons = document.querySelectorAll('.afgp-copy-shortcode-btn[data-copy-target]');
		if (!copyButtons.length) {
			return;
		}
		copyButtons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var targetId = btn.getAttribute('data-copy-target');
				var targetEl = targetId ? document.getElementById(targetId) : null;
				if (!targetEl) {
					return;
				}
				var text = targetEl.value !== undefined ? targetEl.value : targetEl.textContent;
				copyTextWithFeedback(String(text || '').trim(), btn, i18n);
			});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		initGalleryExplorer();

		initThemeManagerWorkspace({
			prefix: 'afgp-gt',
			configGlobal: 'afgpGalleryThemesConfig',
			storageKey: 'afgp_gallery_themes_left_ratio',
			folderPrefix: 'gallery-themes/',
			shortcodeAttr: 'gallery',
			actions: {
				activate: 'afgp_activate_gallery_theme',
				saveSettings: 'afgp_save_gallery_theme_settings',
				installZip: 'afgp_install_gallery_theme_zip',
				deleteTheme: 'afgp_delete_gallery_theme',
			},
		});

		initThemeManagerWorkspace({
			prefix: 'afgp-lt',
			configGlobal: 'afgpLightboxThemesConfig',
			storageKey: 'afgp_lightbox_themes_left_ratio',
			folderPrefix: 'lightbox-themes/',
			shortcodeAttr: 'lightbox',
			actions: {
				activate: 'afgp_activate_lightbox_theme',
				saveSettings: 'afgp_save_lightbox_theme_settings',
				installZip: 'afgp_install_lightbox_theme_zip',
				deleteTheme: 'afgp_delete_lightbox_theme',
			},
		});

		initSettingsShortcodeCopy();
	});
})(window, document);
