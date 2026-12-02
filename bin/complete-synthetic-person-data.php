<?php
declare(strict_types=1);

if (in_array('--help', $argv, true)) {
    echo "Usage: php bin/complete-synthetic-person-data.php [--fixture PATH [--plan-details]] [--help]\nDefault: read-only aggregate plan. --plan-details is for marked SQLite fixtures only. --apply is not implemented.\n";
    exit(0);
}
if (in_array('--apply', $argv, true)) { fwrite(STDERR, "--apply not implemented\n"); exit(2); }
try {
    $details = $argc === 4 && $argv[3] === '--plan-details';
    if (($argc === 3 || $details) && $argv[1] === '--fixture') {
        $path = realpath($argv[2]);
        if ($path === false || !is_file($path)) throw new RuntimeException('Invalid fixture');
        $db = new PDO('sqlite:file:' . str_replace('\\', '/', $path) . '?mode=ro', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        if ($db->query('SELECT marker FROM synthetic_fixture_marker')->fetchColumn() !== 'SGIEL_SYNTHETIC_TEST_ONLY') throw new RuntimeException('Invalid fixture marker');
    } elseif ($argc === 1) {
        require_once __DIR__ . '/../config/database.php';
        $db = Database::getConexion();
    } else { throw new RuntimeException('Invalid arguments'); }
    require_once __DIR__ . '/../lib/Seed/SyntheticPersonCompletion.php';
    $plan = (new SyntheticPersonCompletion($db))->plan();
    $digest = hash('sha256', json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    $output = $details ? $plan : ['missing' => $plan['missing'], 'intentionally_empty' => $plan['intentionally_empty'], 'missing_medical_records' => $plan['missing_medical_records'], 'proposed_patches' => count($plan['patches']), 'digest' => $digest];
    echo json_encode($output, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
} catch (Throwable $e) { fwrite(STDERR, "Plan failed.\n"); exit(1); }
