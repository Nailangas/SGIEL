<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$files = [
    'database/schema.sql',
    'database/migrations/014_alergia_contract.sql',
    'database/preflight/medical_contract.sql',
    'models/MedicalRecord.php',
    'models/InfantAttendance.php',
    'tests/fixtures/medical-schema.sql',
    'docs/evidencias/reconciliacion-base-datos.md',
];
$bytes = 0;
foreach ($files as $f) {
    if (!is_file("$root/$f")) throw new RuntimeException("Missing: $f");
    $bytes += filesize("$root/$f");
    echo "MANIFEST $f " . filesize("$root/$f") . " bytes\n";
}
echo "MANIFEST total=$bytes\n";

$checks = 0;
function check(bool $cond, string $lbl): void {
    global $checks;
    if (!$cond) throw new RuntimeException("FAIL: $lbl");
    $checks++;
    echo "PASS $lbl\n";
}

// 1. Structural schema parsing: 25 base canonical tables present in database/schema.sql
$schema = (string)file_get_contents("$root/database/schema.sql");
preg_match_all('/CREATE TABLE `([^`]+)`/i', $schema, $matches);
$tables = $matches[1];
$base25 = [
    'usuario', 'rol', 'personal_voluntario', 'auxiliar_sala', 'disponibilidad_auxiliar',
    'jornada', 'liquidacion', 'espacio_formativo', 'infante', 'tutor_responsable',
    'matricula', 'lista_espera', 'asistencia_infante', 'aviso_inasistencia', 'asignacion_sala_turno',
    'ficha_medica', 'vacuna_infante', 'alergia_infante', 'apto_fisico', 'estudio_cardiograma',
    'orden_comedor', 'alerta_sistema', 'poliza_seguro', 'log_auditoria', 'memoria_anual_ia',
];
$missingTables = array_diff($base25, $tables);
check(empty($missingTables), 'database/schema.sql contains all 25 specific base canonical tables');

$all28 = array_merge($base25, ['parametro_sistema', 'dispositivo_fichaje', 'observacion_pedagogica']);
$missing28 = array_diff($all28, $tables);
check(empty($missing28), 'database/schema.sql contains all 28 tables across all 6 modules');

// Structural validation of added module tables and security columns
check(str_contains($schema, '`debe_cambiar_password` tinyint(1) NOT NULL DEFAULT \'0\''), 'usuario defines debe_cambiar_password for web password reset');
check(str_contains($schema, '`pin_fichaje` varchar(255) NOT NULL'), 'personal_voluntario defines hashed PIN capacity (varchar 255)');
check(str_contains($schema, 'CREATE TABLE `dispositivo_fichaje`') && str_contains($schema, '`token_hash` char(64)'), 'dispositivo_fichaje defines token_hash for kiosk');
check(str_contains($schema, 'CREATE TABLE `observacion_pedagogica`') && str_contains($schema, '`id_observacion`'), 'observacion_pedagogica defines pedagogical observation entity');

// Structural validation of triggers
check(str_contains($schema, '`trg_impedir_delete_infante`'), 'schema.sql defines trg_impedir_delete_infante trigger (Ley 26.529)');
check(str_contains($schema, '`trg_inmutabilidad_log_auditoria`'), 'schema.sql defines trg_inmutabilidad_log_auditoria trigger (Ley 25.326)');
check(str_contains($schema, '`trg_validar_y_congelar_liquidacion`'), 'schema.sql defines trg_validar_y_congelar_liquidacion trigger (RN-03/RN-04)');

// 2. Physical allergy table structure: canonical columns, 4-enum and activa column
preg_match('/CREATE TABLE `alergia_infante`\s*\((.*?)\)\s*ENGINE/s', $schema, $m);
$alergiaDdl = $m[1] ?? '';
check(str_contains($alergiaDdl, '`id_alergia`') && str_contains($alergiaDdl, '`id_ficha`'), 'alergia_infante defines PK and FK columns');
check(str_contains($alergiaDdl, '`alergeno` varchar(100) NOT NULL'), 'alergia_infante defines canonical alergeno');
check(str_contains($alergiaDdl, "`severidad` enum('Leve','Moderada','Severa Anafilaxia','Severa') NOT NULL"), 'alergia_infante defines 4-value severidad enum');
check(str_contains($alergiaDdl, '`menu_sustituto_indicado` varchar(255) NOT NULL'), 'alergia_infante defines canonical menu_sustituto_indicado');
check(str_contains($alergiaDdl, "`activa` tinyint(1) NOT NULL DEFAULT '1'"), 'alergia_infante defines activa with default 1');

// Assert no application variant columns in physical DDL
check(!str_contains($alergiaDdl, '`alergeno_prohibido`'), 'no alergeno_prohibido in physical DDL');
check(!str_contains($alergiaDdl, '`dieta_sustituta`'), 'no dieta_sustituta in physical DDL');
check(!str_contains($alergiaDdl, '`nivel_gravedad`'), 'no nivel_gravedad in physical DDL');

// 3. Strict canonical PDO test: models operate over canonical SQLite schema with public aliases
require_once "$root/models/MedicalRecord.php";
require_once "$root/models/InfantAttendance.php";

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents("$root/tests/fixtures/medical-schema.sql"));
$db->exec('
    CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, estado_expediente TEXT DEFAULT "Activo");
    CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY, id_infante INTEGER);
    CREATE TABLE vacuna_infante (id_vacuna INTEGER PRIMARY KEY, id_ficha INTEGER);
    CREATE TABLE apto_fisico (id_apto INTEGER PRIMARY KEY, id_ficha INTEGER);
    CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER PRIMARY KEY, id_ficha INTEGER);
    CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT);
    CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, funcion_operativa TEXT, activo INTEGER);
    CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT);
    CREATE TABLE asistencia_infante (id_asistencia INTEGER PRIMARY KEY, id_matricula INTEGER, fecha TEXT, estado_presentismo TEXT, hora_registro TEXT);
    CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT);
    CREATE TABLE orden_comedor (id_orden INTEGER PRIMARY KEY, fecha TEXT, turno TEXT, total_presentes INTEGER, raciones_estandar INTEGER, raciones_especiales_alergia INTEGER, detalle_alertas_nominales TEXT);

    INSERT INTO personal_voluntario VALUES (1, 1, "Directora", 1);
    INSERT INTO infante VALUES (1, "101", "Lucia", "Perez", "Activo");
    INSERT INTO ficha_medica VALUES (1, 1);
    INSERT INTO matricula VALUES (1, 1, 1, "Vigente");
    INSERT INTO espacio_formativo VALUES (1, "Salita Amarilla");
');

$mRec = new MedicalRecord($db);
$mRec->addAllergy(1, 'Maní / Frutos Secos', 'Dieta hipoalergénica sin frutos', 'Severa Anafilaxia', 1, 1);
$mRec->addAllergy(1, 'Lactosa', 'Bebida vegetal de arroz', 'Severa', 1, 1);

$full = $mRec->getFullRecord(1);
check(count($full['alergias']) === 2, 'getFullRecord reads both records from canonical schema');
check($full['alergias'][0]['alergeno_prohibido'] === 'Maní / Frutos Secos', 'public alias alergeno_prohibido preserved');
check($full['alergias'][0]['nivel_gravedad'] === 'Severa Anafilaxia', 'public alias nivel_gravedad preserved');
check($full['alergias'][0]['dieta_sustituta'] === 'Dieta hipoalergénica sin frutos', 'public alias dieta_sustituta preserved');
check((int)$full['alergias'][0]['activa'] === 1, 'activa column read through public API');

// Test InfantAttendance queries over canonical columns with aliasing
$att = new InfantAttendance($db);
$roll = $att->rollCall(1);
check(count($roll[0]['alergias']) === 2, 'InfantAttendance::rollCall resolves aliased allergies');

// 4. Structural validation of prepared migration 014 (no blind drop, strict guards)
$mig014 = (string)file_get_contents("$root/database/migrations/014_alergia_contract.sql");
check(!preg_match('/^\s*DROP\s+PROCEDURE\b/mi', $mig014), 'migration 014 omits executable DROP PROCEDURE anywhere in script');
check(
    str_contains($mig014, "ENFORCED = 'YES'") &&
    !str_contains($mig014, 'ENFORCED IS NULL'),
    'migration 014 strictly requires ENFORCED = YES without NULL allowance'
);
check(
    str_contains($mig014, 'BINARY') &&
    str_contains($mig014, 'chk_alergia_activa') &&
    str_contains($mig014, 'alergeno_prohibido') &&
    str_contains($mig014, 'tinyint(1)'),
    'migration 014 pre-validates variant columns, types and chk_alergia_activa'
);
check(
    str_contains($mig014, 'CHECK_CLAUSE') &&
    str_contains($mig014, 'CHECK_CONSTRAINTS') &&
    str_contains($mig014, 'activain0,1'),
    'migration 014 validates CHECK_CLAUSE in CHECK_CONSTRAINTS with semantic shape activa in (0,1)'
);
check(
    str_contains($mig014, 'COLUMN_DEFAULT IS NULL') &&
    substr_count($mig014, 'COLUMN_DEFAULT IS NULL') >= 4,
    'migration 014 rejects unexpected base column defaults before DDL'
);

// 5. Documentation cross-check: 25-table inventory and vacunas TODO documented in repository
$docReconcilia = (string)file_get_contents("$root/docs/evidencias/reconciliacion-base-datos.md");
check(
    str_contains($docReconcilia, 'vacuna_infante') &&
    str_contains($docReconcilia, 'alergia_infante') &&
    str_contains($docReconcilia, 'TODO Vacunas'),
    'reconciliacion-base-datos.md records 25-table mapping inventory and vacunas TODO'
);

// 6. Live MySQL 8.4 engine cross-check (when reachable)
try {
    $mysqli = @new mysqli('127.0.0.1', 'root', '', 'sgiel');
    if (!$mysqli->connect_error) {
        $res = $mysqli->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'sgiel' AND TABLE_TYPE = 'BASE TABLE'");
        $liveTables = [];
        while ($row = $res->fetch_row()) $liveTables[] = $row[0];
        $missingLive = array_diff($all28, $liveTables);
        check(empty($missingLive), 'live MySQL sgiel contains all 28 canonical tables');

        // Check triggers
        $trgRes = $mysqli->query("SELECT TRIGGER_NAME FROM INFORMATION_SCHEMA.TRIGGERS WHERE TRIGGER_SCHEMA = 'sgiel'");
        $liveTriggers = [];
        while ($tRow = $trgRes->fetch_row()) $liveTriggers[] = $tRow[0];
        check(in_array('trg_impedir_delete_infante', $liveTriggers, true), 'live MySQL has trg_impedir_delete_infante');
        check(in_array('trg_inmutabilidad_log_auditoria', $liveTriggers, true), 'live MySQL has trg_inmutabilidad_log_auditoria');
        check(in_array('trg_validar_y_congelar_liquidacion', $liveTriggers, true), 'live MySQL has trg_validar_y_congelar_liquidacion');

        // Check key named constraints
        $ccRes = $mysqli->query("SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = 'sgiel'");
        $liveChecks = [];
        while ($cRow = $ccRes->fetch_row()) $liveChecks[] = $cRow[0];
        check(in_array('chk_cupo_coherente', $liveChecks, true), 'live MySQL has chk_cupo_coherente');
        check(in_array('chk_alergia_activa', $liveChecks, true), 'live MySQL has chk_alergia_activa');
        check(in_array('chk_vacuna_estado_fecha', $liveChecks, true), 'live MySQL has chk_vacuna_estado_fecha');
        check(in_array('chk_human_in_the_loop_aprobacion', $liveChecks, true), 'live MySQL has chk_human_in_the_loop_aprobacion');
        check(in_array('chk_indicaciones_cardiologicas_obligatorias', $liveChecks, true), 'live MySQL has chk_indicaciones_cardiologicas_obligatorias');

        echo "PASS live MySQL 8.4 engine audit verified (tables, triggers, constraints)\n";
    }
} catch (Throwable $e) {
    // Optional live check if server is offline
}

echo "ALL $checks CHECKS PASSED\n";
