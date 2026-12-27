const fs = require('fs');
const path = require('path');
const { chromium } = require('C:/Users/KEV Dev/AppData/Roaming/npm/node_modules/@playwright/cli/node_modules/playwright');

const format = process.argv[2] || 'landscape';
const fps = 30;
const duration = 33;
const totalFrames = Math.round(fps * duration);
const sizes = format === 'vertical' ? { width: 1080, height: 1920 } : { width: 1920, height: 1080 };
const outDir = path.join(__dirname, 'frames', format);

(async () => {
  fs.rmSync(outDir, { recursive: true, force: true });
  fs.mkdirSync(outDir, { recursive: true });
  const browser = await chromium.launch({ headless: true, channel: 'chrome' });
  const page = await browser.newPage({ viewport: sizes, deviceScaleFactor: 1 });
  page.on('console', (message) => console.log('console:', message.type(), message.text()));
  page.on('pageerror', (error) => console.log('pageerror:', error.message));
  await page.goto(`http://127.0.0.1:8765/ad/index.html?render=1&format=${format}`, { waitUntil: 'load' });
  await page.waitForFunction(() => window.__ready === true, null, { timeout: 30000 });
  for (let frame = 0; frame < totalFrames; frame += 1) {
    const time = frame / fps;
    await page.evaluate((value) => window.__seek(value), time);
    await page.screenshot({
      path: path.join(outDir, `frame_${String(frame).padStart(5, '0')}.jpg`),
      type: 'jpeg',
      quality: 95,
    });
    if (frame % 30 === 0) {
      console.log(`${format} ${frame}/${totalFrames}`);
    }
  }
  await browser.close();
  console.log(`${format} done ${totalFrames} frames`);
})().catch((error) => {
  console.error(error);
  process.exit(1);
});
