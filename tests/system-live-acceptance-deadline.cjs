'use strict';

const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const path = require('node:path');

// Execute the actual runner in an isolated process with a synthetic Playwright.
// No credentials, browser, network or application services are used.
if (process.argv[2] === 'child') {
  const fs = require('node:fs');
  const vm = require('node:vm');
  const runner = path.join(__dirname, 'system-live-acceptance.cjs');
  let source = fs.readFileSync(runner, 'utf8').replace('}, 300000);', '}, 20);').replace('}, 5000);', '}, 80);');
  const mode = process.argv[3];
  const counts = { context: 0, browser: 0 };
  const close = name => () => {
    counts[name]++;
    if (mode === 'stuck') return new Promise(() => {});
    if (mode === 'late') return new Promise(resolve => setTimeout(resolve, 120));
    if (mode === 'reject') return Promise.reject(new Error('close failed'));
    return Promise.resolve();
  };
  let current = 'http://localhost/SGIEL/login';
  let routeHandler;
  const locator = { locator() { return this; }, async count() { return 1; }, async inputValue() { return 'csrf'; }, async getAttribute() { return '/SGIEL/login'; }, async fill() {}, async click() { await routeHandler({ request: () => ({ url: () => 'http://localhost/SGIEL/login', method: () => 'POST', isNavigationRequest: () => true }), async continue() {}, async abort() {} }); }, async textContent() { return 'offline'; }, async isVisible() { return false; } };
  const page = { on() {}, url() { return current; }, locator() { return locator; }, async waitForLoadState() {}, async waitForResponse() { return { status: () => 303 }; }, async setViewportSize() {}, async evaluate() { return false; }, goto(url) {
    if (mode !== 'success') return new Promise((_, reject) => setTimeout(() => reject(new Error('interrupted')), 35));
    current = url;
    return Promise.resolve({ status: () => 200 });
  } };
  if (mode === 'success') {
    // Exercise normal completion without inventing a live PASS: the offline fake
    // deliberately leaves the consultant unavailable, so the report is incomplete.
    page.waitForLoadState = async () => { current = 'http://localhost/SGIEL/'; };
    source = source.replace('}, 20);', '}, 1000);');
  }
  const context = { close: close('context'), setDefaultTimeout() {}, setDefaultNavigationTimeout() {}, async route(_pattern, handler) { routeHandler = handler; }, async newPage() { return page; } };
  const browser = { close: close('browser'), async newContext() { return context; } };
  const fakeProcess = Object.create(process);
  fakeProcess.env = { SGIEL_E2E_USER: 'offline', SGIEL_E2E_PASSWORD: 'offline' };
  process.on('exit', () => console.error(JSON.stringify(counts)));
  // Keep the child alive to expose a stale unref'ed emergency timer.
  setTimeout(() => {}, 150);
  const localRequire = name => name === 'playwright' ? { chromium: { async launch() { return browser; } } } : require(name.startsWith('./') ? path.join(__dirname, name) : name);
  vm.runInThisContext('(function(require, process){' + source + '\n})', { filename: runner })(localRequire, fakeProcess);
} else {
  for (const mode of ['normal', 'reject', 'stuck', 'late', 'success']) {
    const result = spawnSync(process.execPath, [__filename, 'child', mode], { encoding: 'utf8', timeout: 2000 });
    assert.equal(result.error, undefined, `${mode}: ${result.error}`);
    assert.equal(result.status, 1, `${mode}: exit ${result.status}`);
    const lines = result.stdout.trim().split('\n');
    assert.equal(lines.length, 1, `${mode}: expected one JSON report, got ${result.stdout}`);
    assert.equal(JSON.parse(lines[0]).result, mode === 'success' ? 'issues_or_incomplete' : 'deadline');
    const counts = JSON.parse(result.stderr.trim());
    assert.deepEqual(counts, { context: 1, browser: 1 }, `${mode}: cleanup must start once`);
  }
  console.log('offline deadline lifecycle: 5 cases passed');
}
