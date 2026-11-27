'use strict';
// Version-specific viewer diagnostic; existing synthetic PDFs only.
const fs = require('fs');
const path = require('path');
const os = require('os');
const http = require('http');
const root = fs.realpathSync(path.resolve(__dirname, '..'));
const input = path.join(root, 'odd/scratch/verification-artifacts/pdf/run-rPrzLQ');
const inside = (a, b) => { const r = path.relative(a, b); return r && r !== '..' && !r.startsWith('..' + path.sep) && !path.isAbsolute(r); };
let artifacts, browser, server, page;
const report = { status: 'starting', requests: [], responses: [], downloads: [], console: [], errors: [], captures: [] };
function save() { if (artifacts) fs.writeFileSync(path.join(artifacts, 'manifest.json'), JSON.stringify(report, null, 2) + '\n'); }
(async () => {
  try {
    if (process.argv.length !== 2) throw Error('No arguments accepted');
    const files = {};
    for (const family of ['personnel', 'audit', 'receipt', 'annual']) {
      const pdf = fs.realpathSync(path.join(input, family + '.pdf'));
      if (!inside(root, pdf) || !fs.statSync(pdf).isFile()) throw Error('Invalid synthetic PDF: ' + family);
      files['/' + family + '.pdf'] = pdf;
    }
    let base = root;
    for (const part of ['odd', 'scratch', 'verification-artifacts', 'pdf-viewer']) {
      base = path.join(base, part);
      if (!fs.existsSync(base)) fs.mkdirSync(base);
      if (fs.lstatSync(base).isSymbolicLink() || !fs.statSync(base).isDirectory() || !inside(root, fs.realpathSync(base))) throw Error('Invalid artifact directory');
    }
    artifacts = fs.realpathSync(fs.mkdtempSync(path.join(base, 'run-')));
    if (!inside(fs.realpathSync(base), artifacts)) throw Error('Invalid artifact destination');
    report.artifacts = artifacts; report.inputs = files;
    const temp = fs.realpathSync(os.tmpdir());
    if (temp === root || inside(root, temp)) throw Error('Invalid OS temp');
    const scratch = fs.realpathSync(fs.mkdtempSync(path.join(temp, 'sgiel-pdf-viewer-')));
    report.scratch = scratch; save(); console.log('ARTIFACTS: ' + artifacts); console.log('SCRATCH: ' + scratch);
    process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(root, 'storage', 'playwright-browsers');
    const { chromium } = require('@playwright/test');
    const executablePath = chromium.executablePath(); report.executablePath = executablePath;
    if (!inside(root, fs.realpathSync(executablePath))) throw Error('Chromium outside project');
    server = http.createServer((req, res) => {
      if (req.method !== 'GET' || !Object.hasOwn(files, req.url)) { res.writeHead(404); res.end(); return; }
      const body = fs.readFileSync(files[req.url]);
      res.writeHead(200, { 'Content-Type': 'application/pdf', 'Content-Disposition': 'inline', 'Content-Length': body.length, 'Cache-Control': 'no-store' }); res.end(body);
    });
    await new Promise((resolve, reject) => { server.once('error', reject); server.listen(0, '127.0.0.1', resolve); });
    const origin = `http://127.0.0.1:${server.address().port}`;
    browser = await chromium.launch({ executablePath, headless: true, timeout: 10000, env: { PATH: process.env.PATH || '', SYSTEMROOT: process.env.SYSTEMROOT || '', WINDIR: process.env.WINDIR || '', TEMP: scratch, TMP: scratch, TMPDIR: scratch } });
    const context = await browser.newContext({ viewport: { width: 1280, height: 1100 }, acceptDownloads: false });
    await context.route('**/*', route => {
      const u = route.request().url();
      return Object.keys(files).some(p => u === origin + p) || u.startsWith('chrome-extension://') || u.startsWith('chrome://') ? route.continue() : route.abort();
    });
    page = await context.newPage(); page.setDefaultTimeout(10000);
    page.on('request', r => report.requests.push({ url: r.url(), method: r.method() }));
    page.on('requestfailed', r => report.errors.push({ request: r.url(), failure: r.failure() }));
    page.on('response', r => report.responses.push({ url: r.url(), status: r.status(), headers: r.headers() }));
    page.on('download', d => report.downloads.push({ url: d.url(), filename: d.suggestedFilename() }));
    page.on('console', m => report.console.push({ type: m.type(), text: m.text() }));
    page.on('pageerror', e => report.errors.push({ pageerror: String(e) }));
    for (const [family, count] of [['personnel', 1], ['audit', 1], ['receipt', 1], ['annual', 3]]) {
      for (let n = 1; n <= count; n++) {
        const url = `${origin}/${family}.pdf#page=${n}&view=Fit`;
        report.current = { family, page: n, url }; save();
        const response = await page.goto(url, { waitUntil: 'load', timeout: 10000 });
        if (!response || response.status() !== 200 || !response.headers()['content-type'].includes('application/pdf') || report.downloads.length) throw Error('PDF navigation failed');
        // An extension-frame event/locator is used instead of a fixed delay.
        const viewer = page.frameLocator('iframe[src^="chrome-extension://mhjfbmdgcfjbbpaeojofohoefgiehjai/"]').locator('pdf-viewer');
        await viewer.waitFor({ state: 'attached', timeout: 10000 });
        await viewer.evaluate((el, expected) => new Promise((resolve, reject) => {
          const deadline = Date.now() + 10000;
          function check() {
            if (el.loadProgress_ === 100 && el.docLength_ > 0 && el.pageNo_ === expected) return resolve();
            if (Date.now() >= deadline) return reject(new Error('viewer state timeout: ' + JSON.stringify({ loadProgress: el.loadProgress_, docLength: el.docLength_, pageNo: el.pageNo_ })));
            requestAnimationFrame(check);
          }
          check();
        }), n);
        const state = await viewer.evaluate(el => ({ loadProgress: el.loadProgress_, docLength: el.docLength_, pageNo: el.pageNo_ }));
        const filename = `${family}-page-${n}.png`;
        await page.screenshot({ path: path.join(artifacts, filename), timeout: 10000 });
        report.captures.push({ family, expectedPage: n, state, screenshot: filename }); save(); console.log(`${family} page ${n}: ${JSON.stringify(state)}`);
      }
    }
    report.status = 'viewer-state-observed-human-review-pending'; save(); console.log(report.status);
  } catch (e) {
    report.status = 'STOP'; report.errors.push(String(e));
    if (page) {
      report.frames = await Promise.all(page.frames().map(async f => ({ url: f.url(), content: await f.content().catch(err => String(err)) })));
      try { await page.screenshot({ path: path.join(artifacts, 'failure.png'), timeout: 10000 }); report.failureScreenshot = 'failure.png'; } catch (err) { report.errors.push(String(err)); }
    }
    save(); console.error('STOP: ' + e); process.exitCode = 1;
  } finally {
    if (artifacts) { fs.writeFileSync(path.join(artifacts, 'console.json'), JSON.stringify(report.console, null, 2)); fs.writeFileSync(path.join(artifacts, 'errors.json'), JSON.stringify(report.errors, null, 2)); save(); }
    if (browser) await browser.close();
    if (server) await new Promise(resolve => server.close(resolve));
  }
})();
