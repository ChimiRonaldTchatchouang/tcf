// Rend des SVG en PNG avec le Chromium de Playwright : node render.cjs dossier_svg dossier_png
const { chromium } = require('playwright');
const { readdirSync, readFileSync } = require('node:fs');
const { join, basename } = require('node:path');
(async () => {
  const [src, dest] = process.argv.slice(2);
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 800, height: 560 }, deviceScaleFactor: 1 });
  for (const f of readdirSync(src).filter((n) => n.endsWith('.svg'))) {
    await page.setContent(`<html><body style="margin:0">${readFileSync(join(src, f), 'utf8')}</body></html>`);
    await page.locator('svg').screenshot({ path: join(dest, basename(f, '.svg') + '.png') });
  }
  await browser.close();
})();
