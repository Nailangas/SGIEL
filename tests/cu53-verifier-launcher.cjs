'use strict';
const assert = require('node:assert/strict');
const path = require('node:path');
const launcher = require('../scripts/prepare-cu53-verification.cjs');
let checks = 0;
function test(fn) { fn(); checks++; }
const source = path.resolve('canonical-repo');
const helper = path.resolve('public-provider', 'helper.cjs');
const baseline = 'a'.repeat(40);
const events = [];
const fakeFs = {
  realpathSync: value => value,
  statSync(value) {
    if (value === source || value === path.join(source, '.git')) return { isDirectory: () => true, isFile: () => false };
    if (value === helper) return { isDirectory: () => false, isFile: () => true };
    throw new Error('missing');
  },
  mkdtempSync(prefix) { events.push(['temp', prefix]); return prefix + 'fake'; }
};
const deps = {
  fs: fakeFs, tmpdir: () => path.resolve('fake-os-temp'),
  spawnSync(executable, args, options) { events.push(['spawn', executable, args, options]); return { status: 0 }; }
};
const args = mode => [mode, '--helper', helper, '--source', source, '--baseline', baseline];
test(() => assert.deepEqual(launcher.buildManifest(baseline), {
  include: ['tests/annual-report-save-draft.php', 'tests/annual-report-discard-differential.php', 'odd/tasks/annual-discard-and-alerts.md'],
  checks: ['php -d max_execution_time=30 tests/annual-report-save-draft.php', 'php -d max_execution_time=30 tests/annual-report-discard-differential.php'], baseline
}));
test(() => {
  assert.deepEqual(launcher.run(args('--check'), deps), { status: 0, message: 'CU53 arguments valid; no preparation executed.' });
  assert.deepEqual(events, []);
});
test(() => {
  const quotedSource = path.resolve('canonical repo with spaces');
  const argv = launcher.buildNativeArgv(helper, quotedSource, path.resolve('temp with spaces'), baseline);
  assert.equal(argv[1], quotedSource);
  assert.deepEqual(JSON.parse(argv[3]), launcher.buildManifest(baseline));
  assert.equal(argv.length, 4);
});
for (const invalid of [[], args('--check').concat('--prepare'), args('--check').concat('--unknown'), args('--check').concat('--helper', helper), ['--check', '--helper', 'relative.cjs', '--source', source, '--baseline', baseline], args('--check').map(v => v === baseline ? 'A'.repeat(40) : v), args('--check').map(v => v === baseline ? 'a'.repeat(64) : v), args('--check').map(v => v === helper ? helper + ';echo bad' : v), args('--check').map(v => v === source ? path.resolve('missing') : v), args('--check').map(v => v === helper ? source : v)]) {
  test(() => { assert.throws(() => launcher.run(invalid, deps)); assert.deepEqual(events, []); });
}
test(() => {
  const aliased = { ...deps, fs: { ...fakeFs, realpathSync: v => v === source ? path.resolve('other') : v } };
  assert.throws(() => launcher.run(args('--check'), aliased)); assert.deepEqual(events, []);
});
test(() => {
  const missingGit = { ...deps, fs: { ...fakeFs, statSync: v => {
    if (v === path.join(source, '.git')) throw new Error('missing');
    return fakeFs.statSync(v);
  } } };
  assert.throws(() => launcher.run(args('--check'), missingGit)); assert.deepEqual(events, []);
});
test(() => {
  assert.equal(launcher.run(args('--prepare'), deps).status, 0);
  assert.deepEqual(events[0], ['temp', path.join(deps.tmpdir(), 'sgiel-v-')]);
  const [, executable, argv, options] = events[1];
  assert.equal(executable, process.execPath);
  assert.deepEqual(argv, [helper, source, events[0][1] + 'fake', JSON.stringify(launcher.buildManifest(baseline))]);
  assert.equal(argv.length, 4); assert.deepEqual(options, { shell: false, stdio: 'inherit' });
  assert.equal(events.length, 2);
});
test(() => {
  const result = launcher.run(args('--prepare'), { ...deps, spawnSync: () => ({ status: 7 }) });
  assert.equal(result.status, 7);
});
test(() => {
  const result = launcher.run(args('--prepare'), { ...deps, spawnSync: () => ({ status: null, error: new Error('not logged') }) });
  assert.equal(result.status, 1);
});
console.log(`OK ${checks} checks; offline CU53 launcher; no real scratch/helper/runtime.`);
