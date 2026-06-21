#!/usr/bin/env node
/**
 * Export brochure HTML → PDF (8 slides, 1080×1527 px).
 * Requires: local server + Google Chrome.
 * Usage: ./generate-brochure-pdf.mjs [baseUrl] [output.pdf]
 */
import { spawnSync } from 'child_process';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const root = path.dirname(fileURLToPath(import.meta.url));
const baseUrl = (process.argv[2] || 'http://127.0.0.1:8080').replace(/\/$/, '');
const outPath = path.resolve(process.argv[3] || path.join(root, 'Brochure-Immobilier-Chalais.pdf'));
const url = `${baseUrl}/${encodeURIComponent('Brochure Immobilier Chalais.html')}?pdf=1`;

const chromeCandidates = [
  process.env.CHROME_PATH,
  '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  '/Applications/Chromium.app/Contents/MacOS/Chromium',
  'google-chrome',
  'chromium',
].filter(Boolean);

const chrome = chromeCandidates.find((p) => p.includes('/') ? fs.existsSync(p) : true);
if (!chrome) {
  console.error('Google Chrome introuvable. Définissez CHROME_PATH.');
  process.exit(1);
}

if (fs.existsSync(outPath)) fs.unlinkSync(outPath);

const args = [
  '--headless=new',
  '--disable-gpu',
  '--no-first-run',
  '--no-default-browser-check',
  '--run-all-compositor-stages-before-draw',
  '--virtual-time-budget=20000',
  `--print-to-pdf=${outPath}`,
  '--no-pdf-header-footer',
  url,
];

console.log('Export PDF →', outPath);
const res = spawnSync(chrome, args, { stdio: 'inherit' });
if (res.status !== 0 || !fs.existsSync(outPath)) {
  console.error('Échec export PDF (code', res.status, ')');
  process.exit(res.status || 1);
}

const size = (fs.statSync(outPath).size / 1024 / 1024).toFixed(2);
console.log(`OK — ${size} Mo`);
