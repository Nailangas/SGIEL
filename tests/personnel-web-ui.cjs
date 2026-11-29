const { chromium } = require('@playwright/test');
const path = require('node:path');
const assert = require('node:assert/strict');
(async () => {
  const browser = await chromium.launch({ executablePath: process.env.SGIEL_BROWSER_EXECUTABLE || 'C:/laragon/www/SGIEL/storage/playwright-browsers/chromium-1254/chrome-win64/chrome.exe' });
  try {
    const page = await browser.newPage();
    await page.setContent(`<select id="alta_funcion_operativa"><option>Directora</option><option>Auxiliar de Sala</option><option>Cocina y Comedor</option><option>Mantenimiento y Limpieza</option><option>Gabinete Profesional</option></select><input id="alta_nombre"><input id="alta_apellido"><fieldset id="web-credentials"><input id="web_username"><input name="email"><input name="password"><button type="button" id="generate-web-password">Generar clave segura</button></fieldset>`);
    await page.addScriptTag({path:path.join(__dirname,'../public/assets/js/personnel-web-credentials.js')});
    await page.fill('#alta_nombre','Ándrea'); await page.fill('#alta_apellido','Móttá');
    assert.equal(await page.inputValue('#web_username'),'andrea.motta');
    await page.fill('#web_username','manual'); await page.fill('#alta_nombre','Otra');
    assert.equal(await page.inputValue('#web_username'),'manual');
    for (const role of ['Cocina y Comedor','Mantenimiento y Limpieza','Gabinete Profesional']) { await page.selectOption('#alta_funcion_operativa',{label:role}); assert.equal(await page.locator('#web-credentials').isHidden(),true,role); }
    for (const role of ['Directora','Auxiliar de Sala']) { await page.selectOption('#alta_funcion_operativa',{label:role}); assert.equal(await page.locator('#web-credentials').isVisible(),true,role); }
    await page.click('#generate-web-password'); assert.ok((await page.inputValue('[name=password]')).length >= 8);
    console.log('PASS browser credential behavior');
  } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exitCode=1; });
