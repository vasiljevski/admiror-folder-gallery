// Folder Gallery Admin Scripts
(function (window, document) {
	'use strict';

	function isEditableTarget(el) {
		if (!el) {
			return false;
		}
		var tag = el.tagName ? el.tagName.toLowerCase() : '';
		return tag === 'input' || tag === 'textarea' || tag === 'select' || el.isContentEditable;
	}

	function escapeHtml(value) {
		return String(value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function escapeAttr(value) {
		return escapeHtml(value).replace(/'/g, '&#39;');
	}

	function formatZipStats(template, imagesCount, foldersCount, skippedCount) {
		return String(template || '')
			.replace(/%1\$[sd]/g, String(imagesCount))
			.replace(/%2\$[sd]/g, String(foldersCount))
			.replace(/%3\$[sd]/g, String(skippedCount));
	}

	function parseJsonResponse(response, fallbackErrorMessage) {
		var fallback = fallbackErrorMessage || 'Request failed.';
		return response.text().then(function (rawText) {
			var parsed = null;
			if (rawText) {
				try {
					parsed = JSON.parse(rawText);
				} catch (e) {
					parsed = null;
				}
			}
			if (!response.ok) {
				var serverMsg = (parsed && parsed.data && parsed.data.message)
					? parsed.data.message
					: ('HTTP ' + response.status + (rawText ? ': ' + rawText.slice(0, 240) : ''));
				throw new Error(serverMsg || fallback);
			}
			if (!parsed) {
				throw new Error(fallback);
			}
			return parsed;
		});
	}

	function postAjax(ajaxUrl, nonce, action, fields, fallbackErrorMessage) {
		var body = new URLSearchParams();
		body.append('action', action);
		body.append('nonce', nonce);

		if (fields && typeof fields === 'object') {
			Object.keys(fields).forEach(function (key) {
				var val = fields[key];
				if (Array.isArray(val)) {
					val.forEach(function (entry) {
						body.append(key, String(entry));
					});
				} else if (val !== undefined && val !== null) {
					body.append(key, String(val));
				}
			});
		}

		return fetch(ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
			},
			body: body.toString(),
		}).then(function (res) {
			return parseJsonResponse(res, fallbackErrorMessage);
		});
	}

	function fallbackCopyText(text) {
		var temp = document.createElement('textarea');
		temp.value = text;
		temp.setAttribute('readonly', '');
		temp.style.position = 'fixed';
		temp.style.opacity = '0';
		document.body.appendChild(temp);
		temp.select();
		try {
			document.execCommand('copy');
		} catch (err) {
			// Ignore if blocked.
		}
		document.body.removeChild(temp);
	}

	function copyTextWithFeedback(text, buttonEl, i18n) {
		if (!text) {
			return;
		}

		function showFeedback() {
			if (!buttonEl) {
				return;
			}
			var defaultLabel = (i18n && i18n.copyShortcode) || 'Copy';
			var copiedLabel = (i18n && i18n.copiedShortcode) || 'Copied!';
			buttonEl.textContent = copiedLabel;
			window.clearTimeout(buttonEl._fgCopyTimer);
			buttonEl._fgCopyTimer = window.setTimeout(function () {
				buttonEl.textContent = defaultLabel;
			}, 1500);
		}

		if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
			navigator.clipboard.writeText(text).then(showFeedback).catch(function () {
				fallbackCopyText(text);
				showFeedback();
			});
		} else {
			fallbackCopyText(text);
			showFeedback();
		}
	}

	/**
	 * Shared split-pane resizer helper for master-detail workspaces.
	 */
	function initPanelResizer(options) {
		var opts = options || {};
		var workspace = document.getElementById(opts.workspaceId);
		var leftPane = document.getElementById(opts.leftPaneId);
		var resizer = document.getElementById(opts.resizerId);

		if (!workspace || !leftPane || !resizer) {
			return;
		}

		var storageKey = opts.storageKey || 'afgp_workspace_left_ratio';
		var minLeftPx = opts.minLeftPx || 240;
		var minRightPx = opts.minRightPx || 220;

		function applyLeftWidth(px) {
			var total = workspace.clientWidth;
			var resizerWidth = resizer.offsetWidth || 6;
			var maxLeft = total - resizerWidth - minRightPx;
			if (maxLeft < minLeftPx) {
				return;
			}
			var clamped = Math.max(minLeftPx, Math.min(px, maxLeft));
			var pct = (clamped / total) * 100;
			leftPane.style.flex = '0 0 ' + pct.toFixed(4) + '%';
			leftPane.style.width = pct.toFixed(4) + '%';
			try {
				window.localStorage.setItem(storageKey, pct.toFixed(2));
			} catch (err) {
				// Ignore storage errors.
			}
		}

		try {
			var savedRatio = parseFloat(window.localStorage.getItem(storageKey));
			if (!isNaN(savedRatio) && savedRatio >= 20 && savedRatio <= 80) {
				leftPane.style.flex = '0 0 ' + savedRatio + '%';
				leftPane.style.width = savedRatio + '%';
			}
		} catch (err) {
			// Ignore storage errors.
		}

		var dragging = false;

		function onPointerMove(e) {
			if (!dragging) {
				return;
			}
			var rect = workspace.getBoundingClientRect();
			var clientX = e.touches && e.touches.length ? e.touches[0].clientX : e.clientX;
			applyLeftWidth(clientX - rect.left);
		}

		function stopDragging() {
			if (!dragging) {
				return;
			}
			dragging = false;
			resizer.classList.remove('is-dragging');
			document.body.classList.remove('afgp-is-resizing');
		}

		resizer.addEventListener('mousedown', function (e) {
			e.preventDefault();
			dragging = true;
			resizer.classList.add('is-dragging');
			document.body.classList.add('afgp-is-resizing');
		});

		resizer.addEventListener('touchstart', function () {
			dragging = true;
			resizer.classList.add('is-dragging');
			document.body.classList.add('afgp-is-resizing');
		}, { passive: true });

		window.addEventListener('mousemove', onPointerMove);
		window.addEventListener('touchmove', onPointerMove, { passive: true });
		window.addEventListener('mouseup', stopDragging);
		window.addEventListener('touchend', stopDragging);

		resizer.addEventListener('keydown', function (e) {
			if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') {
				return;
			}
			e.preventDefault();
			var delta = e.key === 'ArrowLeft' ? -24 : 24;
			applyLeftWidth(leftPane.offsetWidth + delta);
		});
	}

	/**
	 * Initialize Gallery Explorer (Galleries screen).
	 */
	function initGalleryExplorer() {
		var config = window.afgpAdminConfig || {};
		var i18n = config.i18n || {};
		var explorer = document.getElementById('afgp-explorer');
		var listPane = document.getElementById('afgp-pane-list');
		var breadcrumbList = document.getElementById('afgp-breadcrumb-list');
		var navBackBtn = document.getElementById('afgp-nav-back');
		var navShortcodeText = document.getElementById('afgp-nav-shortcode-text');
		var navCopyShortcodeBtn = document.getElementById('afgp-nav-copy-shortcode');
		var detailsShortcodeWrap = document.getElementById('afgp-details-shortcode-wrap');
		var detailsShortcodeInput = document.getElementById('afgp-details-shortcode-input');
		var detailsCopyShortcodeBtn = document.getElementById('afgp-details-copy-shortcode');
		var imageInput = document.getElementById('afgp-image-input');
		var zipInput = document.getElementById('afgp-zip-input');
		var toolbarBtns = document.querySelectorAll('.afgp-toolbar-btn[data-action]');
		var sortBtn = document.getElementById('afgp-sort-btn');
		var sortMenu = document.getElementById('afgp-sort-menu');
		var sortLabel = document.getElementById('afgp-sort-label');
		var sortIcon = document.getElementById('afgp-sort-icon');

		var detailsPlaceholder = document.getElementById('afgp-details-placeholder');
		var detailsForm = document.getElementById('afgp-details-form');
		var detailsUpdateBtn = document.getElementById('afgp-details-update-btn');
		var detailsStatus = document.getElementById('afgp-details-status');
		var detailsFolderIcon = document.getElementById('afgp-details-folder-icon');
		var detailsImage = document.getElementById('afgp-details-image');
		var detailsFilename = document.getElementById('afgp-details-filename');
		var detailsDimensionsWrap = document.getElementById('afgp-details-dimensions-wrap');
		var detailsDimensions = document.getElementById('afgp-details-dimensions');
		var detailsTooLargeBadge = document.getElementById('afgp-details-too-large-badge');
		var detailsTitleInput = document.getElementById('afgp-details-title');
		var detailsDescInput = document.getElementById('afgp-details-description');

		if (!explorer || !listPane) {
			return;
		}

		var state = {
			currentPath: '',
			currentSorting: 'custom',
			isLoading: false,
			draggedImageName: null,
			selectedPaths: [],
			anchorPath: null,
			clipboardItems: [],
			detailsItem: null,
			detailsBaseline: { title: '', description: '' },
			detailsDirty: false,
			quicktagsInitialized: false,
		};

		var sortLabels = {
			custom: i18n.sortCustom || 'Custom',
			name_asc: i18n.sortNameAsc || 'Name (A–Z)',
			name_desc: i18n.sortNameDesc || 'Name (Z–A)',
			date_desc: i18n.sortDateDesc || 'Date (Newest first)',
			date_asc: i18n.sortDateAsc || 'Date (Oldest first)',
		};

		var sortIcons = {
			custom: 'dashicons-randomize',
			name_asc: 'dashicons-sort',
			name_desc: 'dashicons-sort',
			date_desc: 'dashicons-calendar-alt',
			date_asc: 'dashicons-calendar-alt',
		};

		function setSortingUI(sorting) {
			var mode = sortLabels[sorting] ? sorting : 'custom';
			state.currentSorting = mode;
			if (sortLabel) {
				sortLabel.textContent = sortLabels[mode];
			}
			if (sortIcon) {
				sortIcon.className = 'dashicons ' + (sortIcons[mode] || 'dashicons-randomize');
			}
			if (sortMenu) {
				var items = sortMenu.querySelectorAll('.afgp-dropdown-item');
				items.forEach(function (item) {
					var active = item.getAttribute('data-value') === mode;
					item.classList.toggle('is-active', active);
					item.setAttribute('aria-checked', active ? 'true' : 'false');
				});
			}
		}

		function closeSortMenu() {
			if (!sortMenu || !sortBtn) {
				return;
			}
			sortMenu.hidden = true;
			sortBtn.setAttribute('aria-expanded', 'false');
		}

		function buildGalleryShortcode(folderPath) {
			var clean = String(folderPath || '').replace(/^\/+|\/+$/g, '');
			if (!clean) {
				return '[admiror_gallery]';
			}
			var safeAttr = clean.replace(/"/g, '&quot;');
			return '[admiror_gallery path="' + safeAttr + '"]';
		}

		function updateNavShortcode(folderPath) {
			if (!navShortcodeText) {
				return;
			}
			navShortcodeText.textContent = buildGalleryShortcode(folderPath);
		}

		if (navCopyShortcodeBtn && navShortcodeText) {
			navCopyShortcodeBtn.addEventListener('click', function () {
				copyTextWithFeedback(navShortcodeText.textContent.trim(), navCopyShortcodeBtn, i18n);
			});
		}

		if (detailsCopyShortcodeBtn && detailsShortcodeInput) {
			detailsCopyShortcodeBtn.addEventListener('click', function () {
				copyTextWithFeedback(detailsShortcodeInput.value.trim(), detailsCopyShortcodeBtn, i18n);
			});
		}

		var clipboardStorageKey = 'afgp_admin_clipboard_' + (config.userId || 0);

		function loadClipboardFromStorage() {
			try {
				var raw = window.sessionStorage.getItem(clipboardStorageKey);
				if (!raw) {
					return [];
				}
				var parsed = JSON.parse(raw);
				return Array.isArray(parsed) ? parsed : [];
			} catch (e) {
				return [];
			}
		}

		function saveClipboardToStorage(items) {
			try {
				window.sessionStorage.setItem(clipboardStorageKey, JSON.stringify(items));
			} catch (e) {
				// Ignore storage quota / privacy errors.
			}
		}

		state.clipboardItems = loadClipboardFromStorage();

		var lastPathStorageKey = 'afgp_admin_last_path_' + (config.userId || 0);

		function loadLastFolderFromStorage() {
			try {
				var saved = window.localStorage.getItem(lastPathStorageKey);
				return typeof saved === 'string' ? saved.replace(/^\/+|\/+$/g, '') : '';
			} catch (e) {
				return '';
			}
		}

		function saveLastFolderToStorage(folderPath) {
			try {
				var clean = String(folderPath || '').replace(/^\/+|\/+$/g, '');
				window.localStorage.setItem(lastPathStorageKey, clean);
			} catch (e) {
				// Ignore storage errors.
			}
		}

		function initDescriptionQuicktags() {
			if (state.quicktagsInitialized || !detailsDescInput || typeof window.quicktags !== 'function') {
				return;
			}
			try {
				window.quicktags({
					id: 'afgp-details-description',
					buttons: 'strong,em,link,block,ul,ol,li,close',
				});
				if (window.QTags && typeof window.QTags._buttonsInit === 'function') {
					window.QTags._buttonsInit();
				}
				state.quicktagsInitialized = true;
			} catch (e) {
				// Fallback to plain textarea if Quicktags is unavailable.
			}
		}

		function setDetailsStatus(message, isError) {
			if (!detailsStatus) {
				return;
			}
			detailsStatus.textContent = message || '';
			detailsStatus.classList.toggle('is-error', Boolean(isError));
			detailsStatus.classList.toggle('is-success', Boolean(message) && !isError);
		}

		function updateDetailsDirtyState() {
			if (!state.detailsItem || !detailsUpdateBtn || !detailsTitleInput || !detailsDescInput) {
				state.detailsDirty = false;
				return;
			}
			var currentTitle = detailsTitleInput.value;
			var currentDesc = detailsDescInput.value;
			var dirty = currentTitle !== state.detailsBaseline.title || currentDesc !== state.detailsBaseline.description;
			state.detailsDirty = dirty;
			detailsUpdateBtn.disabled = !dirty || state.isLoading;
			if (dirty) {
				setDetailsStatus('', false);
			}
		}

		function confirmDiscardDetailsIfNeeded() {
			if (!state.detailsDirty) {
				return true;
			}
			return window.confirm(i18n.unsavedConfirm || 'You have unsaved changes. Discard them and continue?');
		}

		window.addEventListener('beforeunload', function (event) {
			if (state.detailsDirty) {
				event.preventDefault();
				event.returnValue = '';
			}
		});

		function clearDetailsPane(messageText) {
			state.detailsItem = null;
			state.detailsBaseline = { title: '', description: '' };
			state.detailsDirty = false;
			setDetailsStatus('', false);

			if (detailsForm) {
				detailsForm.hidden = true;
			}
			if (detailsShortcodeWrap) {
				detailsShortcodeWrap.hidden = true;
			}
			if (detailsShortcodeInput) {
				detailsShortcodeInput.value = '';
			}
			if (detailsPlaceholder) {
				detailsPlaceholder.textContent = messageText || i18n.detailsEmpty || 'Select a folder or image to view and edit its details.';
				detailsPlaceholder.hidden = false;
			}
		}

		function populateDetailsFromRow(row) {
			if (!row || !detailsForm || !detailsPlaceholder) {
				clearDetailsPane();
				return;
			}

			var kind = row.getAttribute('data-kind') || 'image';
			var path = row.getAttribute('data-path') || '';
			var labelEl = row.querySelector('.afgp-item-label');
			var name = labelEl ? labelEl.textContent : path.split('/').pop();
			var title = row.getAttribute('data-title') || '';
			var description = row.getAttribute('data-description') || '';

			state.detailsItem = { kind: kind, path: path, name: name };
			state.detailsBaseline = { title: title, description: description };
			state.detailsDirty = false;

			detailsPlaceholder.hidden = true;
			detailsForm.hidden = false;
			setDetailsStatus('', false);

			if (detailsFilename) {
				detailsFilename.textContent = name;
			}

			if (kind === 'folder') {
				if (detailsFolderIcon) {
					detailsFolderIcon.hidden = false;
				}
				if (detailsImage) {
					detailsImage.hidden = true;
					detailsImage.removeAttribute('src');
				}
				if (detailsDimensionsWrap) {
					detailsDimensionsWrap.hidden = true;
				}
				if (detailsTooLargeBadge) {
					detailsTooLargeBadge.hidden = true;
				}
				if (detailsShortcodeWrap && detailsShortcodeInput) {
					detailsShortcodeInput.value = buildGalleryShortcode(path);
					detailsShortcodeWrap.hidden = false;
				}
			} else {
				var mediumImg = row.querySelector('td.afgp-col-variant:last-child img.afgp-variant-thumb');
				var thumbImg = row.querySelector('.afgp-thumb');
				var previewSrc = (mediumImg && mediumImg.getAttribute('src')) || (thumbImg && thumbImg.getAttribute('src')) || '';
				var imgWidth = parseInt(row.getAttribute('data-width') || '0', 10);
				var imgHeight = parseInt(row.getAttribute('data-height') || '0', 10);
				var imgMp = parseFloat(row.getAttribute('data-megapixels') || '0');
				var isTooLarge = row.getAttribute('data-too-large') === '1';

				if (detailsFolderIcon) {
					detailsFolderIcon.hidden = true;
				}
				if (detailsImage) {
					detailsImage.src = previewSrc;
					detailsImage.alt = name;
					detailsImage.hidden = !previewSrc;
				}
				if (detailsDimensionsWrap && detailsDimensions) {
					if (imgWidth > 0 && imgHeight > 0) {
						detailsDimensions.textContent = imgWidth + ' × ' + imgHeight + ' px (' + imgMp.toFixed(2) + ' MP)';
						detailsDimensionsWrap.hidden = false;
					} else {
						detailsDimensionsWrap.hidden = true;
					}
				}
				if (detailsTooLargeBadge) {
					detailsTooLargeBadge.hidden = !isTooLarge;
				}
				if (detailsShortcodeWrap) {
					detailsShortcodeWrap.hidden = true;
				}
				if (detailsShortcodeInput) {
					detailsShortcodeInput.value = '';
				}
			}

			if (detailsTitleInput) {
				detailsTitleInput.value = title;
			}
			if (detailsDescInput) {
				detailsDescInput.value = description;
			}
			if (detailsUpdateBtn) {
				detailsUpdateBtn.disabled = true;
			}

			initDescriptionQuicktags();
		}

		function syncDetailsPaneWithSelection() {
			if (state.selectedPaths.length === 0) {
				clearDetailsPane(i18n.detailsEmpty);
				return;
			}

			if (state.selectedPaths.length > 1) {
				var tpl = i18n.detailsMulti || '%d items selected. Select a single folder or image to edit details.';
				clearDetailsPane(tpl.replace('%d', String(state.selectedPaths.length)));
				return;
			}

			var targetPath = state.selectedPaths[0];
			if (state.detailsItem && state.detailsItem.path === targetPath) {
				return;
			}

			var row = getRowByPath(targetPath);
			if (row) {
				populateDetailsFromRow(row);
			} else {
				clearDetailsPane(i18n.detailsEmpty);
			}
		}

		function getRows() {
			return Array.prototype.slice.call(listPane.querySelectorAll('.afgp-row'));
		}

		function getRowByPath(path) {
			var rows = getRows();
			for (var i = 0; i < rows.length; i++) {
				if (rows[i].getAttribute('data-path') === path) {
					return rows[i];
				}
			}
			return null;
		}

		function getSelectedItems() {
			return state.selectedPaths
				.map(function (path) {
					var row = getRowByPath(path);
					if (!row) {
						return null;
					}
					var labelEl = row.querySelector('.afgp-item-label');
					return {
						path: path,
						kind: row.getAttribute('data-kind') || 'image',
						name: labelEl ? labelEl.textContent : path.split('/').pop(),
					};
				})
				.filter(Boolean);
		}

		function updateToolbarState() {
			var selectedCount = state.selectedPaths.length;
			var hasSelection = selectedCount > 0;
			var singleSelection = selectedCount === 1;
			var hasClipboard = state.clipboardItems.length > 0;

			if (navBackBtn) {
				navBackBtn.disabled = state.isLoading || state.currentPath === '';
			}

			toolbarBtns.forEach(function (btn) {
				var action = btn.getAttribute('data-action');
				if (state.isLoading) {
					btn.disabled = true;
					return;
				}
				if (action === 'copy' || action === 'delete') {
					btn.disabled = !hasSelection;
				} else if (action === 'rename') {
					btn.disabled = !singleSelection;
				} else if (action === 'paste') {
					btn.disabled = !hasClipboard;
				} else {
					btn.disabled = false;
				}
			});

			if (detailsUpdateBtn) {
				detailsUpdateBtn.disabled = state.isLoading || !state.detailsDirty;
			}
		}

		function applySelectionVisuals() {
			var selectedSet = Object.create(null);
			state.selectedPaths.forEach(function (p) {
				selectedSet[p] = true;
			});

			getRows().forEach(function (row) {
				var p = row.getAttribute('data-path');
				row.classList.toggle('is-selected', Boolean(selectedSet[p]));
			});

			updateToolbarState();
			syncDetailsPaneWithSelection();
		}

		function clearSelection(force) {
			if (!force && !confirmDiscardDetailsIfNeeded()) {
				return false;
			}
			state.selectedPaths = [];
			state.anchorPath = null;
			applySelectionVisuals();
			return true;
		}

		function selectSingle(path, force) {
			if (!force && !(state.selectedPaths.length === 1 && state.selectedPaths[0] === path)) {
				if (!confirmDiscardDetailsIfNeeded()) {
					return false;
				}
			}
			state.selectedPaths = path ? [path] : [];
			state.anchorPath = path || null;
			applySelectionVisuals();
			return true;
		}

		function toggleSelection(path) {
			if (!confirmDiscardDetailsIfNeeded()) {
				return;
			}
			var idx = state.selectedPaths.indexOf(path);
			if (idx === -1) {
				state.selectedPaths.push(path);
			} else {
				state.selectedPaths.splice(idx, 1);
			}
			state.anchorPath = path;
			applySelectionVisuals();
		}

		function selectRangeTo(targetPath) {
			if (!confirmDiscardDetailsIfNeeded()) {
				return;
			}
			var rows = getRows();
			if (!rows.length) {
				return;
			}

			var paths = rows.map(function (r) {
				return r.getAttribute('data-path');
			});

			var targetIdx = paths.indexOf(targetPath);
			if (targetIdx === -1) {
				return;
			}

			var anchorIdx = state.anchorPath ? paths.indexOf(state.anchorPath) : -1;
			if (anchorIdx === -1) {
				anchorIdx = targetIdx;
				state.anchorPath = targetPath;
			}

			var start = Math.min(anchorIdx, targetIdx);
			var end = Math.max(anchorIdx, targetIdx);
			state.selectedPaths = paths.slice(start, end + 1);
			applySelectionVisuals();
		}

		function selectAllRows() {
			if (!confirmDiscardDetailsIfNeeded()) {
				return;
			}
			var rows = getRows();
			state.selectedPaths = rows.map(function (r) {
				return r.getAttribute('data-path');
			});
			state.anchorPath = state.selectedPaths.length ? state.selectedPaths[0] : null;
			applySelectionVisuals();
		}

		function setLoading(loading) {
			state.isLoading = loading;
			explorer.classList.toggle('is-loading', loading);
			updateToolbarState();
		}

		function renderBreadcrumbs(path) {
			if (!breadcrumbList) {
				return;
			}

			var clean = (path || '').replace(/^\/+|\/+$/g, '');
			var segments = clean ? clean.split('/') : [];
			var itemsHtml = '';

			itemsHtml += '<li class="afgp-breadcrumb-item' + (segments.length === 0 ? ' is-current' : '') + '">';
			itemsHtml += '<a href="#" data-path="">galleries</a>';
			itemsHtml += '</li>';

			var accumulated = '';
			for (var i = 0; i < segments.length; i++) {
				accumulated = accumulated ? accumulated + '/' + segments[i] : segments[i];
				var isLast = i === segments.length - 1;
				itemsHtml += '<li class="afgp-breadcrumb-sep" aria-hidden="true">/</li>';
				itemsHtml += '<li class="afgp-breadcrumb-item' + (isLast ? ' is-current' : '') + '">';
				itemsHtml += '<a href="#" data-path="' + escapeAttr(accumulated) + '">' + escapeHtml(segments[i]) + '</a>';
				itemsHtml += '</li>';
			}

			breadcrumbList.innerHTML = itemsHtml;
		}

		function renderListing(data) {
			// A sort, upload or regeneration normally keeps the same editor and draft.
			if (state.detailsDirty && state.detailsItem && state.selectedPaths.indexOf(state.detailsItem.path) !== -1) {
				var stillPresent = (data.folders || []).concat(data.images || []).some(function (item) {
					return item.path === state.detailsItem.path;
				});
				if (!stillPresent && !confirmDiscardDetailsIfNeeded()) {
					return;
				}
			}
			var folders = Array.isArray(data.folders) ? data.folders : [];
			var images = Array.isArray(data.images) ? data.images : [];

			if (folders.length === 0 && images.length === 0) {
				var emptyText = i18n.emptyFolder || 'This folder is empty.';
				listPane.innerHTML = '<div class="afgp-pane-placeholder">' + escapeHtml(emptyText) + '</div>';
				clearSelection(true);
				return;
			}

			var html = '<table class="afgp-list-table">';
			html += '<thead><tr>';
			html += '<th class="afgp-col-name">Name</th>';
			html += '<th class="afgp-col-date">Date</th>';
			html += '<th class="afgp-col-type">Type</th>';
			html += '<th class="afgp-col-size">Size</th>';
			html += '<th class="afgp-col-variant">S</th>';
			html += '<th class="afgp-col-variant">M</th>';
			html += '</tr></thead><tbody>';

			folders.forEach(function (folder) {
				var count = parseInt(folder.image_count, 10) || 0;
				var tpl = count === 1 ? (i18n.singleImage || '%d image') : (i18n.pluralImages || '%d images');
				var sizeLabel = tpl.replace('%d', String(count));

				html += '<tr class="afgp-row afgp-row-folder" data-kind="folder" data-path="' + escapeAttr(folder.path) + '" data-title="' + escapeAttr(folder.title || '') + '" data-description="' + escapeAttr(folder.description || '') + '">';
				html += '<td class="afgp-col-name"><span class="afgp-item-name-cell">';
				html += '<span class="afgp-folder-icon" aria-hidden="true"><span class="dashicons dashicons-portfolio"></span></span>';
				html += '<span class="afgp-item-label">' + escapeHtml(folder.name) + '</span>';
				html += '</span></td>';
				html += '<td class="afgp-col-date">' + escapeHtml(folder.date || '—') + '</td>';
				html += '<td class="afgp-col-type">' + escapeHtml(folder.type || i18n.folder || 'Folder') + '</td>';
				html += '<td class="afgp-col-size">' + escapeHtml(sizeLabel) + '</td>';
				html += '<td class="afgp-col-variant">—</td>';
				html += '<td class="afgp-col-variant">—</td>';
				html += '</tr>';
			});

			images.forEach(function (image) {
				var variants = image.variants || {};
				var smallV = variants.small || {};
				var mediumV = variants.medium || {};
				var imgW = parseInt(image.width, 10) || 0;
				var imgH = parseInt(image.height, 10) || 0;
				var imgMp = parseFloat(image.megapixels) || 0;
				var tooLarge = Boolean(image.too_large);
				var thumbSrc = (smallV.exists && smallV.url) ? smallV.url : image.url;
				var tooLargeLabel = i18n.imageTooLarge || 'Image too large';

				html += '<tr class="afgp-row afgp-row-image' + (tooLarge ? ' is-too-large' : '') + '" draggable="true" data-kind="image" data-name="' + escapeAttr(image.name) + '" data-path="' + escapeAttr(image.path) + '" data-title="' + escapeAttr(image.title || '') + '" data-description="' + escapeAttr(image.description || '') + '" data-width="' + escapeAttr(imgW) + '" data-height="' + escapeAttr(imgH) + '" data-megapixels="' + escapeAttr(imgMp) + '" data-too-large="' + (tooLarge ? '1' : '0') + '">';
				html += '<td class="afgp-col-name"><span class="afgp-item-name-cell">';
				html += '<img class="afgp-thumb" src="' + escapeAttr(thumbSrc) + '" alt="' + escapeAttr(image.name) + '" loading="lazy">';
				if (tooLarge) {
					html += '<span class="afgp-warning-badge" title="' + escapeAttr(tooLargeLabel) + '" aria-label="' + escapeAttr(tooLargeLabel) + '">';
					html += '<span class="dashicons dashicons-warning" aria-hidden="true"></span>';
					html += '</span>';
				}
				html += '<span class="afgp-item-label">' + escapeHtml(image.name) + '</span>';
				html += '</span></td>';
				html += '<td class="afgp-col-date">' + escapeHtml(image.date || '—') + '</td>';
				html += '<td class="afgp-col-type">' + escapeHtml(image.type || '') + '</td>';
				html += '<td class="afgp-col-size">' + escapeHtml(image.size || '') + '</td>';

				html += '<td class="afgp-col-variant">';
				if (smallV.exists && smallV.url) {
					html += '<img class="afgp-variant-thumb" src="' + escapeAttr(smallV.url) + '" alt="' + escapeAttr(i18n.smallVariant || 'Small') + '" title="' + escapeAttr(smallV.width + '×' + smallV.height) + '" loading="lazy">';
				} else {
					html += '<span class="afgp-variant-missing">—</span>';
				}
				html += '</td>';

				html += '<td class="afgp-col-variant">';
				if (mediumV.exists && mediumV.url) {
					html += '<img class="afgp-variant-thumb" src="' + escapeAttr(mediumV.url) + '" alt="' + escapeAttr(i18n.mediumVariant || 'Medium') + '" title="' + escapeAttr(mediumV.width + '×' + mediumV.height) + '" loading="lazy">';
				} else {
					html += '<span class="afgp-variant-missing">—</span>';
				}
				html += '</td>';

				html += '</tr>';
			});

			html += '</tbody></table>';
			listPane.innerHTML = html;

			state.selectedPaths = state.selectedPaths.filter(function (p) {
				return Boolean(getRowByPath(p));
			});
			if (state.anchorPath && !getRowByPath(state.anchorPath)) {
				state.anchorPath = state.selectedPaths.length ? state.selectedPaths[0] : null;
			}
			applySelectionVisuals();
		}

		function loadFolder(targetPath, options) {
			var opts = options || {};
			if (state.isLoading || !config.ajaxUrl || !config.nonce) {
				return;
			}
			if (!opts.skipUnsavedCheck && !confirmDiscardDetailsIfNeeded()) {
				return;
			}

			var requestedPath = String(targetPath || '').replace(/^\/+|\/+$/g, '');
			var isInitialSavedFallback = Boolean(opts.fallbackToRootOnMissing && requestedPath !== '');

			setLoading(true);

			postAjax(
				config.ajaxUrl,
				config.nonce,
				'afgp_scan_folder',
				{
					path: requestedPath,
					fallback_to_root: isInitialSavedFallback ? '1' : '0',
				},
				i18n.unknownError || 'Could not load folder contents.'
			)
				.then(function (payload) {
					if (!payload || !payload.success || !payload.data) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.unknownError || 'Error');
					}
					if (opts.clearSelectionOnLoad) {
						state.selectedPaths = [];
						state.anchorPath = null;
					}
					state.currentPath = payload.data.path || '';

					saveLastFolderToStorage(state.currentPath);
					setSortingUI(payload.data.sorting || 'custom');
					renderBreadcrumbs(state.currentPath);
					updateNavShortcode(state.currentPath);
					renderListing(payload.data);
					setLoading(false);
					if (payload.data.needs_sizes && !opts.sizesProcessed) {
						regenerateCurrentFolderSizes(true);
					}
				})
				.catch(function (err) {
					setLoading(false);
					if (isInitialSavedFallback) {
						saveLastFolderToStorage('');
						loadFolder('', {
							clearSelectionOnLoad: true,
							skipUnsavedCheck: true,
							fallbackToRootOnMissing: false,
						});
						return;
					}
					window.alert(err && err.message ? err.message : (i18n.unknownError || 'Could not load folder contents.'));
				});
		}

		function copySelectedToClipboard() {
			var items = getSelectedItems();
			if (!items.length) {
				return;
			}
			state.clipboardItems = items;
			saveClipboardToStorage(items);
			updateToolbarState();
		}

		function pasteFromClipboard() {
			if (state.isLoading || !state.clipboardItems.length || !config.ajaxUrl || !config.nonce) {
				return;
			}

			setLoading(true);

			postAjax(
				config.ajaxUrl,
				config.nonce,
				'afgp_paste_item',
				{
					target_path: state.currentPath,
					'source_paths[]': state.clipboardItems.map(function (item) {
						return item.path;
					}),
				},
				i18n.pasteError || 'Could not paste the copied item(s).'
			)
				.then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.pasteError || 'Error');
					}
					if (payload.data && Array.isArray(payload.data.errors) && payload.data.errors.length) {
						window.alert(payload.data.errors.join('\n'));
					}
					setLoading(false);
					loadFolder(state.currentPath, { skipUnsavedCheck: true });
				})
				.catch(function (err) {
					setLoading(false);
					window.alert(err && err.message ? err.message : (i18n.pasteError || 'Could not paste the copied item(s).'));
				});
		}

		function changeFolderSorting(newSorting) {
			if (state.isLoading || !config.ajaxUrl || !config.nonce) {
				return;
			}
			closeSortMenu();
			setLoading(true);

			postAjax(
				config.ajaxUrl,
				config.nonce,
				'afgp_set_sorting',
				{
					path: state.currentPath,
					sorting: newSorting,
				},
				i18n.unknownError || 'Could not update sorting.'
			)
				.then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.unknownError || 'Error');
					}
					setSortingUI((payload.data && payload.data.sorting) || newSorting);
					setLoading(false);
					loadFolder(state.currentPath, { skipUnsavedCheck: true });
				})
				.catch(function (err) {
					setLoading(false);
					window.alert(err && err.message ? err.message : (i18n.unknownError || 'Could not update sorting.'));
				});
		}

		function persistCustomImageOrder() {
			if (!config.ajaxUrl || !config.nonce) {
				return;
			}
			var imageNames = Array.prototype.slice
				.call(listPane.querySelectorAll('.afgp-row-image'))
				.map(function (row) {
					return row.getAttribute('data-name') || '';
				})
				.filter(Boolean);

			if (!imageNames.length) {
				return;
			}

			setSortingUI('custom');

			postAjax(
				config.ajaxUrl,
				config.nonce,
				'afgp_save_custom_order',
				{
					path: state.currentPath,
					set_custom: '1',
					'order[]': imageNames,
				},
				i18n.unknownError || 'Could not save custom order.'
			).catch(function (err) {
				window.alert(err && err.message ? err.message : (i18n.unknownError || 'Could not save custom order.'));
			});
		}

		function regenerateCurrentFolderSizes(automatic) {
			if (state.isLoading || !config.ajaxUrl || !config.nonce) {
				return;
			}
			setLoading(true);
			var progress = document.createElement('p');
			progress.setAttribute('role', 'status');
			explorer.parentNode.insertBefore(progress, explorer);
			var totals = { generated: 0, skipped: 0, failed: 0 };

			function runBatch(offset, signature) {
				return postAjax(config.ajaxUrl, config.nonce, 'afgp_regenerate_sizes', {
					path: state.currentPath,
					automatic: automatic === true ? 1 : 0,
					offset: offset,
					signature: signature,
					incomplete: totals.failed || totals.skipped ? 1 : 0,
				}, i18n.regenError).then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.regenError);
					}
					var counts = payload.data;
					Object.keys(totals).forEach(function (key) { totals[key] += counts[key]; });
					progress.textContent = counts.next + ' / ' + counts.total;
					if (counts.next < counts.total) {
						return runBatch(counts.next, counts.signature);
					}
				});
			}

			runBatch(0, '').then(function () {
				progress.remove();
				setLoading(false);
				if (!automatic || totals.failed) {
					window.alert('Generated: ' + totals.generated + ', skipped: ' + totals.skipped + ', failed: ' + totals.failed);
				}
				loadFolder(state.currentPath, { skipUnsavedCheck: true, sizesProcessed: true });
			}).catch(function (err) {
				progress.remove();
				setLoading(false);
				window.alert(err.message || i18n.regenError);
			});
		}

		function renameSelectedItem() {
			if (state.isLoading || state.selectedPaths.length !== 1 || !config.ajaxUrl || !config.nonce) {
				return;
			}
			if (!confirmDiscardDetailsIfNeeded()) {
				return;
			}

			var items = getSelectedItems();
			if (items.length !== 1) {
				return;
			}

			var item = items[0];
			var requestedName = window.prompt(
				i18n.renamePrompt || 'Enter a new name:',
				item.name
			);

			if (requestedName === null) {
				return;
			}

			var trimmed = requestedName.trim();
			if (!trimmed || trimmed === item.name) {
				return;
			}

			setLoading(true);

			postAjax(
				config.ajaxUrl,
				config.nonce,
				'afgp_rename_item',
				{
					path: item.path,
					new_name: trimmed,
				},
				i18n.renameError || 'Could not rename the selected item.'
			)
				.then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.renameError || 'Error');
					}
					var newPath = (payload.data && payload.data.path) ? payload.data.path : '';
					state.selectedPaths = newPath ? [newPath] : [];
					state.anchorPath = newPath || null;
					state.detailsItem = null;
					state.detailsDirty = false;
					setLoading(false);
					loadFolder(state.currentPath, { skipUnsavedCheck: true });
				})
				.catch(function (err) {
					setLoading(false);
					window.alert(err && err.message ? err.message : (i18n.renameError || 'Could not rename the selected item.'));
				});
		}

		function createNewFolder() {
			if (state.isLoading || !config.ajaxUrl || !config.nonce) {
				return;
			}

			var folderName = window.prompt(
				i18n.newFolderPrompt || 'Enter a name for the new folder:',
				''
			);

			if (folderName === null) {
				return;
			}

			var trimmed = folderName.trim();
			if (!trimmed) {
				return;
			}

			setLoading(true);

			postAjax(
				config.ajaxUrl,
				config.nonce,
				'afgp_create_folder',
				{
					path: state.currentPath,
					name: trimmed,
				},
				i18n.createFolderErr || 'Could not create the new folder.'
			)
				.then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.createFolderErr || 'Error');
					}
					setLoading(false);
					loadFolder(state.currentPath, { skipUnsavedCheck: true });
				})
				.catch(function (err) {
					setLoading(false);
					window.alert(err && err.message ? err.message : (i18n.createFolderErr || 'Could not create the new folder.'));
				});
		}

		function uploadSelectedFiles(fileList) {
			if (!fileList || fileList.length === 0 || state.isLoading || !config.ajaxUrl || !config.nonce) {
				return;
			}

			var maxBytes = parseInt(config.maxUploadBytes, 10) || 0;
			var maxLabel = config.maxUploadLabel || '';
			var validFiles = [];
			var oversizedErrors = [];

			for (var i = 0; i < fileList.length; i++) {
				var file = fileList[i];
				if (maxBytes > 0 && file.size > maxBytes) {
					var tpl = i18n.fileTooLarge || 'The file "%1$s" exceeds the maximum allowed upload size of %2$s.';
					oversizedErrors.push(tpl.replace('%1$s', file.name).replace('%2$s', maxLabel));
				} else {
					validFiles.push(file);
				}
			}

			if (oversizedErrors.length) {
				window.alert(oversizedErrors.join('\n'));
			}

			if (!validFiles.length) {
				if (imageInput) {
					imageInput.value = '';
				}
				return;
			}

			var formData = new FormData();
			formData.append('action', 'afgp_upload_images');
			formData.append('nonce', config.nonce);
			formData.append('path', state.currentPath);

			validFiles.forEach(function (file) {
				formData.append('images[]', file, file.name);
			});

			setLoading(true);

			fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData,
			})
				.then(function (res) {
					return parseJsonResponse(res, i18n.uploadError || 'Could not upload selected image(s).');
				})
				.then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.uploadError || 'Error');
					}
					if (payload.data && Array.isArray(payload.data.errors) && payload.data.errors.length) {
						window.alert(payload.data.errors.join('\n'));
					}
					setLoading(false);
					loadFolder(state.currentPath, { skipUnsavedCheck: true });
				})
				.catch(function (err) {
					setLoading(false);
					window.alert(err && err.message ? err.message : (i18n.uploadError || 'Could not upload selected image(s).'));
				})
				.finally(function () {
					if (imageInput) {
						imageInput.value = '';
					}
				});
		}

		function uploadSelectedZip(fileList) {
			if (!fileList || fileList.length === 0 || state.isLoading || !config.ajaxUrl || !config.nonce) {
				return;
			}

			var zipFile = fileList[0];
			var maxBytes = parseInt(config.maxUploadBytes, 10) || 0;
			var maxLabel = config.maxUploadLabel || '';

			if (maxBytes > 0 && zipFile.size > maxBytes) {
				var tpl = i18n.fileTooLarge || 'The file "%1$s" exceeds the maximum allowed upload size of %2$s.';
				window.alert(tpl.replace('%1$s', zipFile.name).replace('%2$s', maxLabel));
				if (zipInput) {
					zipInput.value = '';
				}
				return;
			}

			var formData = new FormData();
			formData.append('action', 'afgp_upload_zip');
			formData.append('nonce', config.nonce);
			formData.append('path', state.currentPath);
			formData.append('archive', zipFile, zipFile.name);

			setLoading(true);

			fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData,
			})
				.then(function (res) {
					return parseJsonResponse(res, i18n.zipError || 'Could not extract or import the ZIP archive.');
				})
				.then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.zipError || 'Error');
					}
					if (payload.data && typeof payload.data.skipped_files === 'number' && payload.data.skipped_files > 0) {
						var statsTpl = i18n.zipImportStats || 'Imported %1$s image(s) and %2$s folder(s). Skipped files: %3$s';
						window.alert(
							formatZipStats(
								statsTpl,
								payload.data.images_imported || 0,
								payload.data.folders_created || 0,
								payload.data.skipped_files
							)
						);
					}
					setLoading(false);
					loadFolder(state.currentPath, { skipUnsavedCheck: true });
				})
				.catch(function (err) {
					setLoading(false);
					window.alert(err && err.message ? err.message : (i18n.zipError || 'Could not extract or import the ZIP archive.'));
				})
				.finally(function () {
					if (zipInput) {
						zipInput.value = '';
					}
				});
		}


		function downloadCurrentFolderZip() {
			if (state.isLoading || !config.ajaxUrl || !config.nonce) {
				return;
			}

			var url = new URL(config.ajaxUrl, window.location.origin);
			url.searchParams.set('action', 'afgp_download_zip');
			url.searchParams.set('nonce', config.nonce);
			url.searchParams.set('path', state.currentPath || '');

			var link = document.createElement('a');
			link.href = url.toString();
			link.style.display = 'none';
			document.body.appendChild(link);
			link.click();
			document.body.removeChild(link);
		}

		function deleteSelectedItems() {
			var items = getSelectedItems();
			if (!items.length || state.isLoading || !config.ajaxUrl || !config.nonce) {
				return;
			}

			if (!confirmDiscardDetailsIfNeeded()) {
				return;
			}

			var confirmMsg = '';
			if (items.length === 1) {
				var single = items[0];
				var template = single.kind === 'folder'
					? (i18n.confirmFolder || 'Are you sure you want to delete the folder "%s" and all its contents?')
					: (i18n.confirmImage || 'Are you sure you want to delete "%s"?');
				confirmMsg = template.replace('%s', single.name);
			} else {
				var multiTpl = i18n.confirmMultiple || 'Are you sure you want to delete %d selected items?';
				confirmMsg = multiTpl.replace('%d', String(items.length));
			}

			if (!window.confirm(confirmMsg)) {
				return;
			}

			setLoading(true);

			postAjax(
				config.ajaxUrl,
				config.nonce,
				'afgp_delete_item',
				{
					'paths[]': items.map(function (item) {
						return item.path;
					}),
				},
				i18n.deleteError || 'Could not delete the selected item(s).'
			)
				.then(function (payload) {
					if (!payload || !payload.success) {
						throw new Error((payload && payload.data && payload.data.message) || i18n.deleteError || 'Error');
					}
					if (payload.data && Array.isArray(payload.data.errors) && payload.data.errors.length) {
						window.alert(payload.data.errors.join('\n'));
					}
					state.selectedPaths = [];
					state.anchorPath = null;
					state.detailsItem = null;
					state.detailsDirty = false;
					setLoading(false);
					loadFolder(state.currentPath, { skipUnsavedCheck: true });
				})
				.catch(function (err) {
					setLoading(false);
					window.alert(err && err.message ? err.message : (i18n.deleteError || 'Could not delete the selected item(s).'));
				});
		}

		if (detailsTitleInput) {
			detailsTitleInput.addEventListener('input', updateDetailsDirtyState);
		}
		if (detailsDescInput) {
			detailsDescInput.addEventListener('input', updateDetailsDirtyState);
			detailsDescInput.addEventListener('change', updateDetailsDirtyState);
		}
		var editorWrap = document.getElementById('afgp-details-editor-wrap');
		if (editorWrap) {
			editorWrap.addEventListener('click', function (e) {
				if (e.target && e.target.classList && e.target.classList.contains('ed_button')) {
					window.setTimeout(updateDetailsDirtyState, 0);
				}
			});
		}

		if (detailsForm) {
			detailsForm.addEventListener('submit', function (e) {
				e.preventDefault();
				if (state.isLoading || !state.detailsItem || !config.ajaxUrl || !config.nonce) {
					return;
				}

				var item = state.detailsItem;
				var titleVal = detailsTitleInput ? detailsTitleInput.value : '';
				var descVal = detailsDescInput ? detailsDescInput.value : '';

				setLoading(true);
				setDetailsStatus('', false);

				postAjax(
					config.ajaxUrl,
					config.nonce,
					'afgp_save_details',
					{
						path: item.path,
						kind: item.kind,
						title: titleVal,
						description: descVal,
					},
					i18n.updateError || 'Could not save item details.'
				)
					.then(function (payload) {
						if (!payload || !payload.success || !payload.data) {
							throw new Error((payload && payload.data && payload.data.message) || i18n.updateError || 'Error');
						}

						var savedTitle = typeof payload.data.title === 'string' ? payload.data.title : titleVal;
						var savedDesc = typeof payload.data.description === 'string' ? payload.data.description : descVal;

						state.detailsBaseline = { title: savedTitle, description: savedDesc };
						state.detailsDirty = false;

						if (detailsTitleInput) {
							detailsTitleInput.value = savedTitle;
						}
						if (detailsDescInput) {
							detailsDescInput.value = savedDesc;
						}

						var row = getRowByPath(item.path);
						if (row) {
							row.setAttribute('data-title', savedTitle);
							row.setAttribute('data-description', savedDesc);
						}

						setDetailsStatus(i18n.updateSaved || 'Details saved.', false);
					})
					.catch(function (err) {
						setDetailsStatus(
							err && err.message ? err.message : (i18n.updateError || 'Could not save item details.'),
							true
						);
					})
					.finally(function () {
						setLoading(false);
					});
			});
		}

		listPane.addEventListener('click', function (e) {
			var row = e.target.closest('.afgp-row');
			if (!row) {
				clearSelection(false);
				return;
			}

			var rowPath = row.getAttribute('data-path');
			if (!rowPath) {
				return;
			}

			if (e.shiftKey) {
				selectRangeTo(rowPath);
			} else if (e.ctrlKey || e.metaKey) {
				toggleSelection(rowPath);
			} else {
				selectSingle(rowPath, false);
			}
		});

		listPane.addEventListener('dblclick', function (e) {
			var folderRow = e.target.closest('.afgp-row-folder');
			if (!folderRow) {
				return;
			}
			e.preventDefault();
			var nextPath = folderRow.getAttribute('data-path') || '';
			loadFolder(nextPath, { clearSelectionOnLoad: true });
		});

		listPane.addEventListener('dragstart', function (e) {
			var imageRow = e.target.closest('.afgp-row-image');
			if (!imageRow) {
				return;
			}
			state.draggedImageName = imageRow.getAttribute('data-name') || null;
			imageRow.classList.add('is-dragging-row');
			if (e.dataTransfer) {
				e.dataTransfer.effectAllowed = 'move';
				e.dataTransfer.setData('text/plain', state.draggedImageName || '');
			}
		});

		listPane.addEventListener('dragover', function (e) {
			if (!state.draggedImageName) {
				return;
			}
			var targetRow = e.target.closest('.afgp-row-image');
			if (!targetRow) {
				return;
			}
			e.preventDefault();
			if (e.dataTransfer) {
				e.dataTransfer.dropEffect = 'move';
			}
			listPane.querySelectorAll('.afgp-row-image.is-drop-above, .afgp-row-image.is-drop-below').forEach(function (el) {
				el.classList.remove('is-drop-above', 'is-drop-below');
			});
			var rect = targetRow.getBoundingClientRect();
			var insertAfter = (e.clientY - rect.top) > (rect.height / 2);
			targetRow.classList.add(insertAfter ? 'is-drop-below' : 'is-drop-above');
		});

		listPane.addEventListener('drop', function (e) {
			if (!state.draggedImageName) {
				return;
			}
			var targetRow = e.target.closest('.afgp-row-image');
			if (!targetRow) {
				return;
			}
			e.preventDefault();
			var draggedRow = listPane.querySelector('.afgp-row-image[data-name="' + CSS.escape(state.draggedImageName) + '"]');
			if (draggedRow && draggedRow !== targetRow && targetRow.parentNode) {
				var rect = targetRow.getBoundingClientRect();
				var insertAfter = (e.clientY - rect.top) > (rect.height / 2);
				targetRow.parentNode.insertBefore(draggedRow, insertAfter ? targetRow.nextSibling : targetRow);
				persistCustomImageOrder();
			}
		});

		listPane.addEventListener('dragend', function () {
			state.draggedImageName = null;
			listPane.querySelectorAll('.afgp-row-image.is-dragging-row, .afgp-row-image.is-drop-above, .afgp-row-image.is-drop-below').forEach(function (el) {
				el.classList.remove('is-dragging-row', 'is-drop-above', 'is-drop-below');
			});
		});

		if (sortBtn && sortMenu) {
			sortBtn.addEventListener('click', function (e) {
				e.stopPropagation();
				var willOpen = sortMenu.hidden;
				sortMenu.hidden = !willOpen;
				sortBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
			});

			sortMenu.addEventListener('click', function (e) {
				var item = e.target.closest('.afgp-dropdown-item');
				if (!item) {
					return;
				}
				var mode = item.getAttribute('data-value') || 'custom';
				changeFolderSorting(mode);
			});

			document.addEventListener('click', function (e) {
				if (!sortMenu.hidden && !e.target.closest('.afgp-toolbar-sort')) {
					closeSortMenu();
				}
			});
		}

		if (breadcrumbList) {
			breadcrumbList.addEventListener('click', function (e) {
				var link = e.target.closest('a[data-path]');
				if (!link) {
					return;
				}
				e.preventDefault();
				var targetPath = link.getAttribute('data-path') || '';
				loadFolder(targetPath, { clearSelectionOnLoad: true });
			});
		}

		if (navBackBtn) {
			navBackBtn.addEventListener('click', function () {
				if (state.currentPath === '') {
					return;
				}
				var parts = state.currentPath.split('/');
				parts.pop();
				loadFolder(parts.join('/'), { clearSelectionOnLoad: true });
			});
		}

		if (imageInput) {
			imageInput.addEventListener('change', function () {
				uploadSelectedFiles(imageInput.files);
			});
		}

		if (zipInput) {
			zipInput.addEventListener('change', function () {
				uploadSelectedZip(zipInput.files);
			});
		}

		toolbarBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var action = btn.getAttribute('data-action');
				if (action === 'upload-image') {
					if (imageInput && !state.isLoading) {
						imageInput.click();
					}
				} else if (action === 'upload-zip') {
					if (zipInput && !state.isLoading) {
						zipInput.click();
					}
				} else if (action === 'download-zip') {
					downloadCurrentFolderZip();
				} else if (action === 'new-folder') {
					createNewFolder();
				} else if (action === 'copy') {
					copySelectedToClipboard();
				} else if (action === 'paste') {
					pasteFromClipboard();
				} else if (action === 'rename') {
					renameSelectedItem();
				} else if (action === 'regenerate-sizes') {
					regenerateCurrentFolderSizes();
				} else if (action === 'delete') {
					deleteSelectedItems();
				}
			});
		});

		function moveSelectionBy(step, extendRange) {
			var rows = getRows();
			if (!rows.length) {
				return;
			}

			var paths = rows.map(function (r) {
				return r.getAttribute('data-path');
			});

			var currentPath = state.anchorPath || (state.selectedPaths.length ? state.selectedPaths[state.selectedPaths.length - 1] : '');
			var currentIdx = currentPath ? paths.indexOf(currentPath) : -1;
			var nextIdx;

			if (currentIdx === -1) {
				nextIdx = step > 0 ? 0 : paths.length - 1;
			} else {
				nextIdx = Math.max(0, Math.min(paths.length - 1, currentIdx + step));
			}

			var nextPath = paths[nextIdx];
			if (!nextPath) {
				return;
			}

			if (extendRange) {
				selectRangeTo(nextPath);
			} else {
				selectSingle(nextPath, false);
			}

			var targetRow = getRowByPath(nextPath);
			if (targetRow && typeof targetRow.scrollIntoView === 'function') {
				targetRow.scrollIntoView({ block: 'nearest' });
			}
		}

		function openSelectedFolderIfSingle() {
			if (state.isLoading || state.selectedPaths.length !== 1) {
				return false;
			}
			var row = getRowByPath(state.selectedPaths[0]);
			if (!row || !row.classList.contains('afgp-row-folder')) {
				return false;
			}
			var nextPath = row.getAttribute('data-path') || '';
			loadFolder(nextPath, { clearSelectionOnLoad: true });
			return true;
		}

		function navigateBackOneLevel() {
			if (state.isLoading || !state.currentPath) {
				return false;
			}
			var parts = state.currentPath.split('/');
			parts.pop();
			loadFolder(parts.join('/'), { clearSelectionOnLoad: true });
			return true;
		}

		document.addEventListener('keydown', function (e) {
			if (isEditableTarget(e.target)) {
				return;
			}

			var isMod = e.ctrlKey || e.metaKey;
			var key = e.key ? e.key.toLowerCase() : '';

			if (isMod && key === 'a') {
				if (getRows().length > 0) {
					e.preventDefault();
					selectAllRows();
				}
			} else if (isMod && key === 'c') {
				if (state.selectedPaths.length > 0) {
					e.preventDefault();
					copySelectedToClipboard();
				}
			} else if (isMod && key === 'v') {
				if (state.clipboardItems.length > 0) {
					e.preventDefault();
					pasteFromClipboard();
				}
			} else if (e.key === 'F2') {
				if (state.selectedPaths.length === 1) {
					e.preventDefault();
					renameSelectedItem();
				}
			} else if (e.key === 'Delete') {
				if (state.selectedPaths.length > 0) {
					e.preventDefault();
					deleteSelectedItems();
				}
			} else if (e.key === 'Escape') {
				if (state.selectedPaths.length > 0) {
					e.preventDefault();
					clearSelection(false);
				}
			} else if (e.key === 'ArrowDown') {
				if (getRows().length > 0) {
					e.preventDefault();
					moveSelectionBy(1, Boolean(e.shiftKey));
				}
			} else if (e.key === 'ArrowUp') {
				if (getRows().length > 0) {
					e.preventDefault();
					moveSelectionBy(-1, Boolean(e.shiftKey));
				}
			} else if (e.key === 'Enter') {
				if (openSelectedFolderIfSingle()) {
					e.preventDefault();
				}
			} else if (e.key === 'Backspace') {
				if (navigateBackOneLevel()) {
					e.preventDefault();
				}
			}
		});

		initPanelResizer({
			workspaceId: 'afgp-workspace',
			leftPaneId: 'afgp-pane-list',
			resizerId: 'afgp-resizer',
			storageKey: 'afgp_workspace_left_ratio',
			minLeftPx: 260,
			minRightPx: 240,
		});

		var initialPath = loadLastFolderFromStorage();
		updateNavShortcode(initialPath);
		updateToolbarState();

		if (initialPath && config.ajaxUrl && config.nonce) {
			loadFolder(initialPath, {
				clearSelectionOnLoad: true,
				skipUnsavedCheck: true,
				fallbackToRootOnMissing: true,
			});
		}

		updateToolbarState();
	}

	/**
	 * Shared Theme Manager Workspace (used by Gallery Themes and Lightbox Themes pages).
	 */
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