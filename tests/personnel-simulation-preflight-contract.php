<?php
declare(strict_types=1);
$root = sys_get_temp_dir() . '/personnel-contract-' . bin2hex(random_bytes(8));
mkdir($root); mkdir("$root/bin"); mkdir("$root/lib"); mkdir("$root/lib/Seed"); mkdir("$root/config");
copy(__DIR__ . '/../bin/personnel-simulation-preflight.php', "$root/bin/personnel-simulation-preflight.php");
copy(__DIR__ . '/../lib/Seed/PersonnelScheduleReconciliation.php', "$root/lib/Seed/PersonnelScheduleReconciliation.php");
file_put_contents("$root/config/Database.php", <<<'PHP'
<?php
function recordCall(string $s): void { file_put_contents(getenv('FAKE_LOG'), $s . "\n", FILE_APPEND); }
class Database {
    public static function getConexion(): PDO { recordCall('connect'); return new FakePDO(); }
}
class FakePDO extends PDO {
    private bool $active = false;
    public function __construct() {}
    public function getAttribute(int $attribute): mixed { recordCall('driver'); return getenv('CASE') === 'driver' ? 'sqlite' : 'mysql'; }
    public function exec(string $statement): int|false { recordCall('exec:' . $statement); return 0; }
    public function beginTransaction(): bool { recordCall('begin'); $this->active = true; return true; }
    public function inTransaction(): bool { return $this->active; }
    public function rollBack(): bool { recordCall('rollback'); if (getenv('CASE') === 'rollback') throw new RuntimeException(); $this->active = false; return true; }
    public function prepare(string $query, array $options = []): PDOStatement|false { recordCall('prepare:' . $query); if (getenv('CASE') === 'missing-table' && str_contains($query, 'liquidacion_jornada')) throw new RuntimeException(); return new FakeStatement($query); }
}
class FakeStatement extends PDOStatement {
    private array $args = [];
    public function __construct(private string $query) {}
    public function execute(?array $params = null): bool { $this->args = $params ?? []; recordCall('execute:' . (str_contains($this->query, 'FROM usuario') ? 'account' : 'journeys')); if (getenv('CASE') === 'sql') throw new RuntimeException(); return true; }
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array {
        if (!str_contains($this->query, 'FROM usuario')) return [];
        $state = json_decode(file_get_contents(getenv('FAKE_STATE')), true, 512, JSON_THROW_ON_ERROR);
        $id = $state['records'][$this->args[0] === 'andrea.motte' ? 1 : 0];
        if (getenv('CASE') === 'missing') return [];
        if (getenv('CASE') === 'mismatch') $id = 999;
        $row = ['id_voluntario' => $id, 'fecha_ingreso' => getenv('CASE') === 'unknown' ? null : '2027-03-31'];
        return getenv('CASE') === 'duplicate' ? [$row, $row] : [$row];
    }
}
PHP);
function runCase(string $root, string $case, string $arg): array {
    $log = "$root/calls-$case";
    $state = "$root/state-$case";
    file_put_contents($state, '{"records":[1,26],"writes":0}');
    $env = array_merge(getenv(), ['CASE'=>$case, 'FAKE_LOG'=>$log, 'FAKE_STATE'=>$state]);
    $p = proc_open([PHP_BINARY, "$root/bin/personnel-simulation-preflight.php", $arg], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes, $root, $env);
    if (!is_resource($p)) throw new RuntimeException('subprocess unavailable');
    fclose($pipes[0]); $out = stream_get_contents($pipes[1]); fclose($pipes[1]); $err = stream_get_contents($pipes[2]); fclose($pipes[2]); $exit = proc_close($p);
    check(file_get_contents($state) === '{"records":[1,26],"writes":0}', "$case stored state changed");
    return [$exit, $out, $err, file_exists($log) ? file($log, FILE_IGNORE_NEW_LINES) : []];
}
function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
try {
    [$exit,$out,$err,$calls] = runCase($root, 'invalid', '--bad');
    check([$exit,$out,$err,$calls] === [2,'',"Usage: php bin/personnel-simulation-preflight.php --help|--check\n",[]], 'invalid arguments');
    $counts = '{"missing":1,"match":0,"different":0,"annulled":0,"open":0,"incomplete":0,"duplicate":0}';
    $expected = "personnel_id=26 hours=8 unknown_admission=0 future_2027_missing=1\n2027-03 $counts\npersonnel_id=1 hours=4 unknown_admission=0 future_2027_missing=1\n2027-03 $counts\ncalendar_unverified=1 ready_to_apply=0; weekdays are eligibility only, not official holidays.\n";
    foreach (['normal','unknown','missing','duplicate','mismatch','driver','sql','missing-table','rollback'] as $case) {
        [$exit,$out,$err,$calls] = runCase($root, $case, '--check');
        if ($case === 'normal') check([$exit,$out,$err] === [0,$expected,''], 'normal output');
        elseif ($case === 'unknown') check([$exit,$out,$err] === [0,"personnel_id=26 hours=8 unknown_admission=1 future_2027_missing=0\npersonnel_id=1 hours=4 unknown_admission=1 future_2027_missing=0\ncalendar_unverified=1 ready_to_apply=0; weekdays are eligibility only, not official holidays.\n",''], 'unknown output');
        else check([$exit,$out,$err] === [1,'',"Preflight unavailable; no plan produced.\n"], "$case output");
        if ($case === 'driver') { check($calls === ['connect','driver'], 'driver guard'); continue; }
        check(array_slice($calls,0,4) === ['connect','driver','exec:SET TRANSACTION READ ONLY','begin'], "$case transaction order");
        check(end($calls) === 'rollback', "$case rollback");
        $allowed = [
            'prepare:SELECT p.id_voluntario, p.fecha_ingreso FROM usuario u JOIN personal_voluntario p ON p.id_usuario = u.id_usuario WHERE u.username = ?',
            'prepare:SELECT j.id_jornada, j.fecha, j.hora_entrada, j.hora_salida, j.estado_jornada, EXISTS (SELECT 1 FROM liquidacion_jornada lj WHERE lj.id_jornada = j.id_jornada) AS liquidated FROM jornada j WHERE j.id_voluntario = ? AND j.fecha BETWEEN ? AND ? ORDER BY j.fecha, j.id_jornada',
        ];
        foreach ($calls as $call) if (str_starts_with($call,'prepare:')) check(in_array($call, $allowed, true), "$case unexpected query");
    }
    echo "OK personnel preflight contract\n";
} finally {
    foreach (array_merge(glob("$root/calls-*") ?: [], glob("$root/state-*") ?: []) as $file) unlink($file);
    unlink("$root/config/Database.php"); unlink("$root/bin/personnel-simulation-preflight.php"); unlink("$root/lib/Seed/PersonnelScheduleReconciliation.php");
    rmdir("$root/config"); rmdir("$root/bin"); rmdir("$root/lib/Seed"); rmdir("$root/lib"); rmdir($root);
}
