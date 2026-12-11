<?php
declare(strict_types=1);
// Only a copied factory can create a server, beneath this fresh system-temp root.
$root = sys_get_temp_dir() . '/garden-period-' . bin2hex(random_bytes(12));
$created = false; $error = null; $n = 0;
function checkGarden(bool $ok, string $label): void {
    global $n;
    if (!$ok) throw new RuntimeException($label);
    ++$n;
}
try {
    checkGarden($argc === 1, 'no options supported');
    $json = file_get_contents(__DIR__ . '/fixtures/garden-period-seed.json');
    checkGarden($json !== false, 'fixture readable');
    require_once __DIR__ . '/../lib/Seed/IdempotentSeeder.php';
    $manifest = SeedManifest::parse($json);
    checkGarden($manifest->data['as_of'] === '2027-03-31', 'as-of');
    foreach (['2026-09-02' => '3', '2027-03-02' => '2'] as $date => $weekday) {
        checkGarden((new DateTimeImmutable($date))->format('N') === $weekday, 'weekday');
    }
    checkGarden(mkdir($root, 0700), 'temp root'); $created = true;
    foreach (['lib/Seed', 'database', 'storage'] as $dir) checkGarden(mkdir($root . '/' . $dir, 0700, true), 'temp directory');
    foreach (['lib/Seed/NativeMysqlFactory.php', 'database/schema.sql'] as $file) {
        checkGarden(!is_link(__DIR__ . '/../' . $file) && copy(__DIR__ . '/../' . $file, $root . '/' . $file), 'public dependency');
    }
    require_once $root . '/lib/Seed/NativeMysqlFactory.php';
    NativeMysqlFactory::run(static function (NativeMysqlFactory $owner) use ($manifest): void {
        $s = IdempotentSeeder::native($owner); $before = $s->snapshot();
        checkGarden($s->apply($manifest) === 'created', 'first apply');
        $after = $s->snapshot(); $added = 0;
        foreach (SeedManifest::SHAPES as $family => $_) {
            $expected = count($manifest->data['families'][$family]);
            checkGarden(count($after[$family]) === count($before[$family]) + $expected, 'family count ' . $family);
            $added += $expected;
        }
        checkGarden($added > 0, 'created rows');
        checkGarden($after['usuario'][0] === $before['usuario'][0] && $after['personal_voluntario'][0] === $before['personal_voluntario'][0], 'unowned director preserved');
        checkGarden($s->apply($manifest) === 'skipped' && $s->snapshot() === $after, 'second apply unchanged including counters');
        $invalid = $manifest->data; $invalid['as_of'] = '2027-02-30';
        $rejected = false;
        try { $s->apply(SeedManifest::parse(json_encode($invalid, JSON_THROW_ON_ERROR))); }
        catch (InvalidArgumentException $e) { $rejected = $e->getMessage() === 'invalid_manifest'; }
        checkGarden($rejected && $s->snapshot() === $after, 'invalid manifest leaves rows and counters unchanged');
        echo "PASS garden native $added synthetic rows\n";
    });
} catch (Throwable $e) { $error = $e->getMessage(); }
finally {
    if ($created) {
        try {
            if (is_link($root) || !is_dir($root) || (glob($root . '/storage/seed-native-*') ?: [])) throw new RuntimeException('owned factory residual; temp root retained: ' . $root);
            $base = realpath($root);
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $item) {
                if ($item->isLink() || !str_starts_with((string)$item->getRealPath(), $base . DIRECTORY_SEPARATOR)) throw new RuntimeException('temp identity');
                if (!($item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname()))) throw new RuntimeException('temp cleanup');
            }
            if (!rmdir($root)) throw new RuntimeException('temp cleanup');
            echo "TEMP_CLEANUP yes\n";
        } catch (Throwable $e) { $error = ($error ?? '') . ' cleanup: ' . $e->getMessage(); }
    }
}
if ($error !== null) { fwrite(STDERR, 'FAIL ' . $error . "\n"); exit(1); }
echo "PASS $n checks; limited native seed proof, not period simulation\n";
