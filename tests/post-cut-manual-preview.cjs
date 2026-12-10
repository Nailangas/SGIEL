'use strict';
// Loopback-only synthetic preview; no application bootstrap or database.
const http = require('node:http');
const fs = require('node:fs');
const path = require('node:path');
const {spawnSync} = require('node:child_process');
const root = path.resolve(__dirname, '..');
const assets = new Map(['style.css','theme.js','sgiel-ui.js','operational-overview.css','attendance-ui.css'].map(name => ['/sgiel/public/'+name, path.join(root,'public',name)]));
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aN0AAAAASUVORK5CYII=','base64');
const routes = new Map([['/sgiel/memoria-anual','annual'],['/sgiel/memoria-anual/evidencias','gallery'],['/sgiel/asistencia','attendance']]);
const server = http.createServer((req,res) => {
  if (req.method !== 'GET' && req.method !== 'HEAD') { res.writeHead(405, {'Allow':'GET, HEAD'}); return res.end('Read only'); }
  const url = new URL(req.url, 'http://127.0.0.1');
  if (url.pathname === '/sgiel/memoria-anual/evidencias/descargar' && url.searchParams.get('id') === '1' && ['1','2'].includes(url.searchParams.get('adjunto'))) { res.writeHead(200,{'Content-Type':'image/png','Cache-Control':'no-store'}); return res.end(png); }
  const view = routes.get(url.pathname);
  if (view) {
    const room = url.searchParams.get('id_espacio') === '1' ? '1' : '2';
    const rendered = spawnSync('php', ['tests/fixtures/post-cut-manual-preview.php', view, room], {cwd:root,encoding:'utf8',timeout:5000});
    if (rendered.status !== 0 || rendered.stderr) { res.writeHead(500); return res.end('Fixture render failed'); }
    res.writeHead(200, {'Content-Type':'text/html; charset=utf-8','Cache-Control':'no-store'}); return res.end(rendered.stdout);
  }
  const file = assets.get(url.pathname);
  if (!file || !fs.existsSync(file)) { res.writeHead(404); return res.end('Not available in synthetic preview'); }
  res.writeHead(200, {'Content-Type':file.endsWith('.css')?'text/css; charset=utf-8':'text/javascript; charset=utf-8'});
  fs.createReadStream(file).pipe(res);
});
server.listen(0, '127.0.0.1', () => console.log(`Synthetic preview: http://127.0.0.1:${server.address().port}/sgiel/memoria-anual`));
