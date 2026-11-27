'use strict';
// One bounded diagnostic; no PDF generation, shell, installation or cleanup.
const fs = require('fs');
const os = require('os');
const path = require('path');
const { spawnSync } = require('child_process');
const root = fs.realpathSync(path.resolve(__dirname, '..'));
function inside(base, child) { const r = path.relative(base, child); return r !== '' && r !== '..' && !r.startsWith('..' + path.sep) && !path.isAbsolute(r); }
let artifacts, report;
function save() { fs.writeFileSync(path.join(artifacts, 'result.json'), JSON.stringify(report, null, 2) + '\n'); }
try {
  if (process.platform !== 'win32' || process.argv.length !== 2) throw Error('Windows only; no arguments');
  let base = root;
  for (const part of ['odd', 'scratch', 'verification-artifacts', 'poppler']) {
    base = path.join(base, part);
    if (!fs.existsSync(base)) fs.mkdirSync(base);
    if (fs.lstatSync(base).isSymbolicLink() || !fs.statSync(base).isDirectory() || !inside(root, fs.realpathSync(base))) throw Error('unsafe artifact path');
  }
  artifacts = fs.realpathSync(fs.mkdtempSync(path.join(base, 'run-')));
  if (!inside(fs.realpathSync(base), artifacts)) throw Error('unsafe artifact destination');
  report = { status: 'running', candidates: [], probes: [] }; save();
  console.log('ARTIFACTS: ' + artifacts);
  const temp = fs.realpathSync(os.tmpdir());
  if (temp === root || inside(root, temp)) throw Error('temporary directory inside repository');
  const work = fs.realpathSync(fs.mkdtempSync(path.join(temp, 'sgiel-poppler-diagnostic-')));
  report.scratch = work; save();
  // Match the executor's exact PATH construction. Empty/relative entries are ambiguous.
  const effective = { PATH: process.env.PATH || '', SYSTEMROOT: process.env.SYSTEMROOT || '', WINDIR: process.env.WINDIR || '', TEMP: work, TMP: work, TMPDIR: work };
  const pathKeys = Object.keys(process.env).filter(k => k.toUpperCase() === 'PATH');
  report.pathKeys = pathKeys;
  const parts = effective.PATH.split(path.delimiter);
  if (pathKeys.length !== 1 || parts.some(p => !p || !path.isAbsolute(p))) throw Error('ambiguous PATH keys or relative/empty PATH entry');
  const candidates = [];
  for (const dir of parts) {
    const file = path.join(dir, 'pdftotext.exe');
    try {
      const s = fs.statSync(file);
      if (s.isFile()) {
        const real = fs.realpathSync(file);
        if (!candidates.some(c => c.real.toLowerCase() === real.toLowerCase())) candidates.push({ real, bytes: s.size, modified: s.mtime.toISOString() });
      }
    } catch (e) { if (!['ENOENT', 'ENOTDIR'].includes(e.code)) throw e; }
  }
  report.candidates = candidates; save();
  if (candidates.length !== 1) throw Error('ambiguous executable candidates; no probe');
  const executable = candidates[0].real;
  // Comparison is meaningful only if the inherited environment contains a known
  // runtime/locale-related key omitted by the restricted child environment.
  const relevant = ['MSYSTEM', 'MSYSTEM_PREFIX', 'LANG', 'LC_ALL', 'LC_CTYPE', 'HOME', 'USERPROFILE', 'APPDATA', 'LOCALAPPDATA'];
  report.omittedRelevantKeys = Object.keys(process.env).filter(k => relevant.includes(k.toUpperCase()) && !Object.keys(effective).some(e => e.toUpperCase() === k.toUpperCase()));
  function probe(label, env) {
    const r = spawnSync(executable, ['-v'], { cwd: work, env, timeout: 12000, maxBuffer: 1024 * 1024, windowsHide: true });
    const out = (r.stdout || Buffer.alloc(0)).toString('utf8');
    const err = (r.stderr || Buffer.alloc(0)).toString('utf8');
    fs.writeFileSync(path.join(artifacts, label + '.stdout'), out);
    fs.writeFileSync(path.join(artifacts, label + '.stderr'), err);
    report.probes.push({ label, executable, args: ['-v'], status: r.status, signal: r.signal, error: r.error ? String(r.error) : null, stdout: out, stderr: err }); save();
    return r;
  }
  const first = probe('effective-env', effective);
  if ((first.error || first.status !== 0) && report.omittedRelevantKeys.length) probe('inherited-env', { ...process.env, TEMP: work, TMP: work, TMPDIR: work });
  report.status = 'complete'; save();
  console.log('PROBES: ' + JSON.stringify(report.probes.map(({ label, status, signal, error }) => ({ label, status, signal, error }))));
} catch (e) {
  if (report && artifacts) { report.status = 'stopped'; report.error = String(e); save(); }
  console.error('STOP: ' + e); process.exitCode = 1;
}
