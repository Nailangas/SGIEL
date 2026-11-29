'use strict';
const fs = require('node:fs');
const path = require('node:path');

module.exports = function browserLaunchOptions({ executable = process.env.SGIEL_BROWSER_EXECUTABLE, exists = fs.existsSync } = {}) {
  if (executable) {
    if (!exists(executable)) throw new Error(`SGIEL_BROWSER_EXECUTABLE does not exist: ${executable}; set it to an existing browser executable or unset it.`);
    return { executablePath: executable };
  }
  const cached = path.join(__dirname, '..', '..', 'storage', 'playwright-browsers', 'chromium-1254', 'chrome-win64', 'chrome.exe');
  return exists(cached) ? { executablePath: cached } : {};
};
