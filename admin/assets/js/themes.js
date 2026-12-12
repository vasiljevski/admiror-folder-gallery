// Folder Gallery Admin Scripts
(function (window, document) {
	'use strict';

	var escapeHtml = window.AFGPAdmin.escapeHtml;
	var escapeAttr = window.AFGPAdmin.escapeAttr;
	var parseJsonResponse = window.AFGPAdmin.parseJsonResponse;
	var postAjax = window.AFGPAdmin.postAjax;
	var copyTextWithFeedback = window.AFGPAdmin.copyTextWithFeedback;
	var initPanelResizer = window.AFGPAdmin.initPanelResizer;

	function initThemeManagerWorkspace(options) {
		var opts = options || {};
		var prefix = opts.prefix || 'afgp-gt';
		var workspace = document.getElementById(prefix + '-workspace');
		if (!workspace) {
			return;
		}

		var config = window[opts.configGlobal] || {};
		var i18n = config.i18n || {};
		var actions = opts.actions || {};

		var initialScript = document.getElementById(prefix + '-initial-data');
		var initialData = { activeSlug: '', selectedSlug: '', themes: {} };
		if (initialScript && initialScript.textContent) {
			try {
				initialData = JSON.parse(initialScript.textContent);
			} catch (err) {
				initialData = { activeSlug: '', selectedSlug: '', themes: {} };
			}
		}

		var themesMap = (initialData && initialData.themes && typeof initialData.themes === 'object')
			? initialData.themes
			: {};

		var listBody = document.getElementById(prefix + '-list-body');
		var zipInput = document.getElementById(prefix + '-zip-input');
		var uploadBtn = workspace.closest('.afgp-explorer')
			? workspace.closest('.afgp-explorer').querySelector('[data-action="add-theme"]')
			: null;
		var deleteBtn = workspace.closest('.afgp-explorer')
			? workspace.closest('.afgp-explorer').querySelector('[data-action="delete-theme"]')
			: null;

		var detailsPlaceholder = document.getElementById(prefix + '-details-placeholder');
		var detailsForm = document.getElementById(prefix + '-details-form');
		var formSlugInput = document.getElementById(prefix + '-form-slug');
		var detailsTitle = document.getElementById(prefix + '-detail-name');
		var detailsActiveBadge = document.getElementById(prefix + '-active-pill');
		var detailsVersion = document.getElementById(prefix + '-detail-version');
		var detailsAuthor = document.getElementById(prefix + '-detail-author');
		var detailsDesc = document.getElementById(prefix + '-detail-desc');
		var detailsFolder = document.getElementById(prefix + '-detail-slug');
		var detailsShortcode = document.getElementById(prefix + '-shortcode-input');
		var copyShortcodeBtn = document.getElementById(prefix + '-copy-shortcode');
		var previewWrap = document.getElementById(prefix + '-preview-wrap');
		var previewImg = document.getElementById(prefix + '-preview-img');

		var settingsFieldsWrap = document.getElementById(prefix + '-settings-fields');
		var saveSettingsBtn = document.getElementById(prefix + '-update-btn');
		var dirtyBadge = document.getElementById(prefix + '-dirty-badge');
		var saveStatus = document.getElementById(prefix + '-details-status');

		var state = {
			selectedSlug: initialData.selectedSlug || '',
			activeSlug: initialData.activeSlug || '',
			busy: false,
			dirty: false,
			baselineSettings: {},
		};

		function setBusy(busy) {
			state.busy = busy;
			workspace.classList.toggle('is-loading', busy);
			if (uploadBtn) {
				uploadBtn.disabled = busy;
			}
			updateActionButtons();
		}

		function setSaveStatus(text, isError) {
			if (!saveStatus) {
				return;
			}
			saveStatus.textContent = text || '';
			saveStatus.classList.toggle('is-error', Boolean(isError));
			saveStatus.classList.toggle('is-success', Boolean(text) && !isError);
		}

		function getRows() {
			return listBody ? Array.prototype.slice.call(listBody.querySelectorAll('.afgp-row')) : [];
		}

		function getRowBySlug(slug) {
			var rows = getRows();
			for (var i = 0; i < rows.length; i++) {
				if (rows[i].getAttribute('data-slug') === slug) {
					return rows[i];
				}
			}
			return null;
		}

		function getThemeBySlug(slug) {
			return (slug && Object.prototype.hasOwnProperty.call(themesMap, slug)) ? themesMap[slug] : null;
		}

		function updateActionButtons() {
			var isSelectedActive = Boolean(state.selectedSlug) && state.selectedSlug === state.activeSlug;
			if (deleteBtn) {
				deleteBtn.disabled = state.busy || !state.selectedSlug || isSelectedActive;
			}
			if (saveSettingsBtn) {
				saveSettingsBtn.disabled = state.busy || !state.selectedSlug || !state.dirty;
			}
			if (dirtyBadge) {
				dirtyBadge.hidden = !state.dirty;
			}
		}

		function collectCurrentSettings() {
			var values = {};
			if (!settingsFieldsWrap) {
				return values;
			}
			var inputs = settingsFieldsWrap.querySelectorAll('[data-setting-key]');
			inputs.forEach(function (input) {
				var key = input.getAttribute('data-setting-key');
				if (!key) {
					return;
				}
				if (input.type === 'checkbox') {
					values[key] = input.checked ? '1' : '0';
				} else {
					values[key] = input.value;
				}
			});
			return values;
		}

		function checkDirtyState() {
			var current = collectCurrentSettings();
			var keys = Object.keys(state.baselineSettings);
			var dirty = false;
			for (var i = 0; i < keys.length; i++) {
				var k = keys[i];
				if (String(current[k] || '') !== String(state.baselineSettings[k] || '')) {
					dirty = true;
					break;
				}
			}
			state.dirty = dirty;
			if (dirty) {
				setSaveStatus('', false);
			}
			updateActionButtons();
		}

		function confirmDiscardIfDirty() {
			if (!state.dirty) {
				return true;
			}
			return window.confirm(i18n.unsavedConfirm || 'You have unsaved theme settings. Discard changes and continue?');
		}

		function renderSettingsFields(themeObj) {
			if (!settingsFieldsWrap) {
				return;
			}

			var schema = (themeObj && themeObj.settingsSchema && typeof themeObj.settingsSchema === 'object')
				? themeObj.settingsSchema
				: {};
			var values = (themeObj && themeObj.settingsValues && typeof themeObj.settingsValues === 'object')
				? themeObj.settingsValues
				: {};

			var keys = Object.keys(schema);
			state.baselineSettings = {};
			state.dirty = false;
			setSaveStatus('', false);

			if (!keys.length) {
				var emptyMsg = i18n.noSettingsText || 'This theme does not define configurable settings.';
				settingsFieldsWrap.innerHTML = '<p class="description ' + escapeAttr(prefix) + '-no-settings">' + escapeHtml(emptyMsg) + '</p>';
				updateActionButtons();
				return;
			}

			var html = '';
			keys.forEach(function (key) {
				var field = schema[key] || {};
				var type = field.type || 'text';
				var label = field.label || key;
				var description = field.description || '';
				var rawVal = Object.prototype.hasOwnProperty.call(values, key) ? values[key] : field.default;
				var fieldId = prefix + '-setting-' + key;

				html += '<div class="afgp-details-field ' + escapeAttr(prefix) + '-setting-row">';

				if (type === 'boolean') {
					var checked = Boolean(rawVal) && rawVal !== '0' && rawVal !== 'false';
					state.baselineSettings[key] = checked ? '1' : '0';
					html += '<label class="' + escapeAttr(prefix) + '-checkbox-label" for="' + escapeAttr(fieldId) + '">';
					html += '<input type="checkbox" id="' + escapeAttr(fieldId) + '" name="settings[' + escapeAttr(key) + ']" value="1" data-setting-key="' + escapeAttr(key) + '"' + (checked ? ' checked' : '') + '>';
					html += '<span>' + escapeHtml(label) + '</span>';
					html += '</label>';
				} else if (type === 'select') {
					var strVal = rawVal !== undefined && rawVal !== null ? String(rawVal) : '';
					state.baselineSettings[key] = strVal;
					html += '<label for="' + escapeAttr(fieldId) + '">' + escapeHtml(label) + '</label>';
					html += '<select id="' + escapeAttr(fieldId) + '" name="settings[' + escapeAttr(key) + ']" data-setting-key="' + escapeAttr(key) + '">';
					var optionsMap = (field.options && typeof field.options === 'object') ? field.options : {};
					Object.keys(optionsMap).forEach(function (optVal) {
						var selected = optVal === strVal ? ' selected' : '';
						html += '<option value="' + escapeAttr(optVal) + '"' + selected + '>' + escapeHtml(optionsMap[optVal]) + '</option>';
					});
					html += '</select>';
				} else if (type === 'number' || type === 'integer') {
					var numVal = rawVal !== undefined && rawVal !== null ? String(rawVal) : '0';
					state.baselineSettings[key] = numVal;
					var minAttr = field.min !== undefined ? ' min="' + escapeAttr(field.min) + '"' : '';
					var maxAttr = field.max !== undefined ? ' max="' + escapeAttr(field.max) + '"' : '';
					var stepAttr = field.step !== undefined ? ' step="' + escapeAttr(field.step) + '"' : (type === 'integer' ? ' step="1"' : ' step="any"');
					html += '<label for="' + escapeAttr(fieldId) + '">' + escapeHtml(label) + '</label>';
					html += '<input type="number" id="' + escapeAttr(fieldId) + '" name="settings[' + escapeAttr(key) + ']" class="small-text" data-setting-key="' + escapeAttr(key) + '" value="' + escapeAttr(numVal) + '"' + minAttr + maxAttr + stepAttr + '>';
				} else {
					var textVal = rawVal !== undefined && rawVal !== null ? String(rawVal) : '';
					state.baselineSettings[key] = textVal;
					html += '<label for="' + escapeAttr(fieldId) + '">' + escapeHtml(label) + '</label>';
					html += '<input type="text" id="' + escapeAttr(fieldId) + '" name="settings[' + escapeAttr(key) + ']" class="regular-text" data-setting-key="' + escapeAttr(key) + '" value="' + escapeAttr(textVal) + '">';
				}

				if (description) {
					html += '<p class="description">' + escapeHtml(description) + '</p>';
				}
				html += '</div>';
			});

			settingsFieldsWrap.innerHTML = html;
			updateActionButtons();
		}

		function renderDetails(themeObj) {
			if (!detailsForm || !detailsPlaceholder) {
				return;
			}

			if (!themeObj) {
				detailsForm.hidden = true;
				detailsPlaceholder.hidden = false;
				updateActionButtons();
				return;
			}

			detailsPlaceholder.hidden = true;
			detailsForm.hidden = false;

			var isActive = themeObj.slug === state.activeSlug;

			if (formSlugInput) {
				formSlugInput.value = themeObj.slug || '';
			}
			if (previewWrap && previewImg) {
				if (themeObj.screenshotUrl) {
					previewImg.src = themeObj.screenshotUrl;
					previewImg.alt = themeObj.name || themeObj.slug;
					previewWrap.hidden = false;
				} else {
					previewImg.removeAttribute('src');
					previewWrap.hidden = true;
				}
			}
			if (detailsTitle) {
				detailsTitle.textContent = themeObj.name || themeObj.slug;
			}
			if (detailsActiveBadge) {
				detailsActiveBadge.hidden = !isActive;
			}
			if (detailsVersion) {
				detailsVersion.textContent = 'v' + (themeObj.version || '1.0.0');
			}
			if (detailsAuthor) {
				detailsAuthor.textContent = themeObj.author || '—';
			}
			if (detailsDesc) {
				detailsDesc.textContent = themeObj.description || '';
				detailsDesc.hidden = !themeObj.description;
			}
			if (detailsFolder) {
				detailsFolder.textContent = (opts.folderPrefix || '') + themeObj.slug;
			}
			if (detailsShortcode) {
				var attrName = opts.shortcodeAttr || 'gallery';
				detailsShortcode.value = attrName + '="' + themeObj.slug + '"';
			}

			renderSettingsFields(themeObj);
		}

		function syncListSelectionVisuals() {
			getRows().forEach(function (row) {
				var slug = row.getAttribute('data-slug') || '';
				var isSelected = slug === state.selectedSlug;
				var isActive = slug === state.activeSlug;
				row.classList.toggle('is-selected', isSelected);
				row.classList.toggle('is-active-theme', isActive);

				var radio = row.querySelector('.' + prefix + '-active-radio');
				if (radio) {
					radio.checked = isActive;
				}
			});
			updateActionButtons();
		}

		function selectThemeRow(slug, force) {
			if (!slug) {
				return;
			}
			if (!force && slug !== state.selectedSlug && !confirmDiscardIfDirty()) {
				return;
			}
			var themeObj = getThemeBySlug(slug);
			if (!themeObj) {
				return;
			}
			state.selectedSlug = slug;
			syncListSelectionVisuals();
			renderDetails(themeObj);
		}

		function activateThemeSlug(slug) {
			if (state.busy || !slug || !config.ajaxUrl || !config.nonce) {
				return;
			}
			if (slug === state.activeSlug) {
				selectThemeRow(slug, false);
				return;
			}
			if (slug !== state.selectedSlug && !confirmDiscardIfDirty()) {
				syncListSelectionVisuals();
				return;
			}

			setBusy(true);

			postAjax(
				config.ajaxUrl,
				config.nonce,
				actions.activate,
				{ theme: slug },
				i18n.activateError || 'Could not activate theme.'
			)
				.then(function (payload) {
					if (!payload || !payload.success || !payload.data) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.activateError || 'Error');
					}
					state.activeSlug = payload.data.activeSlug || slug;
					state.selectedSlug = slug;
					syncListSelectionVisuals();
					renderDetails(getThemeBySlug(slug));
				})
				.catch(function (err) {
					syncListSelectionVisuals();
					window.alert(err && err.message ? err.message : (i18n.activateError || 'Could not activate theme.'));
				})
				.finally(function () {
					setBusy(false);
				});
		}

		function saveCurrentThemeSettings() {
			if (state.busy || !state.selectedSlug || !config.ajaxUrl || !config.nonce) {
				return;
			}

			var slug = state.selectedSlug;
			var currentValues = collectCurrentSettings();
			var fields = { theme: slug };

			Object.keys(currentValues).forEach(function (k) {
				fields['settings[' + k + ']'] = currentValues[k];
			});

			setBusy(true);
			setSaveStatus('', false);

			postAjax(
				config.ajaxUrl,
				config.nonce,
				actions.saveSettings,
				fields,
				i18n.saveError || 'Could not save theme settings.'
			)
				.then(function (payload) {
					if (!payload || !payload.success || !payload.data) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.saveError || 'Error');
					}
					var savedSettings = payload.data.settings || currentValues;
					var themeObj = getThemeBySlug(slug);
					if (themeObj) {
						themeObj.settingsValues = savedSettings;
						renderDetails(themeObj);
					}
					setSaveStatus((payload.data && payload.data.message) || i18n.saveSuccess || 'Settings saved.', false);
				})
				.catch(function (err) {
					setSaveStatus(err && err.message ? err.message : (i18n.saveError || 'Could not save theme settings.'), true);
				})
				.finally(function () {
					setBusy(false);
				});
		}

		function uploadThemeZip(fileList) {
			if (!fileList || !fileList.length || state.busy || !config.ajaxUrl || !config.nonce) {
				return;
			}

			var file = fileList[0];
			var maxBytes = parseInt(config.maxUploadBytes, 10) || 0;
			var maxLabel = config.maxUploadLabel || '';

			if (maxBytes > 0 && file.size > maxBytes) {
				var tpl = i18n.fileTooLarge || 'The file "%1$s" exceeds the maximum allowed upload size of %2$s.';
				window.alert(tpl.replace('%1$s', file.name).replace('%2$s', maxLabel));
				if (zipInput) {
					zipInput.value = '';
				}
				return;
			}

			var formData = new FormData();
			formData.append('action', actions.installZip);
			formData.append('nonce', config.nonce);
			formData.append('theme_zip', file, file.name);

			setBusy(true);

			fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData,
			})
				.then(function (res) {
					return parseJsonResponse(res, i18n.installError || 'Could not install theme ZIP archive.');
				})
				.then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.installError || 'Error');
					}
					var nextUrl = new URL(window.location.href);
					if (payload.data && payload.data.slug) {
						nextUrl.searchParams.set('theme', payload.data.slug);
					}
					nextUrl.searchParams.set('afgp_message', 'theme_installed');
					window.location.assign(nextUrl.toString());
				})
				.catch(function (err) {
					setBusy(false);
					window.alert(err && err.message ? err.message : (i18n.installError || 'Could not install theme ZIP archive.'));
				})
				.finally(function () {
					if (zipInput) {
						zipInput.value = '';
					}
				});
		}

		function deleteSelectedTheme() {
			if (state.busy || !state.selectedSlug || !config.ajaxUrl || !config.nonce) {
				return;
			}
			if (state.selectedSlug === state.activeSlug) {
				window.alert(i18n.cannotDeleteAct || 'Cannot delete the currently active theme.');
				return;
			}

			var themeObj = getThemeBySlug(state.selectedSlug);
			var themeName = (themeObj && themeObj.name) || state.selectedSlug;
			var confirmTpl = i18n.confirmDelete || 'Are you sure you want to permanently delete the "%s" theme?';

			if (!window.confirm(confirmTpl.replace('%s', themeName))) {
				return;
			}

			var slugToDelete = state.selectedSlug;
			var row = getRowBySlug(slugToDelete);
			setBusy(true);

			postAjax(
				config.ajaxUrl,
				config.nonce,
				actions.deleteTheme,
				{ theme: slugToDelete },
				i18n.deleteError || 'Could not delete the selected theme.'
			)
				.then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.deleteError || 'Error');
					}
					delete themesMap[slugToDelete];
					if (row && row.parentNode) {
						row.parentNode.removeChild(row);
					}
					state.dirty = false;
					var fallbackSlug = state.activeSlug;
					if (!getRowBySlug(fallbackSlug)) {
						var remaining = getRows();
						fallbackSlug = remaining.length ? remaining[0].getAttribute('data-slug') : '';
					}
					if (fallbackSlug) {
						selectThemeRow(fallbackSlug, true);
					} else {
						state.selectedSlug = '';
						renderDetails(null);
					}
				})
				.catch(function (err) {
					window.alert(err && err.message ? err.message : (i18n.deleteError || 'Could not delete the selected theme.'));
				})
				.finally(function () {
					setBusy(false);
				});
		}

		if (listBody) {
			listBody.addEventListener('click', function (e) {
				var radio = e.target.closest('.' + prefix + '-active-radio');
				if (radio) {
					e.stopPropagation();
					return;
				}
				var row = e.target.closest('.afgp-row');
				if (!row) {
					return;
				}
				var slug = row.getAttribute('data-slug') || '';
				if (slug) {
					selectThemeRow(slug, false);
				}
			});

			listBody.addEventListener('change', function (e) {
				var radio = e.target.closest('.' + prefix + '-active-radio');
				if (!radio) {
					return;
				}
				var slug = radio.value || (radio.closest('.afgp-row') && radio.closest('.afgp-row').getAttribute('data-slug')) || '';
				if (slug) {
					activateThemeSlug(slug);
				}
			});
		}

		if (settingsFieldsWrap) {
			settingsFieldsWrap.addEventListener('input', checkDirtyState);
			settingsFieldsWrap.addEventListener('change', checkDirtyState);
		}

		if (detailsForm) {
			detailsForm.addEventListener('submit', function (e) {
				e.preventDefault();
				saveCurrentThemeSettings();
			});
		}

		if (uploadBtn && zipInput) {
			uploadBtn.addEventListener('click', function () {
				if (!state.busy) {
					zipInput.click();
				}
			});
			zipInput.addEventListener('change', function () {
				uploadThemeZip(zipInput.files);
			});
		}

		if (deleteBtn) {
			deleteBtn.addEventListener('click', function () {
				deleteSelectedTheme();
			});
		}

		if (copyShortcodeBtn && detailsShortcode) {
			copyShortcodeBtn.addEventListener('click', function () {
				copyTextWithFeedback(detailsShortcode.value.trim(), copyShortcodeBtn, i18n);
			});
		}

		initPanelResizer({
			workspaceId: prefix + '-workspace',
			leftPaneId: prefix + '-pane-list',
			resizerId: prefix + '-resizer',
			storageKey: opts.storageKey,
			minLeftPx: 260,
			minRightPx: 260,
		});

		if (state.selectedSlug && getThemeBySlug(state.selectedSlug)) {
			selectThemeRow(state.selectedSlug, true);
		} else {
			var firstRow = getRows()[0];
			if (firstRow) {
				selectThemeRow(firstRow.getAttribute('data-slug'), true);
			} else {
				updateActionButtons();
			}
		}
	}

	window.AFGPAdmin.initThemeManagerWorkspace = initThemeManagerWorkspace;
})(window, document);
