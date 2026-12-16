(function (window, document) {
	'use strict';

	function parseConfig(raw) {
		if (!raw) {
			return {};
		}
		try {
			var parsed = JSON.parse(raw);
			return parsed && typeof parsed === 'object' ? parsed : {};
		} catch (err) {
			return {};
		}
	}

	function getPageFlipCtor() {
		if (window.St && typeof window.St.PageFlip === 'function') {
			return window.St.PageFlip;
		}
		if (typeof window.PageFlip === 'function') {
			return window.PageFlip;
		}
		return null;
	}

	function normalizeCssHeight(rawHeight) {
		if (typeof rawHeight !== 'string') {
			return '';
		}
		var trimmed = rawHeight.trim();
		if (!trimmed || trimmed.toLowerCase() === 'auto') {
			return '';
		}
		if (/^\d+(\.\d+)?$/.test(trimmed)) {
			return trimmed + 'px';
		}
		return trimmed;
	}

	function applyHardcoverDensity(pageFlip, totalPages, useHardcover) {
		if (!pageFlip || typeof pageFlip.getPage !== 'function' || totalPages < 1) {
			return;
		}

		var density = useHardcover ? 'hard' : 'soft';
		var targets = [0];
		if (totalPages - 1 !== 0) {
			targets.push(totalPages - 1);
		}

		targets.forEach(function (idx) {
			var page = pageFlip.getPage(idx);
			if (!page) {
				return;
			}
			if (typeof page.setDensity === 'function') {
				page.setDensity(density);
			}
			if (typeof page.setDrawingDensity === 'function') {
				page.setDrawingDensity(density);
			}
		});
	}

	function syncCustomHeight(viewportEl, customHeight, pageFlip, baseHeight) {
		if (!viewportEl || !customHeight) {
			return baseHeight;
		}

		viewportEl.style.height = customHeight;
		var measured = viewportEl.clientHeight;
		if (!measured || measured <= 0) {
			return baseHeight;
		}

		var settings = pageFlip && typeof pageFlip.getSettings === 'function' ? pageFlip.getSettings() : null;
		if (settings) {
			settings.height = measured;
			settings.maxHeight = measured;
			settings.minHeight = Math.min(200, measured);
		}

		return measured;
	}

	function initFlipbook(stageEl) {
		var PageFlipCtor = getPageFlipCtor();
		if (!stageEl || stageEl.dataset.fgFlipbookReady === '1' || !PageFlipCtor) {
			return;
		}

		var viewportEl = stageEl.querySelector('.afgp-theme-flipbook__viewport');
		var bookEl = stageEl.querySelector('.afgp-theme-flipbook__book');
		if (!bookEl) {
			return;
		}

		var pages = bookEl.querySelectorAll('.afgp-theme-flipbook__page');
		if (!pages.length) {
			return;
		}

		var cfg = parseConfig(stageEl.dataset.afgpFlipbook);
		var baseWidth = Number(cfg.width) > 0 ? Number(cfg.width) : 550;
		var baseHeight = Number(cfg.height) > 0 ? Number(cfg.height) : 733;
		var customHeight = normalizeCssHeight(cfg.height);
		var useHardcover = Boolean(cfg.useHardcover);
		var startFromRight = typeof cfg.startFromRight === 'boolean'
			? cfg.startFromRight
			: (typeof cfg.showCover === 'boolean' ? cfg.showCover : true);
		var totalPages = pages.length;

		var initialHeight = baseHeight;
		if (viewportEl && customHeight) {
			viewportEl.style.height = customHeight;
			if (viewportEl.clientHeight > 0) {
				initialHeight = viewportEl.clientHeight;
			}
		}

		var pageFlip = new PageFlipCtor(bookEl, {
			width: baseWidth,
			height: initialHeight,
			size: 'stretch',
			minWidth: 260,
			maxWidth: baseWidth * 2,
			minHeight: customHeight ? Math.min(200, initialHeight) : 340,
			maxHeight: customHeight ? initialHeight : baseHeight * 2,
			maxShadowOpacity: 0.4,
			showCover: startFromRight,
			mobileScrollSupport: true,
			swipeDistance: 65,
			usePortrait: true
		});

		pageFlip.loadFromHTML(pages);

		if (customHeight && viewportEl) {
			syncCustomHeight(viewportEl, customHeight, pageFlip, baseHeight);
			if (typeof pageFlip.update === 'function') {
				pageFlip.update();
			}
		}

		applyHardcoverDensity(pageFlip, totalPages, useHardcover);
		stageEl.dataset.fgFlipbookReady = '1';

		var prevBtn = stageEl.querySelector('.afgp-theme-flipbook__btn--prev');
		var nextBtn = stageEl.querySelector('.afgp-theme-flipbook__btn--next');
		var statusEl = stageEl.querySelector('.afgp-theme-flipbook__status');

		function updateControls() {
			var current = typeof pageFlip.getCurrentPageIndex === 'function' ? pageFlip.getCurrentPageIndex() : 0;
			if (current < 0) {
				current = 0;
			}
			if (statusEl) {
				statusEl.textContent = (current + 1) + ' / ' + totalPages;
			}
			if (prevBtn) {
				prevBtn.disabled = current <= 0;
			}
			if (nextBtn) {
				nextBtn.disabled = current >= totalPages - 1;
			}
		}

		if (prevBtn) {
			prevBtn.addEventListener('click', function () {
				if (typeof pageFlip.flipPrev === 'function') {
					pageFlip.flipPrev();
				}
			});
		}

		if (nextBtn) {
			nextBtn.addEventListener('click', function () {
				if (typeof pageFlip.flipNext === 'function') {
					pageFlip.flipNext();
				}
			});
		}

		// Ispravljanje obrnutog horizontalnog swipe smera na touch uredjajima
		var touchStartX = null;
		var touchStartY = null;

		stageEl.addEventListener('touchstart', function (e) {
			if (!e.touches || e.touches.length !== 1) {
				touchStartX = null;
				touchStartY = null;
				return;
			}
			touchStartX = e.touches[0].clientX;
			touchStartY = e.touches[0].clientY;
		}, { capture: true, passive: true });

		stageEl.addEventListener('touchend', function (e) {
			if (touchStartX === null || touchStartY === null || !e.changedTouches || !e.changedTouches.length) {
				touchStartX = null;
				touchStartY = null;
				return;
			}

			var dx = e.changedTouches[0].clientX - touchStartX;
			var dy = e.changedTouches[0].clientY - touchStartY;
			touchStartX = null;
			touchStartY = null;

			if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) >= 40) {
				e.stopPropagation();
				if (typeof e.stopImmediatePropagation === 'function') {
					e.stopImmediatePropagation();
				}
				if (dx < 0 && typeof pageFlip.flipNext === 'function') {
					pageFlip.flipNext();
				} else if (dx > 0 && typeof pageFlip.flipPrev === 'function') {
					pageFlip.flipPrev();
				}
			}
		}, { capture: true });

		pageFlip.on('init', function () {
			if (customHeight && viewportEl) {
				syncCustomHeight(viewportEl, customHeight, pageFlip, baseHeight);
			}
			applyHardcoverDensity(pageFlip, totalPages, useHardcover);
			updateControls();
		});
		pageFlip.on('update', function () {
			applyHardcoverDensity(pageFlip, totalPages, useHardcover);
		});
		pageFlip.on('flip', updateControls);
		pageFlip.on('changeOrientation', updateControls);
		updateControls();

		// Osvezi samo kada se stvarno promeni sirina stage-a (ignorisi promene visine adresne trake na mobilnom)
		var lastWidth = stageEl.clientWidth;
		var resizeTimer = null;

		window.addEventListener('resize', function () {
			window.clearTimeout(resizeTimer);
			resizeTimer = window.setTimeout(function () {
				var currentWidth = stageEl.clientWidth;
				if (Math.abs(currentWidth - lastWidth) < 4) {
					return;
				}
				lastWidth = currentWidth;
				var savedIndex = typeof pageFlip.getCurrentPageIndex === 'function' ? pageFlip.getCurrentPageIndex() : 0;
				if (customHeight && viewportEl) {
					syncCustomHeight(viewportEl, customHeight, pageFlip, baseHeight);
				}
				if (typeof pageFlip.update === 'function') {
					pageFlip.update();
				}
				applyHardcoverDensity(pageFlip, totalPages, useHardcover);
				if (savedIndex > 0 && typeof pageFlip.turnToPage === 'function') {
					pageFlip.turnToPage(savedIndex);
				}
				updateControls();
			}, 150);
		});
	}

	function initAll() {
		document.querySelectorAll('[data-afgp-flipbook]').forEach(initFlipbook);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAll);
	} else {
		initAll();
	}
})(window, document);