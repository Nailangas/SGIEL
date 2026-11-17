<?php
declare(strict_types=1);

// Manual diagnostic only: never load bootstrap, environment files or config by default.
ini_set('display_errors', '0');
ini_set('log_errors', '0');
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "ERROR: CLI only.\n";
    exit(1);
}

$usage = "Usage: php scripts/test-mail.php --send --recipient=ADDRESS\n"
    . "Manual SMTP test only; requires enabled=true in local configuration.\n"
    . "Options: --send (explicit delivery consent), --recipient=ADDRESS, --help\n";
$args = array_slice($argv, 1);
if ($args === ['--help']) {
    echo $usage;
    exit(0);
}
$send = false;
$recipient = null;
foreach ($args as $arg) {
    if ($arg === '--send' && !$send) {
        $send = true;
    } elseif (str_starts_with($arg, '--recipient=') && $recipient === null) {
        $recipient = substr($arg, strlen('--recipient='));
    } else {
        echo $usage;
        exit(2);
    }
}
// Reject before any private file or dependency is accessed, even without --send.
if ($recipient !== null && (str_contains($recipient, "\r") || str_contains($recipient, "\n")
    || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false)) {
    echo "ERROR: Invalid recipient.\n";
    exit(2);
}
if (!$send || $recipient === null) {
    echo $usage;
    exit(2);
}

// Suppress incidental include/library output and warnings, including private paths.
$bufferLevel = ob_get_level();
ob_start(static fn(string $output): string => '');
set_error_handler(static function (): never {
    throw new RuntimeException('Mail test failed.');
});
$ok = false;
try {
    $config = require dirname(__DIR__) . '/config/mail.local.php';
    if (!is_array($config) || ($config['enabled'] ?? false) !== true) {
        throw new RuntimeException('Mail test failed.');
    }
    require dirname(__DIR__) . '/vendor/autoload.php';
    require_once dirname(__DIR__) . '/services/MailTransport.php';
    (new MailTransport($config))->send(
        $recipient,
        'SGIEL mail delivery test',
        'This is a manual SGIEL mail delivery test. No action is required.'
    );
    $ok = true;
} catch (Throwable) {
    // Never print exception messages, traces, addresses or configuration.
} finally {
    restore_error_handler();
    while (ob_get_level() > $bufferLevel) {
        ob_end_clean();
    }
}
echo $ok ? "SUCCESS: Mail test submitted.\n" : "ERROR: Mail test failed.\n";
exit($ok ? 0 : 1);
