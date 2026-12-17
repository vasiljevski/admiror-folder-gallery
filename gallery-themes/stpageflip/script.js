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

	function initFlipbook(stageEl) {
		var PageFlipCtor = getPageFlipCtor();
		if (!stageEl || stageEl.dataset.fgFlipbookReady === '1' || !PageFlipCtor) {
			return;
		}

		var bookEl = stageEl.querySelector('.afgp-theme-flipbook__book');
		if (!bookEl) {
			return;
		}

		var pages = bookEl.querySelectorAll('.afgp-theme-flipbook__page');
		if (!pages.length) {
			return;
		}

		var cfg = parseConfig(stageEl.dataset.afgpFlipbook);
		var pageWidth = Number(cfg.pageWidth) > 0 ? Number(cfg.pageWidth) : 550;
		var pageHeight = Number(cfg.pageHeight) > 0 ? Number(cfg.pageHeight) : 733;
		var useHardcover = Boolean(cfg.useHardcover);
		var startFromRight = typeof cfg.startFromRight === 'boolean'
			? cfg.startFromRight
			: (typeof cfg.showCover === 'boolean' ? cfg.showCover : true);
		var totalPages = pages.length;

		var pageFlip = new PageFlipCtor(bookEl, {
			width: pageWidth,
			height: pageHeight,
			size: 'stretch',
			maxShadowOpacity: 0.4,
			showCover: startFromRight,
			mobileScrollSupport: true,
			swipeDistance: 65,
			usePortrait: true
		});

		pageFlip.loadFromHTML(pages);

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