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

	function initCarousel(el) {
		if (!el || el.dataset.fgSwiperReady === '1' || typeof window.Swiper !== 'function') {
			return;
		}

		var cfg = parseConfig(el.dataset.afgpSwiper);
		var slideCount = el.querySelectorAll('.swiper-slide').length;

		var options = {
			slidesPerView: 1,
			spaceBetween: 0,
			autoHeight: Boolean(cfg.autoHeight),
			loop: slideCount > 1,
			watchOverflow: true,
			navigation: {
				nextEl: el.querySelector('.swiper-button-next'),
				prevEl: el.querySelector('.swiper-button-prev')
			}
		};

		if (cfg.dots) {
			options.pagination = {
				el: el.querySelector('.swiper-pagination'),
				clickable: true
			};
		}

		if (cfg.autoplay && slideCount > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			options.autoplay = {
				delay: 4000,
				disableOnInteraction: true,
				pauseOnMouseEnter: true
			};
		}

		var swiperInstance = new window.Swiper(el, options);
		el.dataset.fgSwiperReady = '1';
		if (options.autoplay) {
			el.addEventListener('focusin', function () { swiperInstance.autoplay.stop(); });
		}

		if (options.autoHeight && swiperInstance) {
			el.querySelectorAll('img').forEach(function (img) {
				if (img.complete) {
					return;
				}
				img.addEventListener('load', function () {
					swiperInstance.update();
					if (typeof swiperInstance.updateAutoHeight === 'function') {
						swiperInstance.updateAutoHeight();
					}
				}, { once: true });
			});
		}
	}

	function initAll() {
		document.querySelectorAll('[data-afgp-swiper]').forEach(initCarousel);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAll);
	} else {
		initAll();
	}
})(window, document);