'use strict';
// Only the synthetic contract and its directly required public PHP files are copied.
const fs = require('fs');
const os = require('os');
const path = require('path');
const { spawnSync } = require('child_process');
const crypto = require('crypto');

const mode = process.argv[2];
if (![3, 5].includes(process.argv.length) || !['--prepare-only', '--run'].includes(mode) || (process.argv.length === 5 && process.argv[3] !== '--artifact-root')) {
  console.log('Usage: node tests/run-alert-filters-isolated.cjs --prepare-only | --run [--artifact-root PATH]\nArtifact root defaults to odd/scratch/verification-artifacts/alert-filters and must remain within it. Each invocation retains fresh scratch and durable logs; --run starts the contract once.');
  process.exit(process.argv.length === 2 ? 0 : 2);
}
const files = [
  'tests/alert-filters-isolated-contract.php', 'models/SystemAlert.php',
  'controllers/AlertController.php', 'views/alerts/index.php',
  'views/layout/header.php', 'views/layout/nav.php', 'views/layout/footer.php',
  'views/layout/particles.php', 'views/layout/modal.php'
];
const repo = fs.realpathSync(path.resolve(__dirname, '..'));
let scratch;
function inside(root, candidate) {
  const rel = path.relative(root, candidate);
  return rel !== '' && !rel.startsWith('..' + path.sep) && rel !== '..' && !path.isAbsolute(rel);
}
try {
  const temp = fs.realpathSync(os.tmpdir());
  if (inside(repo, temp) || temp === repo) throw new Error('OS temp is inside repository');
  // Validate each source before creating scratch; never follow links outside the repository.
  for (const file of files) {
    const source = fs.realpathSync(path.join(repo, file));
    if (!inside(repo, source) || !fs.statSync(source).isFile()) throw new Error('invalid public source: ' + file);
  }
  // Create only directories below the project-owned artifact root, rejecting symlinks.
  const base = path.join(repo, 'odd', 'scratch', 'verification-artifacts', 'alert-filters');
  const requested = path.resolve(repo, process.argv[4] || base);
  if (requested !== base && !inside(base, requested)) throw new Error('artifact root outside allowed directory');
  let current = repo;
  for (const part of path.relative(repo, requested).split(path.sep)) {
    current = path.join(current, part);
    if (!fs.existsSync(current)) fs.mkdirSync(current);
    if (fs.lstatSync(current).isSymbolicLink() || !fs.statSync(current).isDirectory() || !inside(repo, fs.realpathSync(current))) throw new Error('invalid artifact directory: ' + current);
  }
  const artifacts = fs.mkdtempSync(path.join(requested, 'run-'));
  console.log('ARTIFACTS ' + artifacts);
  scratch = fs.realpathSync(fs.mkdtempSync(path.join(temp, 'sgiel-alert-run-')));
  if (!inside(temp, scratch) || inside(repo, scratch)) throw new Error('scratch outside OS temp');
  const tempChild = path.join(scratch, 'tmp');
  fs.mkdirSync(tempChild);
  const env = { ...process.env, TMP: tempChild, TEMP: tempChild, TMPDIR: tempChild };
  const manifest = { mode, scratch, artifacts, files: [], stages: [] };
  const save = () => {
    const text = JSON.stringify(manifest, null, 2) + '\n';
    fs.writeFileSync(path.join(scratch, 'manifest.json'), text);
    fs.writeFileSync(path.join(artifacts, 'manifest.json'), text);
  };
  function run(stage, args) {
    const result = spawnSync('php', args, { cwd: scratch, env, encoding: 'utf8', windowsHide: true });
    const stdout = result.stdout || '';
    const stderr = result.stderr || (result.error ? String(result.error) : '');
    for (const dir of [scratch, artifacts]) {
      fs.writeFileSync(path.join(dir, stage + '.stdout.log'), stdout);
      fs.writeFileSync(path.join(dir, stage + '.stderr.log'), stderr);
    }
    manifest.stages.push({ stage, argv: ['php', ...args], exit: result.status, signal: result.signal, error: result.error ? String(result.error) : null });
    save();
    if (stage === 'functional') {
      const match = /^FIXTURE (.+)$/m.exec(stderr);
      if (match) {
        const fixtureDir = fs.realpathSync(match[1].trim());
        const fixture = fs.realpathSync(path.join(fixtureDir, 'fixture.sqlite'));
        if (!inside(fs.realpathSync(tempChild), fixtureDir) || !inside(fixtureDir, fixture) || !fs.statSync(fixture).isFile()) throw new Error('fixture outside scratch');
        fs.copyFileSync(fixture, path.join(artifacts, 'fixture.sqlite'), fs.constants.COPYFILE_EXCL);
      }
    }
    console.log(stage + ': exit ' + result.status);
    if (result.error || result.status !== 0) throw new Error(stage + ' failed');
  }
  fs.writeFileSync(path.join(scratch, 'cwd.marker'), scratch + '\n');
  for (const file of files) {
    const bytes = fs.readFileSync(path.join(repo, file));
    const target = path.join(scratch, file);
    fs.mkdirSync(path.dirname(target), { recursive: true });
    fs.writeFileSync(target, bytes);
    manifest.files.push({ path: file, sha256: crypto.createHash('sha256').update(bytes).digest('hex') });
  }
  save();
  console.log('SCRATCH ' + scratch);
  // Check the selected PATH PHP and SQLite, plus its actual canonical cwd/temp.
  const preflight = '$cwd=realpath(getcwd()); $tmp=realpath(sys_get_temp_dir()); if ($cwd !== realpath($argv[1]) || $tmp !== realpath($argv[2]) || trim(file_get_contents("cwd.marker")) !== $cwd || !extension_loaded("pdo_sqlite") || !extension_loaded("sqlite3")) {fwrite(STDERR,"preflight failed\\n"); exit(1);} echo "cwd=$cwd\\ntmp=$tmp\\npdo_sqlite=1 sqlite3=1\\n";';
  run('preflight', ['-r', preflight, scratch, tempChild]);
  run('lint', ['-l', 'tests/alert-filters-isolated-contract.php']);
  if (mode === '--run') run('functional', ['tests/alert-filters-isolated-contract.php']);
} catch (error) {
  console.error('STOP: ' + error.message);
  if (scratch) console.error('RETAINED ' + scratch);
  // A PHP nonzero code is retained in the manifest; signal/spawn errors are exit 1.
  if (scratch) {
    try {
      const m = JSON.parse(fs.readFileSync(path.join(scratch, 'manifest.json'), 'utf8'));
      const last = m.stages[m.stages.length - 1];
      process.exitCode = last && Number.isInteger(last.exit) && last.exit !== 0 ? last.exit : 1;
    } catch { process.exitCode = 1; }
  } else process.exitCode = 1;
}
