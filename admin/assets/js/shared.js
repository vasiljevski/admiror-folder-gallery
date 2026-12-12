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
	window.AFGPAdmin = { isEditableTarget, escapeHtml, escapeAttr, formatZipStats, parseJsonResponse, postAjax, fallbackCopyText, copyTextWithFeedback, initPanelResizer };
})(window, document);
