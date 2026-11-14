<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$files = [
    'models/MedicalRecord.php',
    'models/DirectorPolicy.php',
    'controllers/MedicalController.php',
    'views/medical/index.php',
    'tests/medical-clearance-fixture.php',
    'tests/fixtures/medical-schema.sql',
    'tests/fixtures/vaccine-schema.sql',
    'database/schema.sql',
];
$bytes = 0;
foreach ($files as $f) {
    if (!is_file("$root/$f")) throw new RuntimeException("Missing: $f");
    $bytes += filesize("$root/$f");
    echo "MANIFEST $f " . filesize("$root/$f") . " bytes\n";
}

$scratchBase = sys_get_temp_dir();
$free = disk_free_space($scratchBase);
if ($free === false || $free < $bytes + 10485760) {
    throw new RuntimeException('Insufficient scratch space');
}
echo "MANIFEST total=$bytes scratch_free=$free reserve=10485760\n";

$tmp = $scratchBase . '/vacuna-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);

$server = null;
$pipes = [];
$checks = 0;
$cookies = [];
$port = 0;

function check(bool $cond, string $lbl): void {
    global $checks;
    if (!$cond) throw new RuntimeException("FAIL: $lbl");
    $checks++;
    echo "PASS $lbl\n";
}

function removeFixture(string $dir): void {
    if (!is_dir($dir)) return;
    foreach (scandir($dir) as $i) {
        if ($i !== '.' && $i !== '..') {
            is_dir("$dir/$i") ? removeFixture("$dir/$i") : @unlink("$dir/$i");
        }
    }
    @rmdir($dir);
}

function request(string $method, string $path, array|string|null $data = null, array $headers = []): array {
    global $port, $cookies;
    $ch = curl_init("http://127.0.0.1:$port$path");
    $reqHeaders = $headers;
    if ($cookies) {
        $reqHeaders[] = 'Cookie: ' . implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($cookies), $cookies));
    }
    $respHeaders = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => $reqHeaders,
        CURLOPT_HEADERFUNCTION => function ($c, $line) use (&$respHeaders): int {
            $t = trim($line);
            if ($t !== '') $respHeaders[] = $t;
            return strlen($line);
        },
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($data) ? http_build_query($data) : (string)$data);
    }
    $body = curl_exec($ch);
    if ($body === false) {
        $e = curl_error($ch);
        throw new RuntimeException("HTTP: $e");
    }
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    foreach ($respHeaders as $h) {
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m)) {
            if ($m[2] === '' || $m[2] === 'deleted') {
                unset($cookies[$m[1]]);
            } else {
                $cookies[$m[1]] = $m[2];
            }
        }
    }
    return [$status, $body, $respHeaders];
}

function loginAs(string $username): void {
    global $cookies;
    $cookies = [];
    [$status, $body] = request('GET', '/login?user=' . urlencode($username));
    if ($status !== 200 || !str_starts_with($body, 'OK ')) {
        throw new RuntimeException("Login $username failed");
    }
}

function extractCsrf(string $html): string {
    if (preg_match('/name="csrf"\s+value="([a-f0-9]+)"/i', $html, $m)) {
        return $m[1];
    }
    throw new RuntimeException('CSRF missing');
}

register_shutdown_function(function () use (&$server, $tmp) {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    removeFixture($tmp);
});

try {
    // 1. Structural schema & migration checks
    $schemaContent = file_get_contents("$root/database/schema.sql");
    check(str_contains($schemaContent, "`estado_vacunacion` enum('Aplicada','Pendiente') NOT NULL DEFAULT 'Aplicada'"), 'schema.sql declares estado_vacunacion enum');
    check(str_contains($schemaContent, "`fecha_aplicacion` date DEFAULT NULL"), 'schema.sql declares nullable fecha_aplicacion');
    check(str_contains($schemaContent, "`lote` varchar(40) DEFAULT NULL"), 'schema.sql declares lote varchar(40)');
    check(str_contains($schemaContent, "`centro_salud_efector` varchar(100) DEFAULT NULL"), 'schema.sql declares centro_salud_efector varchar(100)');
    check(str_contains($schemaContent, "CONSTRAINT `chk_vacuna_estado_fecha` CHECK"), 'schema.sql declares named chk_vacuna_estado_fecha check constraint');

    check(is_file("$root/database/migrations/015_vacuna_contract.sql"), 'migration 015 exists');
    $mig15 = file_get_contents("$root/database/migrations/015_vacuna_contract.sql");
    check(!preg_match('/^\s*DROP\s+PROCEDURE\b/mi', $mig15), 'migration 015 omits executable DROP PROCEDURE');
    check(str_contains($mig15, 'sgiel_migrate_015'), 'migration 015 declares sgiel_migrate_015');

    // Migration pre-validation guards whole logical blocks before any DDL
    check(str_contains($mig15, "COLUMN_NAME NOT IN ('id_vacuna', 'id_ficha', 'nombre_vacuna', 'dosis', 'fecha_aplicacion', 'estado_vacunacion', 'lote', 'centro_salud_efector')"), 'migration 015 rejects unexpected columns using canonical 8-column allowlist before DDL');
    check(str_contains($mig15, "v_table_type <> 'BASE TABLE'") && str_contains($mig15, "BINARY LOWER(v_table_engine) <> 'innodb'"), 'migration 015 validates BASE TABLE and InnoDB engine fail-closed');
    check(str_contains($mig15, "EXTRA LIKE '%GENERATED%'") && str_contains($mig15, "GENERATION_EXPRESSION IS NOT NULL"), 'migration 015 rejects generated columns on vacuna_infante');
    check(str_contains($mig15, "COLUMN_NAME = 'id_vacuna'") && str_contains($mig15, "COLUMN_TYPE = 'int'") && str_contains($mig15, "EXTRA LIKE '%auto_increment%'"), 'migration 015 validates id_vacuna signed int and auto_increment attribute');
    check(str_contains($mig15, "CONSTRAINT_NAME = 'PRIMARY'") && str_contains($mig15, "v_pk_col_count <> 1 OR v_pk_exact_col <> 'id_vacuna'"), 'migration 015 asserts exact single PRIMARY KEY on id_vacuna');
    check(str_contains($mig15, "CONSTRAINT_TYPE = 'UNIQUE'") && str_contains($mig15, "v_unique_constraint_count <> 1") && str_contains($mig15, "v_uk_col1 <> 'id_ficha'") && str_contains($mig15, "v_uk_col2 <> 'nombre_vacuna'") && str_contains($mig15, "v_uk_col3 <> 'dosis'"), 'migration 015 asserts exact unique ordered shape (id_ficha, nombre_vacuna, dosis) without extra components');
    check(str_contains($mig15, "FROM INFORMATION_SCHEMA.STATISTICS") && str_contains($mig15, "v_stat_subpart > 0 OR v_stat_expr > 0"), 'migration 015 validates no partial prefix lengths or functional expressions on unique key');
    check(str_contains($mig15, "v_fk_ref_schema <> v_active_db") && str_contains($mig15, "v_fk_ref_table <> 'ficha_medica'") && str_contains($mig15, "v_fk_ref_col <> 'id_ficha'"), 'migration 015 asserts exact single foreign key (id_ficha) referencing ficha_medica(id_ficha) in active database');
    check(str_contains($mig15, "BINARY v_fecha_data_type <> BINARY 'date'") && str_contains($mig15, "v_fecha_default IS NOT NULL"), 'migration 015 validates fecha_aplicacion data type and default');
    check(str_contains($mig15, "BINARY v_estado_data_type <> BINARY 'enum'") && str_contains($mig15, "v_estado_nullable <> 'NO'"), 'migration 015 validates estado_vacunacion enum type and nullability');
    check(str_contains($mig15, "BINARY v_lote_data_type <> BINARY 'varchar'") && str_contains($mig15, "v_lote_nullable <> 'YES'"), 'migration 015 validates lote data type and nullability');
    check(str_contains($mig15, "BINARY v_centro_data_type <> BINARY 'varchar'") && str_contains($mig15, "v_centro_nullable <> 'YES'"), 'migration 015 validates centro_salud_efector data type and nullability');
    check(str_contains($mig15, "v_inconsistent_rows") && str_contains($mig15, "Filas con fecha_aplicacion NULL detectadas antes de incorporar estado_vacunacion"), 'migration 015 prevalidates historical rows before DDL');
    check(str_contains($mig15, "tc.CONSTRAINT_NAME = 'chk_vacuna_estado_fecha'") && str_contains($mig15, "tc.ENFORCED = 'YES'"), 'migration 015 validates chk_vacuna_estado_fecha enforcement');

    $firstAlterPos = strpos($mig15, 'ALTER TABLE');
    $guardAllowlistPos = strpos($mig15, "COLUMN_NAME NOT IN ('id_vacuna'");
    $guardPkPos = strpos($mig15, "CONSTRAINT_NAME = 'PRIMARY'");
    $guardUkPos = strpos($mig15, "CONSTRAINT_TYPE = 'UNIQUE'");
    $guardFkPos = strpos($mig15, "v_fk_ref_table <> 'ficha_medica'");
    check($firstAlterPos !== false && $guardAllowlistPos !== false && $guardPkPos !== false && $guardUkPos !== false && $guardFkPos !== false && $guardAllowlistPos < $firstAlterPos && $guardPkPos < $firstAlterPos && $guardUkPos < $firstAlterPos && $guardFkPos < $firstAlterPos, 'migration 015 places all metadata and key guards strictly before any ALTER TABLE statement');

    // Preflight inspects all required information schema tables
    check(is_file("$root/database/preflight/vaccine_contract.sql"), 'preflight vaccine contract exists');
    $preflight = file_get_contents("$root/database/preflight/vaccine_contract.sql");
    check(str_contains($preflight, 'INFORMATION_SCHEMA.CHECK_CONSTRAINTS'), 'preflight inspects CHECK_CONSTRAINTS expressions');
    check(str_contains($preflight, 'INFORMATION_SCHEMA.KEY_COLUMN_USAGE'), 'preflight inspects KEY_COLUMN_USAGE ordered shapes');
    check(str_contains($preflight, 'INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS'), 'preflight inspects REFERENTIAL_CONSTRAINTS');
    check(str_contains($preflight, 'INFORMATION_SCHEMA.STATISTICS'), 'preflight inspects STATISTICS index shapes and expressions');
    check(str_contains($preflight, "COLUMN_NAME NOT IN ('id_vacuna'") && str_contains($preflight, "EXTRA LIKE '%GENERATED%'"), 'preflight audits unexpected and generated columns');

    // Synthetic SQL CHECK constraint enforcement in SQLite fixture
    $rawMemDb = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $rawMemDb->exec(file_get_contents("$root/tests/fixtures/vaccine-schema.sql"));
    $rawMemDb->exec('INSERT INTO vacuna_infante (id_ficha, nombre_vacuna, dosis, estado_vacunacion, fecha_aplicacion) VALUES (1, "BCG", "Única", "Aplicada", "2021-05-15")');
    check((int)$rawMemDb->query("SELECT COUNT(*) FROM vacuna_infante")->fetchColumn() === 1, 'valid row inserted in raw fixture');

    $threwRawCheck1 = false;
    try {
        $rawMemDb->exec('INSERT INTO vacuna_infante (id_ficha, nombre_vacuna, dosis, estado_vacunacion, fecha_aplicacion) VALUES (1, "Hepatitis B", "1ra", "Aplicada", NULL)');
    } catch (PDOException) {
        $threwRawCheck1 = true;
    }
    check($threwRawCheck1, 'raw SQL rejects Aplicada with NULL fecha_aplicacion via chk_vacuna_estado_fecha');
    check((int)$rawMemDb->query("SELECT COUNT(*) FROM vacuna_infante")->fetchColumn() === 1, 'rejected Aplicada NULL date leaves raw count unchanged');

    $threwRawCheck2 = false;
    try {
        $rawMemDb->exec('INSERT INTO vacuna_infante (id_ficha, nombre_vacuna, dosis, estado_vacunacion, fecha_aplicacion) VALUES (1, "Varicela", "Única", "Pendiente", "2022-01-01")');
    } catch (PDOException) {
        $threwRawCheck2 = true;
    }
    check($threwRawCheck2, 'raw SQL rejects Pendiente with non-NULL fecha_aplicacion via chk_vacuna_estado_fecha');
    check((int)$rawMemDb->query("SELECT COUNT(*) FROM vacuna_infante")->fetchColumn() === 1, 'rejected Pendiente non-NULL date leaves raw count unchanged');

    // 2. Pure Model unit tests
    require_once "$root/models/DirectorPolicy.php";
    require_once "$root/models/MedicalRecord.php";

    $memDb = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $memDb->exec(file_get_contents("$root/tests/fixtures/medical-schema.sql"));
    $memDb->exec(file_get_contents("$root/tests/fixtures/vaccine-schema.sql"));
    $memDb->exec(file_get_contents("$root/tests/fixtures/vaccine-pending-alert-schema.sql"));
    $memDb->exec('
        CREATE TABLE infante (id_infante INTEGER PRIMARY KEY AUTOINCREMENT, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento DATE);
        CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER DEFAULT 1);
        CREATE TABLE apto_fisico (id_apto INTEGER PRIMARY KEY, id_ficha INTEGER);
        CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER PRIMARY KEY, id_ficha INTEGER);

        INSERT INTO personal_voluntario VALUES (1, 1, "Directora", 1), (2, 2, "Directora", 0), (3, 3, "Auxiliar de Sala", 1);
        INSERT INTO infante VALUES (1, "1001", "Sofia", "Ramirez", "2021-05-15"), (2, "1002", "Lucas", "Benitez", NULL);
        INSERT INTO ficha_medica VALUES (1, 1), (2, 2);
    ');

    $model = new MedicalRecord($memDb);

    // Actor checks
    try {
        $model->addVaccine(1, 'BCG', 'Única', 'Aplicada', '2021-05-20', 3, 1);
        check(false, 'auxiliar actor denied');
    } catch (DomainException) {
        check(true, 'addVaccine denies non-director actor with DomainException');
    }

    try {
        $model->addVaccine(1, 'BCG', 'Única', 'Aplicada', '2021-05-20', 2, 1);
        check(false, 'inactive director actor denied');
    } catch (DomainException) {
        check(true, 'addVaccine denies inactive director actor with DomainException');
    }

    // Ficha / Infant ownership mismatch
    try {
        $model->addVaccine(1, 'BCG', 'Única', 'Aplicada', '2021-05-20', 1, 2);
        check(false, 'mismatched ficha/infante denied');
    } catch (InvalidArgumentException) {
        check(true, 'addVaccine rejects mismatch between ficha and infante');
    }

    // Infant without birthdate
    try {
        $model->addVaccine(2, 'BCG', 'Única', 'Aplicada', '2021-05-20', 1, 2);
        check(false, 'infant without birthdate denied');
    } catch (InvalidArgumentException) {
        check(true, 'addVaccine rejects infant without recorded birthdate');
    }

    // Invalid dates
    try {
        $model->addVaccine(1, 'BCG', 'Única', 'Aplicada', '2021-02-29', 1, 1);
        check(false, 'invalid leap date rejected');
    } catch (InvalidArgumentException) {
        check(true, 'addVaccine rejects invalid calendar date');
    }

    try {
        $model->addVaccine(1, 'BCG', 'Única', 'Aplicada', '2020-05-15', 1, 1); // born 2021-05-15
        check(false, 'date before birth rejected');
    } catch (InvalidArgumentException $e) {
        check(str_contains($e->getMessage(), 'nacimiento'), 'addVaccine rejects date earlier than infant birthdate');
    }

    // Applied requires real date
    try {
        $model->addVaccine(1, 'BCG', 'Única', 'Aplicada', null, 1, 1);
        check(false, 'applied without date rejected');
    } catch (InvalidArgumentException) {
        check(true, 'addVaccine rejects Aplicada without real application date');
    }

    // Pending rejects non-empty contradictory date
    try {
        $model->addVaccine(1, 'Pentavalente', '1ra Dosis', 'Pendiente', '2022-01-10', 1, 1);
        check(false, 'pending with contradictory date rejected');
    } catch (InvalidArgumentException) {
        check(true, 'addVaccine rejects Pendiente with contradictory date');
    }

    // Text & Unicode bounds
    try {
        $model->addVaccine(1, str_repeat('V', 101), '1ra', 'Aplicada', '2022-01-10', 1, 1);
        check(false, 'vaccine name > 100 rejected');
    } catch (InvalidArgumentException) {
        check(true, 'addVaccine rejects vaccine name exceeding 100 chars');
    }

    try {
        $model->addVaccine(1, 'Pentavalente', str_repeat('D', 51), 'Aplicada', '2022-01-10', 1, 1);
        check(false, 'dosis > 50 rejected');
    } catch (InvalidArgumentException) {
        check(true, 'addVaccine rejects dose exceeding 50 chars');
    }

    try {
        $model->addVaccine(1, 'Pentavalente', '1ra', 'Aplicada', '2022-01-10', 1, 1, str_repeat('L', 41));
        check(false, 'lote > 40 rejected');
    } catch (InvalidArgumentException) {
        check(true, 'addVaccine rejects lote exceeding 40 chars');
    }

    try {
        $model->addVaccine(1, 'Pentavalente', '1ra', 'Aplicada', '2022-01-10', 1, 1, 'L123', str_repeat('C', 101));
        check(false, 'centro > 100 rejected');
    } catch (InvalidArgumentException) {
        check(true, 'addVaccine rejects centro_salud exceeding 100 chars');
    }

    // Valid Pending insertion
    $idPending = $model->addVaccine(1, 'Varicela', 'Única', 'Pendiente', null, 1, 1, 'LOT-P1', 'CAPS N 23');
    check($idPending > 0, 'addVaccine persists valid Pendiente dose with NULL date');
    $rowP = $memDb->query("SELECT * FROM vacuna_infante WHERE id_vacuna = $idPending")->fetch(PDO::FETCH_ASSOC);
    check($rowP['estado_vacunacion'] === 'Pendiente' && $rowP['fecha_aplicacion'] === null, 'stored Pendiente has estado_vacunacion=Pendiente and NULL fecha_aplicacion');

    // Duplicate Pending rejected
    $countBefore = (int)$memDb->query("SELECT COUNT(*) FROM vacuna_infante")->fetchColumn();
    $auditBefore = (int)$memDb->query("SELECT COUNT(*) FROM log_auditoria")->fetchColumn();
    try {
        $model->addVaccine(1, 'Varicela', 'Única', 'Pendiente', null, 1, 1);
        check(false, 'duplicate pending rejected');
    } catch (InvalidArgumentException) {
        check(true, 'addVaccine rejects duplicate Pendiente without state or audit mutation');
    }
    check((int)$memDb->query("SELECT COUNT(*) FROM vacuna_infante")->fetchColumn() === $countBefore, 'duplicate pending leaves row count unchanged');
    check((int)$memDb->query("SELECT COUNT(*) FROM log_auditoria")->fetchColumn() === $auditBefore, 'duplicate pending leaves audit count unchanged');

    // Transition Pending -> Aplicada (same ID, one audit, privacy-safe)
    $idTransitioned = $model->addVaccine(1, 'Varicela', 'Única', 'Aplicada', '2022-06-15', 1, 1, 'LOT-APL', 'Hospital Central');
    check($idTransitioned === $idPending, 'transition Pendiente to Aplicada preserves the SAME id_vacuna');
    $rowT = $memDb->query("SELECT * FROM vacuna_infante WHERE id_vacuna = $idPending")->fetch(PDO::FETCH_ASSOC);
    check($rowT['estado_vacunacion'] === 'Aplicada' && $rowT['fecha_aplicacion'] === '2022-06-15', 'row updated to Aplicada with real date');
    $auditRow = $memDb->query("SELECT * FROM log_auditoria ORDER BY id_log DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    check($auditRow['accion'] === 'Actualizar Dosis Vacuna', 'transition creates Actualizar Dosis Vacuna audit action');
    check(!str_contains($auditRow['detalle_cambio'], 'Varicela') && !str_contains($auditRow['detalle_cambio'], 'LOT-APL'), 'audit details strictly omit sensitive clinical data');

    // Duplicate Aplicada rejected with stored date in message
    $countBefore2 = (int)$memDb->query("SELECT COUNT(*) FROM vacuna_infante")->fetchColumn();
    $auditBefore2 = (int)$memDb->query("SELECT COUNT(*) FROM log_auditoria")->fetchColumn();
    try {
        $model->addVaccine(1, 'Varicela', 'Única', 'Aplicada', '2022-07-01', 1, 1);
        check(false, 'duplicate aplicada rejected');
    } catch (InvalidArgumentException $e) {
        check(str_contains($e->getMessage(), '2022-06-15'), 'duplicate Aplicada informs stored application date');
    }
    check((int)$memDb->query("SELECT COUNT(*) FROM vacuna_infante")->fetchColumn() === $countBefore2, 'duplicate aplicada leaves rows unchanged');
    check((int)$memDb->query("SELECT COUNT(*) FROM log_auditoria")->fetchColumn() === $auditBefore2, 'duplicate aplicada leaves audit unchanged');

    // Legacy 6-argument call compatibility (fallback infant ownership via ficha)
    $model->addVaccine(1, 'Hepatitis B', '1ra Dosis', 'Aplicada', '2021-05-16', 1);
    $rowLeg = $memDb->query("SELECT * FROM vacuna_infante WHERE nombre_vacuna = 'Hepatitis B'")->fetch(PDO::FETCH_ASSOC);
    check($rowLeg && $rowLeg['estado_vacunacion'] === 'Aplicada', 'legacy 6-argument addVaccine succeeds for active Directora');

    // getFullRecord additive aliases
    $fullRec = $model->getFullRecord(1);
    $v0 = $fullRec['vacunas'][0] ?? [];
    check(isset($v0['estado_vacunacion']) && isset($v0['estado_dosis']), 'getFullRecord provides both estado_vacunacion and estado_dosis');
    check(isset($v0['centro_salud_efector']) || isset($v0['centro_salud']), 'getFullRecord provides centro_salud compatibility key');

    // 3. HTTP Server and Integration tests
    foreach (['models', 'controllers', 'views/medical', 'config', 'tests/fixtures', 'database'] as $d) {
        mkdir("$tmp/$d", 0700, true);
    }
    foreach (['models/MedicalRecord.php', 'models/DirectorPolicy.php', 'controllers/MedicalController.php', 'views/medical/index.php'] as $f) {
        copy("$root/$f", "$tmp/$f");
    }
    copy("$root/database/schema.sql", "$tmp/database/schema.sql");
    copy("$root/tests/medical-clearance-fixture.php", "$tmp/router.php");
    copy("$root/tests/fixtures/medical-schema.sql", "$tmp/tests/fixtures/medical-schema.sql");
    copy("$root/tests/fixtures/vaccine-schema.sql", "$tmp/tests/fixtures/vaccine-schema.sql");
    $bootstrap = file_get_contents("$root/config/bootstrap.php");
    file_put_contents("$tmp/config/helpers.php", "<?php\n" . substr($bootstrap, (int)strpos($bootstrap, 'function escape(')));

    $seedSql = '
        CREATE TABLE infante (id_infante INTEGER PRIMARY KEY AUTOINCREMENT, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento DATE);
        CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, grupo_sanguineo TEXT DEFAULT "O", factor_rh TEXT DEFAULT "+", peso_kg REAL DEFAULT 0, talla_cm REAL DEFAULT 0, derivacion_caps23 INTEGER DEFAULT 0, seguimiento_escuela45 TEXT, ultima_actualizacion DATE);
        CREATE TABLE apto_fisico (id_apto INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER, profesional_firmante TEXT, matricula_profesional TEXT, fecha_emision DATE, fecha_vencimiento DATE, observaciones TEXT);
        CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER PRIMARY KEY AUTOINCREMENT, id_ficha INTEGER NOT NULL, fecha_estudio DATE NOT NULL, cardiologo_firmante TEXT, matricula_profesional TEXT, resultado_diagnostico TEXT NOT NULL, indicaciones_cuidado TEXT);
        CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP);
        CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY AUTOINCREMENT, id_rol INTEGER, username TEXT, password_hash TEXT, activo INTEGER DEFAULT 1);
        CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER DEFAULT 1, nombre TEXT, apellido TEXT, dni TEXT);

        INSERT INTO usuario VALUES (1,1,"directora","h",1), (2,1,"inactiva","h",1), (3,1,"admin","h",1), (4,2,"auxiliar","h",1);
        INSERT INTO personal_voluntario VALUES (10,1,"Directora",1,"A","D","201"), (11,2,"Directora",0,"I","D","202"), (12,4,"Auxiliar de Sala",1,"B","A","203");
        INSERT INTO infante VALUES (1,"551","Mateo","González","2021-03-10"), (2,"662","Lucía","Pérez","2020-08-20");
        INSERT INTO ficha_medica (id_ficha, id_infante, grupo_sanguineo, factor_rh, peso_kg, talla_cm) VALUES (1,1,"O","+",14.5,95.0), (2,2,"A","+",15.0,98.0);
    ';

    $db = new PDO("sqlite:$tmp/fixture.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec(file_get_contents("$tmp/tests/fixtures/medical-schema.sql"));
    $db->exec(file_get_contents("$tmp/tests/fixtures/vaccine-schema.sql"));
    $db->exec($seedSql);
    $db->exec(file_get_contents("$root/tests/fixtures/vaccine-pending-alert-schema.sql"));

    $dbFail = new PDO("sqlite:$tmp/auditfail.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $dbFail->exec(file_get_contents("$tmp/tests/fixtures/medical-schema.sql"));
    $dbFail->exec(file_get_contents("$tmp/tests/fixtures/vaccine-schema.sql"));
    $dbFail->exec($seedSql);
    $dbFail->exec(file_get_contents("$root/tests/fixtures/vaccine-pending-alert-schema.sql"));
    $dbFail->exec('CREATE TRIGGER fail_audit_ins BEFORE INSERT ON log_auditoria BEGIN SELECT RAISE(FAIL, "simulated audit failure"); END;');

    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    $addr = stream_socket_get_name($socket, false);
    fclose($socket);
    $port = (int)substr(strrchr($addr, ':'), 1);

    $desc = [0 => ['pipe', 'r'], 1 => ['file', "$tmp/server.out", 'a'], 2 => ['file', "$tmp/server.err", 'a']];
    $cmd = [PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $tmp, "$tmp/router.php"];
    $server = proc_open($cmd, $desc, $pipes, $tmp);
    if (!is_resource($server)) throw new RuntimeException('Failed to start test HTTP server');
    $started = false;
    for ($i = 0; $i < 50; $i++) {
        if ($s = @fsockopen('127.0.0.1', $port, $e, $m, 0.05)) {
            fclose($s);
            $started = true;
            break;
        }
        usleep(20000);
    }
    if (!$started) throw new RuntimeException('HTTP server failed to bind');

    loginAs('directora');
    [$stView, $bodyView] = request('GET', '/infantes/medica?id=1');
    check($stView === 200, 'directora views medical section');
    check(str_contains($bodyView, 'name="component_type" value="vacuna"'), 'vaccine form rendered for Directora');
    check(!preg_match('/name="fecha_aplicacion"[^>]*value="/i', $bodyView), 'vaccine form omits default today date');
    check(!preg_match('/name="fecha_aplicacion"[^>]*required/i', $bodyView), 'vaccine form date is not required always');
    $csrf = extractCsrf($bodyView);

    // Directora POST valid Aplicada
    [$stPost1, , $hdr1] = request('POST', '/infantes/medica/componente', [
        'csrf' => $csrf,
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'Triple Viral',
        'dosis' => '1ra Dosis',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '2022-04-10',
        'lote' => 'TV-988',
        'centro_salud_efector' => 'CAPS N 23',
    ]);
    check($stPost1 === 303, 'directora POST valid Aplicada vaccine redirects 303');
    [$stCheck1, $bodyCheck1] = request('GET', '/infantes/medica?id=1');
    check(str_contains($bodyCheck1, 'Triple Viral') && str_contains($bodyCheck1, 'badge-green') && str_contains($bodyCheck1, '2022-04-10'), 'carnet digital displays Aplicada vaccine with badge-green and date');

    // Directora POST valid Pendiente
    [$stPost2] = request('POST', '/infantes/medica/componente', [
        'csrf' => $csrf,
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'Fiebre Amarilla',
        'dosis' => 'Única',
        'estado_vacunacion' => 'Pendiente',
        'fecha_aplicacion' => '',
        'lote' => '',
        'centro_salud_efector' => '',
    ]);
    check($stPost2 === 303, 'directora POST valid Pendiente vaccine redirects 303');
    [$stCheck2, $bodyCheck2] = request('GET', '/infantes/medica?id=1');
    check(str_contains($bodyCheck2, 'Fiebre Amarilla') && str_contains($bodyCheck2, 'badge-red'), 'carnet digital displays Pendiente vaccine with badge-red');

    // Directora POST transition Pendiente -> Aplicada
    [$stPost3] = request('POST', '/infantes/medica/componente', [
        'csrf' => $csrf,
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'Fiebre Amarilla',
        'dosis' => 'Única',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '2022-09-05',
        'lote' => 'FA-404',
        'centro_salud_efector' => 'Hospital Pediátrico',
    ]);
    check($stPost3 === 303, 'directora POST transition from Pendiente to Aplicada redirects 303');
    [$stCheck3, $bodyCheck3] = request('GET', '/infantes/medica?id=1');
    check(str_contains($bodyCheck3, 'Fiebre Amarilla') && str_contains($bodyCheck3, '2022-09-05'), 'carnet digital reflects transition to Aplicada with date');

    // Duplicate Aplicada rejected with 409 and stored date
    [$stDup1, $bodyDup1] = request('POST', '/infantes/medica/componente', [
        'csrf' => $csrf,
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'Triple Viral',
        'dosis' => '1ra Dosis',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '2023-01-01',
    ]);
    check($stDup1 === 409, 'POST duplicate Aplicada returns 409');
    check(str_contains($bodyDup1, '2022-04-10'), 'duplicate Aplicada 409 response includes stored application date');

    // Contradictory date on Pendiente rejected with 409
    [$stContra, $bodyContra] = request('POST', '/infantes/medica/componente', [
        'csrf' => $csrf,
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'Rotavirus',
        'dosis' => '1ra Dosis',
        'estado_vacunacion' => 'Pendiente',
        'fecha_aplicacion' => '2022-05-01',
    ]);
    check($stContra === 409, 'POST contradictory date on Pendiente returns 409');

    // Date earlier than birthdate rejected with 409
    [$stEarly, $bodyEarly] = request('POST', '/infantes/medica/componente', [
        'csrf' => $csrf,
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'BCG',
        'dosis' => 'Única',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '2020-01-01', // born 2021-03-10
    ]);
    check($stEarly === 409, 'POST date earlier than birthdate returns 409');

    // Missing date on Aplicada rejected with 409
    [$stNoDate] = request('POST', '/infantes/medica/componente', [
        'csrf' => $csrf,
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'BCG',
        'dosis' => 'Única',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '',
    ]);
    check($stNoDate === 409, 'POST missing date on Aplicada returns 409');

    // Malformed array input rejected with 400
    [$stArr] = request('POST', '/infantes/medica/componente', [
        'csrf' => $csrf,
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => ['Triple Viral'],
        'dosis' => '1ra Dosis',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '2022-04-10',
    ]);
    check($stArr === 400, 'POST malformed array parameter returns 400');

    // Unauthorized roles
    loginAs('auxiliar');
    [$stAux] = request('POST', '/infantes/medica/componente', [
        'csrf' => $csrf,
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'BCG',
        'dosis' => 'Única',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '2021-03-15',
    ]);
    check($stAux === 403, 'auxiliar POST denied with 403');

    loginAs('admin');
    [$stAdm] = request('POST', '/infantes/medica/componente', [
        'csrf' => $csrf,
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'BCG',
        'dosis' => 'Única',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '2021-03-15',
    ]);
    check($stAdm === 403, 'generic admin POST denied with 403');

    loginAs('inactiva');
    [$stInact] = request('POST', '/infantes/medica/componente', [
        'csrf' => $csrf,
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'BCG',
        'dosis' => 'Única',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '2021-03-15',
    ]);
    check($stInact === 403, 'inactive directora POST denied with 403');

    // Invalid CSRF
    loginAs('directora');
    [, $bodyDir] = request('GET', '/infantes/medica?id=1');
    $csrfDir = extractCsrf($bodyDir);

    [$stCsrf] = request('POST', '/infantes/medica/componente', [
        'csrf' => 'badcsrf',
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'BCG',
        'dosis' => 'Única',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '2021-03-15',
    ]);
    check($stCsrf === 403, 'invalid CSRF rejected with 403');

    // Forged infant ownership
    [$stForge] = request('POST', '/infantes/medica/componente', [
        'csrf' => $csrfDir,
        'id_ficha' => 1,
        'id_infante' => 2, // Ficha 1 belongs to Infant 1, not 2
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'BCG',
        'dosis' => 'Única',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '2021-03-15',
    ]);
    check($stForge === 409, 'mismatched ficha/infante POST rejected with 409');

    // Audit rollback on failure endpoint returns generic 500
    // Get fresh CSRF on auditfail endpoint
    [, $bodyFailView] = request('GET', '/auditfail/infantes/medica?id=1');
    $csrfFail = extractCsrf($bodyFailView);
    [$stFail, $bodyFail] = request('POST', '/auditfail/infantes/medica/componente', [
        'csrf' => $csrfFail,
        'id_ficha' => 1,
        'id_infante' => 1,
        'component_type' => 'vacuna',
        'nombre_vacuna' => 'Antigripal',
        'dosis' => 'Anual',
        'estado_vacunacion' => 'Aplicada',
        'fecha_aplicacion' => '2022-04-15',
    ]);
    check($stFail === 500, 'audit failure returns generic 500');
    check(!str_contains($bodyFail, 'SQLSTATE') && !str_contains($bodyFail, 'simulated audit failure'), '500 omits internal database exception disclosure');

    echo "ALL $checks CHECKS PASSED\n";
} finally {
    $db = null;
    $dbFail = null;
    $memDb = null;
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
        $server = null;
    }
    usleep(50000);
    removeFixture($tmp);
}
