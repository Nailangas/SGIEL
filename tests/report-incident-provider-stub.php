<?php
// Compatibility launcher for the standalone Node protocol self-test.
$process = proc_open(['node', __DIR__ . '/report-incident-provider-stub.cjs'], [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes);
if (!is_resource($process)) {
    fwrite(STDERR, "FAIL: cannot start Node self-test\n");
    exit(1);
}
exit(proc_close($process));
