const fs = require('fs');
const path = require('path');
const { chromium } = require('C:/Users/KEV Dev/AppData/Roaming/npm/node_modules/@playwright/cli/node_modules/playwright');

const format = process.argv[2] || 'landscape';
const sizes = format === 'vertical' ? { width: 1080, height: 1920 } : { width: 1920, height: 1080 };
const times = format === 'vertical'
  ? [1.2, 4.0, 6.2, 9.2, 11.8, 13.2, 16.2, 18.4, 19.8, 22.6, 24.4, 26.6, 28.6, 32.6]
  : [1.2, 4.0, 6.2, 9.2, 11.8, 13.2, 16.2, 18.4, 19.8, 22.6, 24.4, 26.6, 28.6, 32.6];

(async () => {
  const outDir = path.join(__dirname, 'snapshots');
  fs.mkdirSync(outDir, { recursive: true });
  const browser = await chromium.launch({ headless: true, channel: 'chrome' });
  const page = await browser.newPage({ viewport: sizes, deviceScaleFactor: 1 });
  page.on('console', (message) => console.log('console:', message.type(), message.text()));
  page.on('pageerror', (error) => console.log('pageerror:', error.message));
  await page.goto(`http://127.0.0.1:8765/ad/index.html?render=1&format=${format}`, { waitUntil: 'load' });
  await page.waitForFunction(() => window.__ready === true, null, { timeout: 30000 });
  for (let index = 0; index < times.length; index += 1) {
    const time = times[index];
    await page.evaluate((value) => window.__seek(value), time);
    await page.waitForTimeout(80);
    await page.screenshot({ path: path.join(outDir, `${format}-${String(index).padStart(2, '0')}-${time.toFixed(1)}.jpg`), type: 'jpeg', quality: 88 });
    console.log('shot', format, time);
  }
  await browser.close();
})().catch((error) => { console.error(error); process.exit(1); });
