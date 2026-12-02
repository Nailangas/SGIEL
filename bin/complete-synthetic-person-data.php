<?php
declare(strict_types=1);

if (in_array('--help', $argv, true)) {
    echo "Usage: php bin/complete-synthetic-person-data.php [--fixture PATH [--plan-details | --apply --expected-digest SHA256 --synthetic-confirmation DEMO]] [--help]\nDefault: read-only aggregate plan. Apply is restricted to marked synthetic SQLite fixtures; real apply is blocked pending validated private recovery.\n";
    exit(0);
}
try {
    $fixture=($argc>=3 && $argv[1]==='--fixture');
    $details=$fixture && $argc===4 && $argv[3]==='--plan-details';
    $apply=$fixture && $argc===8 && $argv[3]==='--apply' && $argv[4]==='--expected-digest' && $argv[6]==='--synthetic-confirmation' && $argv[7]==='DEMO' && preg_match('/\A[0-9a-f]{64}\z/', $argv[5]);
    if ($fixture && ($argc===3 || $details || $apply)) {
        $path = realpath($argv[2]);
        if ($path === false || !is_file($path)) throw new RuntimeException('Invalid fixture');
        $db = new PDO('sqlite:file:' . str_replace('\\', '/', $path) . ($apply ? '?mode=rw' : '?mode=ro'), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        if ($db->query('SELECT marker FROM synthetic_fixture_marker')->fetchColumn() !== 'SGIEL_SYNTHETIC_TEST_ONLY') throw new RuntimeException('Invalid fixture marker');
    } elseif ($argc === 1) {
        require_once __DIR__ . '/../config/database.php';
        $db = Database::getConexion();
    } else { throw new RuntimeException('Invalid arguments or recovery gate unavailable'); }
    require_once __DIR__ . '/../lib/Seed/SyntheticPersonCompletion.php';
    $operator = new SyntheticPersonCompletion($db);
    if ($apply) $output=$operator->applyFixture($argv[5]);
    else {
        $plan=$operator->plan();
        $output = $details ? $plan : ['missing' => $plan['missing'], 'intentionally_empty' => $plan['intentionally_empty'], 'missing_medical_records' => $plan['missing_medical_records'], 'proposed_patches' => count($plan['patches']), 'digest' => SyntheticPersonCompletion::digest($plan)];
    }
    echo json_encode($output, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
} catch (Throwable $e) { fwrite(STDERR, "Operation failed.\n"); exit(1); }
