// Снимки рисунков для записки из screens.html: каркасы и мокапы (по три экрана в ряд).
// Запуск: node docs/pz/mockups/shoot.mjs (нужен Playwright из docs/screenshots/tools)
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
const here = dirname(fileURLToPath(import.meta.url));
const require = createRequire(join(here, '../../screenshots/tools/package.json'));
const { chromium } = require('playwright');
const browser = await chromium.launch({ channel: 'chromium' });
const page = await browser.newPage({ viewport: { width: 1300, height: 1900 }, deviceScaleFactor: 2 });
await page.goto('file://' + join(here, 'screens.html'));
await page.evaluate(() => document.fonts.ready);
for (const id of ['wireframes', 'mockups']) {
    await page.locator('#' + id).screenshot({ path: join(here, `${id}.png`) });
}
await browser.close();
console.log('wireframes.png, mockups.png');
