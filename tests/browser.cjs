const path = require('node:path');
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const engine = require('playwright-core')[process.env.BROWSER_ENGINE || 'chromium'];

async function run() {
	const browser = await engine.launch({ channel: process.env.BROWSER_CHANNEL, headless: true });
	try {
		const page = await browser.newPage();
		page.setDefaultTimeout(5000);
		const errors = [];
		page.on('pageerror', err => errors.push(err.message));
		await page.route('https://gallery.test/**', route => route.fulfill({
			contentType: 'image/gif',
			body: Buffer.from('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==', 'base64'),
		}));
		const html = execFileSync(process.env.PHP_BINARY || 'php', [path.join(__dirname, 'render.php')], {encoding:'utf8'});
		await page.setContent('<!doctype html><html lang="en"><body>' + html + '</body></html>');
		for (const theme of ['gallery-themes/simple', 'gallery-themes/masonry', 'gallery-themes/swiper', 'gallery-themes/stpageflip', 'lightbox-themes/glightbox']) {
			const root = path.join(__dirname, '..', theme);
			const meta = require(path.join(root, 'theme.json'));
			for (const file of meta.styles || []) await page.addStyleTag({path:path.join(root, file)});
			for (const file of meta.scripts || []) {
				if (theme === 'gallery-themes/stpageflip' && file === 'script.js') {
					await page.evaluate(() => {
						const OriginalPageFlip = window.St.PageFlip;
						window.__afgpPageFlipOptions = null;
						window.St.PageFlip = class extends OriginalPageFlip {
							constructor(element, options) {
								super(element, options);
								window.__afgpPageFlipOptions = this.getSettings();
							}
						};
					});
				}
				await page.addScriptTag({path:path.join(root, file)});
			}
		}
		await page.addStyleTag({content:'button { box-sizing: border-box; padding: 15px 30px; }'});
		assert.deepEqual(errors, []);
		const swiperNavigation = await page.locator('.afgp-theme-swiper .swiper-button-prev, .afgp-theme-swiper .swiper-button-next').evaluateAll(buttons => buttons.map(button => ({
			padding: getComputedStyle(button).padding,
			iconWidth: button.querySelector('svg').getBoundingClientRect().width
		})));
		assert.equal(swiperNavigation.length, 2);
		assert(swiperNavigation.every(button => button.padding === '0px' && button.iconWidth > 0));
		const flipbookOptions = await page.evaluate(() => window.__afgpPageFlipOptions);
		assert.equal(flipbookOptions.width, 640);
		assert.equal(flipbookOptions.height, 800);
		assert.equal(flipbookOptions.autoSize, true);
		assert.equal(flipbookOptions.minWidth, 100);
		assert.equal(flipbookOptions.maxWidth, 2000);
		assert.equal(flipbookOptions.minHeight, 100);
		assert.equal(flipbookOptions.maxHeight, 2000);
		assert.notEqual(await page.locator('.stf__wrapper').first().evaluate(el => el.style.paddingBottom), '0px');
		assert.equal(await page.locator('.afgp-gallery img:not([alt]), .afgp-gallery img[alt=""]').count(), 0);
		assert.equal(await page.locator('.afgp-gallery img:not([srcset])').count(), 0);
		const simpleImage = page.locator('.afgp-theme-simple img').first();
		await simpleImage.scrollIntoViewIfNeeded();
		await simpleImage.evaluate(img => img.decode());
		assert.match(await simpleImage.evaluate(img => img.currentSrc), /s-1.gif/);
		assert(await page.locator('.afgp-gallery img[loading="lazy"]').count() >= 8);
		for (const theme of ['simple', 'masonry']) {
			const link = page.locator('.afgp-theme-' + theme + ' a[data-afgp-lightbox-item]').first();
			await link.focus();
			await page.keyboard.press('Enter');
			await page.waitForSelector('.gclose:focus');
			await page.keyboard.press('Escape');
			await page.waitForSelector('.glightbox-container', {state:'detached'});
			assert(await link.evaluate(el => el === document.activeElement));
		}
		await page.getByRole('button', {name:'Next slide'}).press('Enter');
		await page.waitForFunction(() => document.querySelector('.swiper').swiper.realIndex === 1);
		await page.getByRole('button', {name:'Next page'}).press('Enter');
		await page.waitForFunction(() => !document.querySelector('.afgp-theme-flipbook__status').textContent.trim().startsWith('1 /'));
		assert.deepEqual(errors, []);
		console.log('PASS keyboard navigation and focus in', browser.version());
	} finally {
		await browser.close();
	}
}
run().catch(err => { console.error(err); process.exitCode = 1; });
