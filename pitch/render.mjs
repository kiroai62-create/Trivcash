// Renders deck.html to TrivCash-Investor-Deck.pdf and slide PNGs (for review).
// Usage: node pitch/render.mjs [chromium-executable]
import { chromium } from 'playwright-core';
import path from 'node:path';
import fs from 'node:fs';
const dir = path.dirname(new URL(import.meta.url).pathname);
const browser = await chromium.launch({ executablePath: process.argv[2] || undefined, args: ['--no-sandbox'] });
const page = await browser.newPage({ viewport: { width: 1920, height: 1080 } });
await page.goto('file://' + path.join(dir, 'deck.html'), { waitUntil: 'networkidle' });
await page.pdf({ path: path.join(dir, 'TrivCash-Investor-Deck.pdf'), width: '1920px', height: '1080px', printBackground: true, preferCSSPageSize: true });
fs.mkdirSync(path.join(dir, 'preview'), { recursive: true });
const slides = await page.$$('section.slide');
for (let i = 0; i < slides.length; i++) await slides[i].screenshot({ path: path.join(dir, 'preview', `slide-${String(i + 1).padStart(2, '0')}.png`) });
console.log(`${slides.length} slides rendered`);
await browser.close();
