'use strict';
// Fail closed until the owned runtime/browser lifecycle has independent isolation proof.
process.stderr.write('Demonstration browser unavailable.\n');
process.exitCode = 1;
