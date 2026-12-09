(function () {
	'use strict';

	function createMasonryInstance(grid, options) {
		if (typeof window.Masonry === 'function') {
			return new window.Masonry(grid, options);
		}

		if (
			typeof window.jQuery === 'function' &&
			window.jQuery.fn &&
			typeof window.jQuery.fn.masonry === 'function'
		) {
			var $grid = window.jQuery(grid);
			$grid.masonry(options);
			return $grid.data('masonry') || null;
		}

		return null;
	}

	function initMasonryGrid(grid) {
		if (!grid) {
			return;
		}

		var msnry = createMasonryInstance(grid, {
			itemSelector: '.afgp-theme-masonry__item',
			columnWidth: '.afgp-theme-masonry__sizer',
			gutter: '.afgp-theme-masonry__gutter',
			percentPosition: true
		});

		if (!msnry) {
			return;
		}

		var rafId = null;
		function relayout() {
			if (rafId) {
				window.cancelAnimationFrame(rafId);
			}
			rafId = window.requestAnimationFrame(function () {
				rafId = null;
				if (typeof msnry.reloadItems === 'function') {
					msnry.reloadItems();
				}
				if (typeof msnry.layout === 'function') {
					msnry.layout();
				}
			});
		}

		var imgs = grid.querySelectorAll('img');
		imgs.forEach(function (img) {
			if (img.complete) {
				return;
			}
			img.addEventListener('load', relayout, { once: true });
			img.addEventListener('error', relayout, { once: true });
			if (typeof img.decode === 'function') {
				img.decode().then(relayout).catch(function () {});
			}
		});

		if (typeof window.ResizeObserver === 'function') {
			var ro = new window.ResizeObserver(function () {
				relayout();
			});
			ro.observe(grid);
		}

		window.addEventListener('resize', relayout);

		window.addEventListener('load', function () {
			relayout();
			window.setTimeout(relayout, 120);
		});

		relayout();
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('[data-afgp-masonry]').forEach(initMasonryGrid);
	});
})();