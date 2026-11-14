# CodeGraph installed and verified for SGIEL

CodeGraph is a local navigation aid, not a test runner or proof of database compatibility.

## Verified installation

- Official package: `@colbymchenry/codegraph@1.6.2`.
- Source: https://github.com/colbymchenry/codegraph
- Reference: https://colbymchenry.github.io/codegraph/reference/cli/
- Installed globally using `npm install --global --ignore-scripts @colbymchenry/codegraph@1.6.2`; exit 0.
- CLI `codegraph --version`: `1.6.2`.
- No project dependency or agent MCP configuration was modified. The interactive `codegraph install` command was not run.

## Scope and privacy

Project exclusions are configurable in `../../codegraph.json`, including environment files, `config/local.php`, credential/key patterns, dependencies, the reserved `nul` path and `odd/candidates/`. The installed package's configuration loader returned these exclusions before indexing. No secret file was opened to verify an exclusion.

The generated `.codegraph/` directory is excluded through local `.git/info/exclude`; tracked ignore files were not changed. The external allergy review worktree was not indexed. Telemetry was disabled with `codegraph telemetry off`; the CLI confirmed buffered unsent data was deleted. The initial indexing command ran before that opt-out and printed the default anonymous-telemetry notice; do not claim telemetry was disabled from the start.

## Observed checks

| Command | Result |
| --- | --- |
| `codegraph init --yes C:/laragon/www/SGIEL` | Exit 0; 135 files, 561 nodes, 3,229 edges |
| `codegraph query --path C:/laragon/www/SGIEL --limit 3 -- addVaccine` | Exit 0; `models/MedicalRecord.php:127` |
| `codegraph status C:/laragon/www/SGIEL` | Exit 0; current index; 134 PHP files and one JavaScript file |
| `git check-ignore .codegraph/.gitignore` | Exit 0; local exclusion effective |

Subsequent query/status commands used `CODEGRAPH_NO_DOWNLOAD=1` and `CODEGRAPH_TELEMETRY=0`. Windows has the matching optional platform bundle installed, with its bundled runtime.

## Use from this session

The Gentle Shell CodeGraph tool is bound to its current workspace and does not accept another directory. This session began in `C:/laragon/www`, which is not SGIEL's Git root. Use explicit-root CLI commands for SGIEL, or the tool inside a child legitimately running at SGIEL's root. Do not initialize an index in the parent directory or edit harness code to bypass that boundary.

No new vaccine implementation, MySQL execution, clinical-data access, commit or push was performed by this setup. Installation and PHP symbol lookup succeeded; tests of medical behavior remain separate.
