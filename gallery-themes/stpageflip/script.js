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

	function initFlipbook(stageEl) {
		var PageFlipCtor = getPageFlipCtor();
		if (!stageEl || stageEl.dataset.fgFlipbookReady === '1' || !PageFlipCtor) {
			return;
		}

		var bookEl = stageEl.querySelector('.fg-theme-flipbook__book');
		if (!bookEl) {
			return;
		}

		var pages = bookEl.querySelectorAll('.fg-theme-flipbook__page');
		if (!pages.length) {
			return;
		}

		var cfg = parseConfig(stageEl.dataset.fgFlipbook);
		var baseWidth = Number(cfg.width) > 0 ? Number(cfg.width) : 550;
		var baseHeight = Number(cfg.height) > 0 ? Number(cfg.height) : 733;
		var showCover = Boolean(cfg.showCover);

		var pageFlip = new PageFlipCtor(bookEl, {
			width: baseWidth,
			height: baseHeight,
			size: 'stretch',
			minWidth: 260,
			maxWidth: baseWidth * 2,
			minHeight: 340,
			maxHeight: baseHeight * 2,
			maxShadowOpacity: 0.45,
			showCover: showCover,
			mobileScrollSupport: true,
			usePortrait: true
		});

		pageFlip.loadFromHTML(pages);
		stageEl.dataset.fgFlipbookReady = '1';

		var prevBtn = stageEl.querySelector('.fg-theme-flipbook__btn--prev');
		var nextBtn = stageEl.querySelector('.fg-theme-flipbook__btn--next');
		var statusEl = stageEl.querySelector('.fg-theme-flipbook__status');
		var totalPages = pages.length;

		function updateControls() {
			var current = typeof pageFlip.getCurrentPageIndex === 'function' ? pageFlip.getCurrentPageIndex() : 0;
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
				pageFlip.flipPrev();
			});
		}

		if (nextBtn) {
			nextBtn.addEventListener('click', function () {
				pageFlip.flipNext();
			});
		}

		pageFlip.on('flip', updateControls);
		pageFlip.on('changeOrientation', updateControls);
		updateControls();
	}

	function initAll() {
		document.querySelectorAll('[data-fg-flipbook]').forEach(initFlipbook);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAll);
	} else {
		initAll();
	}
})(window, document);