<?php
declare(strict_types=1);
/**
 * Master QA Runner for S.G.I.E.L.
 * Executes isolated test suites by level without touching production data.
 *
 * Usage:
 *   php tests/run-all.php [--level=unit|http|browser|mysql|fast|all] [--mysqld=PATH]
 */

$root = dirname(__DIR__);
$level = 'fast';
$mysqld = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqld.exe';

foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--level=')) {
        $level = strtolower(substr($arg, 8));
    } elseif (str_starts_with($arg, '--mysqld=')) {
        $mysqld = substr($arg, 9);
    } elseif ($arg === '--help' || $arg === '-h') {
        echo "Usage: php tests/run-all.php [--level=unit|http|browser|mysql|fast|all] [--mysqld=PATH]\n";
        echo "  unit    : Pure PHP / SQLite contract & domain suites\n";
        echo "  http    : Loopback HTTP / RBAC / E2E / PDF / Apache suites\n";
        echo "  browser : Playwright Chromium (.cjs) UI & accessibility suites\n";
        echo "  mysql   : Isolated disposable MySQL 8.4.3 suites\n";
        echo "  fast    : unit + http (default)\n";
        echo "  all     : unit + http + browser + mysql\n";
        exit(0);
    } else {
        fwrite(STDERR, "Unknown argument: $arg\n");
        exit(2);
    }
}

$validLevels = ['unit', 'http', 'browser', 'mysql', 'fast', 'all'];
if (!in_array($level, $validLevels, true)) {
    fwrite(STDERR, "Invalid --level=$level. Allowed: " . implode(', ', $validLevels) . "\n");
    exit(2);
}

$levelsToRun = match ($level) {
    'fast' => ['unit', 'http'],
    'all' => ['unit', 'http', 'browser', 'mysql'],
    default => [$level],
};

$suites = [
    'unit' => [
        ['label' => 'phone', 'cmd' => [PHP_BINARY, 'tests/phone.php']],
        ['label' => 'dni-contract', 'cmd' => [PHP_BINARY, 'tests/dni-contract.php']],
        ['label' => 'database-contract', 'cmd' => [PHP_BINARY, 'tests/database-contract.php']],
        ['label' => 'ghibli-manifest-contract', 'cmd' => [PHP_BINARY, 'tests/ghibli-manifest-contract.php']],
        ['label' => 'ghibli-local-import', 'cmd' => [PHP_BINARY, 'tests/ghibli-local-import.php']],
        ['label' => 'ghibli-local-preflight', 'cmd' => [PHP_BINARY, 'tests/ghibli-local-preflight.php']],
        ['label' => 'password-recovery-unit', 'cmd' => [PHP_BINARY, 'tests/password-recovery.php']],
        ['label' => 'password-minimum-contract', 'cmd' => [PHP_BINARY, 'tests/password-minimum-contract.php']],
        ['label' => 'mail-transport-contract', 'cmd' => [PHP_BINARY, 'tests/mail-transport-contract.php']],
        ['label' => 'phpmailer-integration', 'cmd' => [PHP_BINARY, 'tests/phpmailer-integration.php']],
        ['label' => 'cron-mvp-acceptance', 'cmd' => [PHP_BINARY, 'tests/cron-mvp-acceptance.php']],
        ['label' => 'kiosk-email-verification', 'cmd' => [PHP_BINARY, 'tests/kiosk-email-verification.php']],
        ['label' => 'kiosk-temporary-pin', 'cmd' => [PHP_BINARY, 'tests/kiosk-temporary-pin.php']],
        ['label' => 'ui01-markup', 'cmd' => [PHP_BINARY, 'tests/ui01-markup.php']],
        ['label' => 'ui02-markup', 'cmd' => [PHP_BINARY, 'tests/ui02-markup.php']],
        ['label' => 'frontend-buttons', 'cmd' => [PHP_BINARY, 'tests/frontend-buttons-and-hidden-features.php']],
        ['label' => 'frontend-audit-remediation', 'cmd' => [PHP_BINARY, 'tests/frontend-audit-remediation.php']],
        ['label' => 'annual-report-nivel1', 'cmd' => [PHP_BINARY, 'tests/annual-report-nivel1-contract.php']],
        ['label' => 'annual-report-save-draft', 'cmd' => [PHP_BINARY, 'tests/annual-report-save-draft.php']],
        ['label' => 'annual-report-discard-diff', 'cmd' => [PHP_BINARY, 'tests/annual-report-discard-differential.php']],
    ],
    'http' => [
        ['label' => 'e2e-autonomous-flow', 'cmd' => [PHP_BINARY, 'tests/e2e-autonomous-flow.php']],
        ['label' => 'rbac-infants-clinical-http', 'cmd' => [PHP_BINARY, 'tests/rbac-infants-clinical-http.php']],
        ['label' => 'access-module-acceptance', 'cmd' => [PHP_BINARY, 'tests/access-module-acceptance.php']],
        ['label' => 'settings-mvp-acceptance', 'cmd' => [PHP_BINARY, 'tests/settings-mvp-acceptance.php']],
        ['label' => 'priority3-integrated', 'cmd' => [PHP_BINARY, 'tests/priority3-integrated-acceptance.php']],
        ['label' => 'pdf01-receipt', 'cmd' => [PHP_BINARY, 'tests/pdf01-receipt.php']],
        ['label' => 'audit-pdf', 'cmd' => [PHP_BINARY, 'tests/audit-pdf.php']],
        ['label' => 'pdf-personnel-kitchen', 'cmd' => [PHP_BINARY, 'tests/pdf-personnel-kitchen-contract.php']],
        ['label' => 'annual-report-pdf', 'cmd' => [PHP_BINARY, 'tests/annual-report-pdf.php']],
        ['label' => 'apache-surface-security', 'cmd' => [PHP_BINARY, 'tests/apache-surface-security.php']],
    ],
    'browser' => [
        ['label' => 'browser-apache-smoke', 'cmd' => ['node', 'tests/browser.cjs']],
        ['label' => 'urgent-defense-ui', 'cmd' => ['node', 'tests/urgent-defense-ui.cjs']],
        ['label' => 'operational-overview', 'cmd' => ['node', 'tests/operational-overview.cjs']],
        ['label' => 'ui01-interaction', 'cmd' => ['node', 'tests/ui01-interaction.cjs']],
        ['label' => 'ui02-interaction', 'cmd' => ['node', 'tests/ui02-interaction.cjs']],
        ['label' => 'modal-focus-contract', 'cmd' => ['node', 'tests/modal-focus-contract.cjs']],
        ['label' => 'navigation-interaction', 'cmd' => ['node', 'tests/navigation-interaction-contract.cjs']],
        ['label' => 'personnel-browser-acceptance', 'cmd' => ['node', 'tests/personnel-browser-acceptance.cjs', '--run']],
        ['label' => 'personnel-web-ui', 'cmd' => ['node', 'tests/personnel-web-ui.cjs']],
        ['label' => 'personnel-calendar-browser', 'cmd' => ['node', 'tests/personnel-calendar-browser.cjs']],
        ['label' => 'person-selection-contract', 'cmd' => ['node', 'tests/person-selection-contract.cjs']],
        ['label' => 'infant-batch-navigation', 'cmd' => ['node', 'tests/infant-batch-navigation.cjs']],
        ['label' => 'aspirant-lookup-browser', 'cmd' => ['node', 'tests/aspirant-lookup-browser-contract.cjs']],
        ['label' => 'assignment-board-browser', 'cmd' => ['node', 'tests/assignment-board-browser-contract.cjs']],
        ['label' => 'attendance-departure-browser', 'cmd' => ['node', 'tests/attendance-departure-connected-contract.cjs']],
        ['label' => 'annual-preview-visual', 'cmd' => ['node', 'tests/annual-preview-visual-browser.cjs']],
    ],
    'mysql' => [
        ['label' => 'concurrency-cas', 'cmd' => [PHP_BINARY, 'tests/concurrency.php']],
        ['label' => 'mysql-full-chain-restore', 'cmd' => [PHP_BINARY, 'tests/mysql-full-chain-and-restore-disposable.php', '--isolated-only', '--mysqld=' . $mysqld]],
        ['label' => 'mysql-fresh-install', 'cmd' => [PHP_BINARY, 'tests/mysql-fresh-install-disposable.php', '--isolated-only', '--mysqld=' . $mysqld]],
    ],
];

$runnerTemp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sgiel-runner-' . bin2hex(random_bytes(5));
mkdir($runnerTemp, 0700, true);

$passed = 0;
$failed = 0;
$results = [];

try {
    foreach ($levelsToRun as $lvl) {
        echo "=== LEVEL: $lvl ===\n";
        foreach ($suites[$lvl] as $suite) {
            $t0 = microtime(true);
            $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $proc = proc_open($suite['cmd'], $spec, $pipes, $root);
            if (!is_resource($proc)) {
                $failed++;
                $results[] = ['level' => $lvl, 'label' => $suite['label'], 'status' => 'FAIL', 'sec' => 0.0, 'detail' => 'proc_open failed'];
                echo "FAIL [{$suite['label']}] proc_open failed\n";
                continue;
            }
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            $sec = round(microtime(true) - $t0, 2);
            if ($code === 0) {
                $passed++;
                $results[] = ['level' => $lvl, 'label' => $suite['label'], 'status' => 'PASS', 'sec' => $sec, 'detail' => ''];
                echo "PASS [{$suite['label']}] ({$sec}s)\n";
            } else {
                $failed++;
                $tail = trim($stderr !== '' ? $stderr : $stdout);
                $lines = preg_split('/\r?\n/', $tail) ?: [];
                $lastLine = (string)end($lines);
                $results[] = ['level' => $lvl, 'label' => $suite['label'], 'status' => 'FAIL', 'sec' => $sec, 'detail' => $lastLine];
                echo "FAIL [{$suite['label']}] (exit=$code, {$sec}s): $lastLine\n";
            }
        }
    }
} finally {
    $cleaned = 'no';
    if (is_dir($runnerTemp)) {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($runnerTemp, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $f) {
            $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        $cleaned = @rmdir($runnerTemp) ? 'yes' : 'no';
    }
    echo "\nSUMMARY: PASS=$passed FAIL=$failed TOTAL=" . ($passed + $failed) . " CLEANUP=$cleaned\n";
}

exit($failed > 0 ? 1 : 0);
