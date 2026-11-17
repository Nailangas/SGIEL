'use strict';

// Independent-verifier preparation only. Requiring this module performs no I/O.
const path = require('node:path');
const HELP = 'Usage: node scripts/prepare-cu53-verification.cjs (--check | --prepare) --helper ABSOLUTE_PUBLIC_HELPER --source CANONICAL_REPO_ROOT --baseline LOWERCASE_40_HEX';

function buildManifest(baseline) {
  if (typeof baseline !== 'string' || !/^[a-f0-9]{40}$/.test(baseline)) {
    throw new Error('Baseline must be 40 lowercase hexadecimal characters.');
  }
  return {
    include: ['tests/annual-report-save-draft.php', 'tests/annual-report-discard-differential.php', 'odd/tasks/annual-discard-and-alerts.md'],
    checks: [
      'php -d max_execution_time=30 tests/annual-report-save-draft.php',
      'php -d max_execution_time=30 tests/annual-report-discard-differential.php'
    ],
    baseline
  };
}

function parseArgs(argv) {
  const result = {};
  for (let i = 0; i < argv.length; i++) {
    const option = argv[i];
    if (option === '--check' || option === '--prepare') {
      if (result.mode) throw new Error('Choose exactly one mode.');
      result.mode = option;
    } else if (['--helper', '--source', '--baseline'].includes(option)) {
      const key = option.slice(2);
      if (Object.hasOwn(result, key) || !argv[i + 1] || argv[i + 1].startsWith('--')) {
        throw new Error('Missing or duplicate argument.');
      }
      result[key] = argv[++i];
    } else {
      throw new Error('Unknown argument.');
    }
  }
  if (!result.mode || !result.helper || !result.source || !result.baseline) {
    throw new Error('Mode, helper, source and baseline are required.');
  }
  buildManifest(result.baseline);
  for (const value of [result.helper, result.source]) {
    if (!path.isAbsolute(value) || /[\x00-\x1f;|&<>`$"']/.test(value)) {
      throw new Error('Paths must be absolute and contain no shell fragments.');
    }
    if (value.split(/[\\/]/).some(part => /^(?:\.env(?:\..*)?|\.ssh|\.aws|credentials?|secrets?|private|vendor)$/i.test(part))) {
      throw new Error('Paths must identify public project/provider locations.');
    }
  }
  return result;
}

function buildNativeArgv(helper, source, scratch, baseline) {
  return [helper, source, scratch, JSON.stringify(buildManifest(baseline))];
}

function run(argv, injected) {
  const options = parseArgs(argv);
  const fs = injected ? injected.fs : require('node:fs');
  try {
    if (!fs.statSync(options.helper).isFile()) throw new Error('helper');
    if (!fs.statSync(options.source).isDirectory() || fs.realpathSync(options.source) !== options.source) throw new Error('source');
    // Metadata only: never read Git config, source contents or private bootstrap.
    const marker = fs.statSync(path.join(options.source, '.git'));
    if (!marker.isDirectory() && !marker.isFile()) throw new Error('git');
  } catch {
    throw new Error('Expected an existing public helper file and canonical Git root.');
  }
  if (options.mode === '--check') return { status: 0, message: 'CU53 arguments valid; no preparation executed.' };
  const tmpdir = injected ? injected.tmpdir : require('node:os').tmpdir;
  const spawnSync = injected ? injected.spawnSync : require('node:child_process').spawnSync;
  const scratch = fs.mkdtempSync(path.join(tmpdir(), 'sgiel-v-'));
  const result = spawnSync(process.execPath, buildNativeArgv(options.helper, options.source, scratch, options.baseline), { shell: false, stdio: 'inherit' });
  const status = Number.isInteger(result.status) && result.status >= 0 ? result.status : 1;
  return { status, message: `CU53 preparation helper status: ${status}` };
}

module.exports = { buildManifest, buildNativeArgv, parseArgs, run };
if (require.main === module) {
  try {
    const result = run(process.argv.slice(2));
    console.log(result.message);
    process.exitCode = result.status;
  } catch (error) {
    // No caller paths, helper output, stack traces or environment in diagnostics.
    console.error(error instanceof Error && ['Baseline must be 40 lowercase hexadecimal characters.', 'Choose exactly one mode.', 'Missing or duplicate argument.', 'Unknown argument.', 'Mode, helper, source and baseline are required.', 'Paths must be absolute and contain no shell fragments.', 'Paths must identify public project/provider locations.', 'Expected an existing public helper file and canonical Git root.'].includes(error.message) ? error.message : 'CU53 preparation failed.');
    console.error(HELP);
    process.exitCode = 1;
  }
}
