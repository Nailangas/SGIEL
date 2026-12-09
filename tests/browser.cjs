const path = require('node:path');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(__dirname, '..', 'storage', 'playwright-browsers');
const { chromium, expect } = require('@playwright/test');

(async () => {
  const browser = await chromium.launch();
  try {
    const page = await browser.newPage();
    const failures = [];
    page.on('pageerror', error => failures.push(error.message));
    const base = 'http://127.0.0.1/SGIEL';
    for (const route of ['/configuracion', '/auditoria', '/admin']) {
      await page.goto(base + route);
      await expect(page).toHaveURL(base + '/login?next=' + encodeURIComponent(route));
    }
    await expect(page.locator('input[name="username"]')).toBeVisible();
    await expect(page.locator('input[name="password"]')).toHaveAttribute('type', 'password');
    await expect(page.locator('input[name="csrf"]')).toHaveAttribute('value', /^[a-f0-9]+$/);
    const cookies = await page.context().cookies();
    expect(cookies.find(cookie => cookie.name === 'SGIELSESSID')).toMatchObject({ httpOnly: true, sameSite: 'Lax', path: '/SGIEL/' });
    expect(failures).toEqual([]);
    console.log('PASS: Chromium guest redirects, login controls, CSRF and scoped session cookie; no authenticated writes.');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
