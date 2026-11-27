'use strict';
// Synthetic PDF inspection; retain scratch and durable evidence, never copy vendor.
const fs = require('fs');
const os = require('os');
const path = require('path');
const { spawnSync } = require('child_process');
const root = fs.realpathSync(path.resolve(__dirname, '..'));
const fixture = path.join(root, 'tests', 'fixtures', 'pdf-visual-isolated.php');
const mode = process.argv[2];
if (process.argv.length !== 3 || !['--prepare-only', '--run'].includes(mode)) {
  console.error('Usage: node tests/inspect-pdf-isolated.cjs --prepare-only|--run'); process.exit(2);
}
function inside(base, child) {
  const rel = path.relative(base, child);
  return rel !== '' && rel !== '..' && !rel.startsWith('..' + path.sep) && !path.isAbsolute(rel);
}
let artifacts, work, manifest;
function save() {
  fs.writeFileSync(path.join(artifacts, 'manifest.json'), JSON.stringify(manifest, null, 2) + '\n');
}
function run(label, command, args) {
  const result = spawnSync(command, args, { cwd: work, env, timeout: 30000, maxBuffer: 30 * 1024 * 1024, windowsHide: true });
  fs.writeFileSync(path.join(artifacts, label + '.stdout'), result.stdout || Buffer.alloc(0));
  fs.writeFileSync(path.join(artifacts, label + '.stderr'), result.stderr || Buffer.alloc(0));
  manifest.stages.push({ label, command, args, cwd: work, exit: result.status, signal: result.signal, error: result.error ? String(result.error) : null });
  save();
  if (result.error || result.status !== 0) throw Error(`${label}: exit=${result.status}, ${result.error || ''}`);
  return result.stdout;
}
let env;
try {
  const temp = fs.realpathSync(os.tmpdir());
  if (temp === root || inside(root, temp)) throw Error('OS temp must be outside repository');
  let dir = root;
  for (const part of ['odd', 'scratch', 'verification-artifacts', 'pdf']) {
    dir = path.join(dir, part);
    if (!fs.existsSync(dir)) fs.mkdirSync(dir);
    if (fs.lstatSync(dir).isSymbolicLink() || !fs.statSync(dir).isDirectory() || !inside(root, fs.realpathSync(dir))) throw Error('invalid artifact directory: ' + dir);
  }
  artifacts = fs.realpathSync(fs.mkdtempSync(path.join(dir, 'run-')));
  if (!inside(fs.realpathSync(dir), artifacts)) throw Error('invalid artifact location');
  manifest = { mode, root, artifacts, status: 'initializing', stages: [], families: [], visual: 'pending' }; save();
  console.log('ARTIFACTS: ' + artifacts);
  work = fs.realpathSync(fs.mkdtempSync(path.join(temp, 'sgiel-pdf-visual-')));
  if (!inside(temp, work) || inside(root, work)) throw Error('invalid scratch location');
  manifest.cwd = work; manifest.temp = temp; manifest.status = 'running'; save();
  console.log('SCRATCH: ' + work);
  env = { PATH: process.env.PATH || '', SYSTEMROOT: process.env.SYSTEMROOT || '', WINDIR: process.env.WINDIR || '', TEMP: work, TMP: work, TMPDIR: work };
  fs.writeFileSync(path.join(work, 'cwd.marker'), work);
  const files = ['tests/fixtures/pdf-visual-isolated.php', 'vendor/autoload.php', 'services/PdfService.php', 'views/personnel/pdf_list.php', 'views/audit/pdf.php', 'views/liquidation/receipt.php', 'models/AnnualReportAI.php', 'controllers/AnnualReportController.php'];
  for (const file of files) {
    const real = fs.realpathSync(path.join(root, file));
    if (!inside(root, real) || !fs.statSync(real).isFile()) throw Error('invalid public dependency: ' + file);
  }
  manifest.dependencies = files; save();
  const preflight = '$cwd=realpath(getcwd()); if ($cwd !== realpath($argv[1]) || realpath(sys_get_temp_dir()) !== $cwd || file_get_contents("cwd.marker") !== $cwd || !extension_loaded("pdo_sqlite")) {fwrite(STDERR,"cwd/temp/SQLite mismatch\\n"); exit(1);} echo "cwd=$cwd\\n";';
  run('php-preflight', 'php', ['-r', preflight, work]);
  run('php-lint', 'php', ['-l', fixture]);
  run('php-deps', 'php', ['-r', 'require $argv[1]; if (!class_exists("Dompdf\\Dompdf") || !extension_loaded("pdo_sqlite")) exit(1);', path.join(root, 'vendor/autoload.php')]);
  process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(root, 'storage', 'playwright-browsers');
  try { const chromium = require('@playwright/test').chromium.executablePath(); manifest.chromium = { executablePath: chromium, exists: fs.existsSync(chromium) }; }
  catch (e) { manifest.chromium = { error: String(e) }; }
  try { manifest.pdfjs = require.resolve('pdfjs-dist'); } catch { manifest.pdfjs = 'not installed'; }
  manifest.visual = 'pending: no reliable PDF raster renderer verified; Chromium PDF viewer screenshot is not evidence'; save();
  // Do not accept nonzero version exits without a documented explanation.
  run('pdftotext-version', 'pdftotext', ['-v']);
  if (mode === '--run') {
    const cases = {
      personnel: ['12345678', 'Inactivos', 'Ejemplo'],
      audit: ['ActorSintetico', 'MARCADOR AUDITORIA'],
      receipt: ['2026-01-05', '25.00', 'Firma Dirección'],
      annual: ['EJERCICIO 2026', 'INICIO SINTETICO', 'FIN SINTETICO']
    };
    for (const [family, expected] of Object.entries(cases)) {
      const pdf = run(family + '-php', 'php', [fixture, family]);
      const pdfPath = path.join(artifacts, family + '.pdf'); fs.writeFileSync(pdfPath, pdf);
      if (!pdf.subarray(0, 5).equals(Buffer.from('%PDF-')) || !pdf.toString('latin1').trimEnd().endsWith('%%EOF')) throw Error(family + ': invalid PDF signature/EOF');
      const textPath = path.join(artifacts, family + '.txt');
      run(family + '-text', 'pdftotext', ['-enc', 'UTF-8', '-layout', pdfPath, textPath]);
      const text = fs.readFileSync(textPath, 'utf8');
      const pages = text.split('\f').filter(p => p.trim()).length;
      const checks = Object.fromEntries(expected.map(s => [s, text.includes(s)]));
      manifest.families.push({ family, pdf: pdfPath, text: textPath, pages, checks }); save();
      console.log(`${family}: pages=${pages} checks=${JSON.stringify(checks)} PDF=${pdfPath} TEXT=${textPath}`);
      if (!pages || Object.values(checks).includes(false)) throw Error(family + ': content check failed');
    }
  }
  manifest.status = 'passed'; save(); console.log('PASS ' + mode + '; visual PDF inspection pending');
} catch (e) {
  if (manifest && artifacts) { manifest.status = 'failed'; manifest.error = String(e); save(); }
  console.error('STOP: ' + e); process.exitCode = 1;
}
