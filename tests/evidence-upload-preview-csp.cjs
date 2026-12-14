'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {chromium} = require('@playwright/test');
const root = path.resolve(__dirname, '..');
const source = fs.readFileSync(path.join(root, 'index.php'), 'utf8');
const matches = [...source.matchAll(/header\("Content-Security-Policy: ([^"\r\n]+)"\);/g)];
assert.equal(matches.length, 1, 'one literal CSP header required');
const policy = matches[0][1];
const helper = fs.readFileSync(path.join(root, 'public/evidence-upload.js'), 'utf8');
const candidates = [process.env.PLAYWRIGHT_EXECUTABLE_PATH, chromium.executablePath(), 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe', 'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe', '/usr/bin/google-chrome', '/usr/bin/chromium'].filter(Boolean);
const executablePath = candidates.find(p => fs.existsSync(p));
assert.ok(executablePath, 'installed Chrome/Chromium or PLAYWRIGHT_EXECUTABLE_PATH required');
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aN0AAAAASUVORK5CYII=', 'base64');
const jpeg = Buffer.from('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAgP/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwCwAB//2Q==', 'base64');
(async () => {
    const browser = await chromium.launch({executablePath, headless: true, timeout: 10000});
    try {
        const page = await browser.newPage();
        page.setDefaultTimeout(3000);
        const unexpected = [], violations = [], errors = [];
        page.on('console', m => { if (m.type() === 'error') errors.push(m.text()); });
        await page.exposeFunction('recordViolation', value => violations.push(value));
        await page.addInitScript(() => document.addEventListener('securitypolicyviolation', e => window.recordViolation(e.blockedURI)));
        await page.route('**/*', async route => {
            const url = route.request().url();
            if (url === 'http://preview.test/') return route.fulfill({status: 200, headers: {'content-security-policy': policy, 'content-type': 'text/html'}, body: '<form><input id="evidence-file" type="file" required><span id="evidence-status" role="status" aria-live="polite"></span><img id="evidence-preview" hidden></form><script src="/helper.js"></script>'});
            if (url === 'http://preview.test/helper.js') return route.fulfill({status: 200, contentType: 'application/javascript', body: helper});
            unexpected.push(url); return route.abort();
        });
        await page.goto('http://preview.test/');
        for (const [name, mimeType, buffer] of [['tiny.png', 'image/png', png], ['tiny.jpg', 'image/jpeg', jpeg]]) {
            await page.locator('#evidence-file').setInputFiles({name, mimeType, buffer});
            await page.waitForTimeout(300);
            const state = await page.locator('#evidence-preview').evaluate(img => ({width: img.naturalWidth, hidden: img.hidden, src: img.src}));
            if (!state.width) {
                const categories = violations.map(uri => uri.replace(/:$/, ''));
                console.error(`preview blocked: ${name} naturalWidth=${state.width} blockedURI categories=${JSON.stringify(categories)} consoleErrors=${errors.length} unexpectedRequests=${unexpected.length}`);
                assert.ok(state.width > 0, 'image must render under actual CSP');
            }
            assert.equal(state.hidden, false);
            assert.ok(state.src.startsWith('data:'));
        }
        await page.locator('#evidence-file').setInputFiles({name: 'a.pdf', mimeType: 'application/pdf', buffer: Buffer.from('%PDF')});
        assert.equal(await page.locator('#evidence-preview').evaluate(img => img.hidden && !img.hasAttribute('src')), true);
        assert.deepEqual(violations, []); assert.deepEqual(errors, []); assert.deepEqual(unexpected, []);
        console.log('PASS evidence preview CSP: PNG, JPEG, PDF; no violations, console errors or unexpected requests');
    } finally { await browser.close(); }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
