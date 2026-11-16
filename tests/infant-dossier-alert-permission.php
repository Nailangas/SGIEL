<?php
declare(strict_types=1);
// Usage: php tests/infant-dossier-alert-permission.php (no options).
// Diagnostic regression coverage: no bootstrap, server, credentials or MySQL connection.
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/models/DirectorPolicy.php';
require dirname(__DIR__) . '/models/InfantMatriculation.php';
require dirname(__DIR__) . '/models/WhatsAppContact.php';
define('BASE_PATH', '');
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Only supplies a driver exception; all successful SQL is executed by native SQLite. */
final class AlertDeniedStatement extends PDOStatement
{
    public function __construct(private PDOException $failure) {}
    public function execute(?array $params = null): bool { throw $this->failure; }
}
final class AlertPermissionPDO extends PDO
{
    public ?PDOException $failure = null;
    public string $phase = 'execute';
    public int $injections = 0;
    public function __construct() { parent::__construct('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]); }
    public function getAttribute(int $attribute): mixed
    {
        return $attribute === PDO::ATTR_DRIVER_NAME ? 'mysql' : parent::getAttribute($attribute);
    }
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        // Match the actual optional alert read, not the separate full vaccine read.
        if ($this->failure !== null && str_contains($query, 'JOIN alerta_sistema a ON a.id_alerta = v.id_alerta_pendiente')) {
            ++$this->injections;
            if ($this->phase === 'prepare') throw $this->failure;
            return new AlertDeniedStatement($this->failure);
        }
        return parent::prepare($query, $options);
    }
}
function permissionFailure(string $state, int $code, string $message): PDOException
{
    $e = new PDOException('SQLSTATE[' . $state . ']: ' . $message);
    $e->errorInfo = [$state, $code, $message];
    return $e;
}
function permissionCheck(bool $ok, string $label): void
{
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    ++$GLOBALS['checks'];
    echo 'PASS ' . $label . "\n";
}
function permissionFixture(PDO $db): void
{
    // Synthetic current dossier columns, including canonical allergy aliases and alert link.
    $db->exec("CREATE TABLE personal_voluntario(id_voluntario INTEGER PRIMARY KEY,id_usuario INTEGER,funcion_operativa TEXT,activo INTEGER,nombre TEXT DEFAULT 'Personal sintético',apellido TEXT DEFAULT 'Prueba',telefono_whatsapp TEXT DEFAULT '');
    INSERT INTO personal_voluntario(id_voluntario,id_usuario,funcion_operativa,activo) VALUES(1,1,'Directora',1),(2,2,'Auxiliar de Sala',1),(3,3,'Gabinete Profesional',1);
    CREATE TABLE tutor_responsable(id_tutor INTEGER PRIMARY KEY,dni TEXT,nombre TEXT,apellido TEXT,parentesco TEXT,telefono_whatsapp TEXT,domicilio_barrio TEXT);
    INSERT INTO tutor_responsable VALUES(1,'11111111','Tutor','Sintético','Madre','','Barrio de prueba');
    CREATE TABLE infante(id_infante INTEGER PRIMARY KEY,dni TEXT,nombre TEXT,apellido TEXT,fecha_nacimiento TEXT,escuela_contra_turno TEXT,estado_expediente TEXT,id_tutor INTEGER);
    INSERT INTO infante VALUES(1,'22222222','Nina <test>','Sintética','2020-01-01','Escuela de prueba','Activo',1);
    CREATE TABLE matricula(id_matricula INTEGER PRIMARY KEY,id_infante INTEGER,id_espacio INTEGER,ciclo_lectivo INTEGER,fecha_alta TEXT,estado_matricula TEXT);
    CREATE TABLE espacio_formativo(id_espacio INTEGER PRIMARY KEY,nombre_espacio TEXT,cupo_maximo INTEGER,cupo_disponible INTEGER);
    INSERT INTO espacio_formativo VALUES(1,'Sala de prueba',20,19);
    INSERT INTO matricula VALUES(1,1,1,2026,'2026-01-01','Vigente');
    CREATE TABLE auxiliar_sala(id_auxiliar INTEGER PRIMARY KEY,id_voluntario INTEGER);
    CREATE TABLE asignacion_sala_turno(id INTEGER PRIMARY KEY,id_espacio INTEGER,id_auxiliar INTEGER,fecha_asignacion TEXT,turno TEXT,estado_cobertura TEXT);
    CREATE TABLE ficha_medica(id_ficha INTEGER PRIMARY KEY,id_infante INTEGER,grupo_sanguineo TEXT,factor_rh TEXT,peso_kg NUMERIC,talla_cm NUMERIC,derivacion_caps23 INTEGER,seguimiento_escuela45 TEXT,ultima_actualizacion TEXT);
    INSERT INTO ficha_medica VALUES(1,1,'AB','-',18,100,1,'FOLLOWUP-PRIVATE','2026-01-01');
    CREATE TABLE alergia_infante(id_alergia INTEGER PRIMARY KEY,id_ficha INTEGER,alergeno TEXT,severidad TEXT,menu_sustituto_indicado TEXT,activa INTEGER);
    INSERT INTO alergia_infante VALUES(1,1,'Maní <test>','Severa Anafilaxia','Menú <test>',1),(2,1,'INACTIVE-PRIVATE','Leve','DIET-PRIVATE',0);
    CREATE TABLE alerta_sistema(id_alerta INTEGER PRIMARY KEY,tipo_alerta TEXT,leida INTEGER,mensaje TEXT);
    INSERT INTO alerta_sistema VALUES(1,'Dosis Pendiente',0,'ALERT-TEXT-PRIVATE');
    CREATE TABLE vacuna_infante(id_vacuna INTEGER PRIMARY KEY,id_ficha INTEGER,nombre_vacuna TEXT,dosis TEXT,estado_vacunacion TEXT,fecha_aplicacion TEXT,lote TEXT,centro_salud_efector TEXT,id_alerta_pendiente INTEGER);
    INSERT INTO vacuna_infante VALUES(1,1,'VACCINE-PRIVATE','1','Pendiente',NULL,NULL,NULL,1),(2,1,'VACCINE-APPLIED','2','Aplicada','2026-01-02','LOT-PRIVATE','CAPS-PRIVATE',NULL);
    CREATE TABLE apto_fisico(id_apto INTEGER PRIMARY KEY,id_ficha INTEGER,profesional_firmante TEXT,matricula_profesional TEXT,fecha_emision TEXT,fecha_vencimiento TEXT,observaciones TEXT);
    INSERT INTO apto_fisico VALUES(1,1,'DOCTOR-PRIVATE','MP-1','2026-01-01','2026-12-31','APTO-PRIVATE');
    CREATE TABLE estudio_cardiograma(id_cardiograma INTEGER PRIMARY KEY,id_ficha INTEGER,fecha_estudio TEXT,cardiologo_firmante TEXT,matricula_profesional TEXT,resultado_diagnostico TEXT,indicaciones_cuidado TEXT);
    INSERT INTO estudio_cardiograma VALUES(1,1,'2026-01-01','CARDIO-PRIVATE','MP-2','DIAGNOSIS-PRIVATE','CARE-PRIVATE');
    CREATE TABLE log_auditoria(id INTEGER PRIMARY KEY AUTOINCREMENT,accion TEXT);
    INSERT INTO log_auditoria(accion) VALUES('Preexistente');");
}
function permissionState(PDO $db): array
{
    $state = [];
    foreach (['personal_voluntario','tutor_responsable','infante','matricula','espacio_formativo','auxiliar_sala','asignacion_sala_turno','ficha_medica','alergia_infante','alerta_sistema','vacuna_infante','apto_fisico','estudio_cardiograma','log_auditoria','sqlite_sequence'] as $table) {
        $state[$table] = $db->query('SELECT * FROM ' . $table . ' ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
    }
    return $state;
}
function permissionHtml(array $d, string $userRole): string
{
    $success = ''; $canArchive = false; $user = ['role' => $userRole];
    ob_start();
    try { require dirname(__DIR__) . '/views/infants/dossier.php'; return (string) ob_get_contents(); }
    finally { ob_end_clean(); }
}

$GLOBALS['checks'] = 0;
$exit = 0; $logPath = null; $oldLog = ini_get('error_log');
set_error_handler(static function(int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
try {
    if (count($argv) !== 1) throw new InvalidArgumentException('Usage: php tests/infant-dossier-alert-permission.php (no options).');
    $logPath = tempnam(sys_get_temp_dir(), 'sgiel-alert-permission-');
    if ($logPath === false) throw new RuntimeException('Diagnostic temp unavailable.');
    ini_set('error_log', $logPath);
    $db = new AlertPermissionPDO(); permissionFixture($db);
    $model = new InfantMatriculation($db); $before = permissionState($db);
    $active = ['alergeno_prohibido'=>'Maní <test>','nivel_gravedad'=>'Severa Anafilaxia','dieta_sustituta'=>'Menú <test>'];
    $full = [
        'nivel'=>'completo',
        'ficha'=>['id_ficha'=>1,'grupo_sanguineo'=>'AB','factor_rh'=>'-','peso_kg'=>18,'talla_cm'=>100,'derivacion_caps23'=>1,'seguimiento_escuela45'=>'FOLLOWUP-PRIVATE','ultima_actualizacion'=>'2026-01-01'],
        'alergias'=>[$active + ['activa'=>1],['alergeno_prohibido'=>'INACTIVE-PRIVATE','nivel_gravedad'=>'Leve','dieta_sustituta'=>'DIET-PRIVATE','activa'=>0]],
        'alertas'=>[['tipo_alerta'=>'Dosis Pendiente']],
        'vacunas'=>[
            ['nombre_vacuna'=>'VACCINE-PRIVATE','dosis'=>'1','estado_vacunacion'=>'Pendiente','fecha_aplicacion'=>null,'lote'=>null,'centro_salud_efector'=>null],
            ['nombre_vacuna'=>'VACCINE-APPLIED','dosis'=>'2','estado_vacunacion'=>'Aplicada','fecha_aplicacion'=>'2026-01-02','lote'=>'LOT-PRIVATE','centro_salud_efector'=>'CAPS-PRIVATE'],
        ],
        'aptos'=>[['profesional_firmante'=>'DOCTOR-PRIVATE','matricula_profesional'=>'MP-1','fecha_emision'=>'2026-01-01','fecha_vencimiento'=>'2026-12-31','observaciones'=>'APTO-PRIVATE']],
        'cardio'=>[['fecha_estudio'=>'2026-01-01','cardiologo_firmante'=>'CARDIO-PRIVATE','matricula_profesional'=>'MP-2','resultado_diagnostico'=>'DIAGNOSIS-PRIVATE','indicaciones_cuidado'=>'CARE-PRIVATE']],
    ];
    $preventive = ['nivel'=>'preventivo','alergias'=>[$active],'alertas'=>[['tipo_alerta'=>'Dosis Pendiente']]];
    $baselines = [];
    foreach ([[1,'SuperAdmin',$full],[2,'Personal Pedagogico',$preventive]] as [$actor,$role,$expected]) {
        $baselines[$actor] = $model->dossier(1, $actor, $role);
        permissionCheck($baselines[$actor]['clinica'] === $expected && permissionState($db) === $before, 'native SQLite baseline exact clinical fields and read-only actor ' . $actor);
    }
    $denial = "SELECT command denied to user 'synthetic_reader'@'fixture' for table 'alerta_sistema'";
    foreach (['prepare','execute'] as $phase) {
        $db->phase = $phase;
        foreach ([[1,'SuperAdmin'],[2,'Personal Pedagogico']] as [$actor,$role]) {
            $db->failure = permissionFailure('42000', 1142, $denial);
            $hits = $db->injections;
            $actual = $model->dossier(1, $actor, $role);
            $expected = $baselines[$actor];
            $expected['clinica']['alertas'] = [];
            $expected['clinica']['alertas_no_disponibles'] = true;
            // Array equality ignores insertion order of the new marker, but not keys or values.
            permissionCheck($actual == $expected && $db->injections === $hits + 1 && permissionState($db) === $before,
                $phase . ' exact 42000/1142 denial preserves entire dossier and role projection actor ' . $actor);
            $html = permissionHtml($actual, $role);
            permissionCheck(substr_count($html, '<p role="status">Resumen de alertas no disponible por permisos de consulta</p>') === 1
                && !str_contains($html, 'No hay alertas preventivas vinculadas pendientes.')
                && !str_contains($html, 'Resumen clínico no disponible: esquema incompleto.')
                && str_contains($html, 'Maní &lt;test&gt;') && str_contains($html, 'Menú &lt;test&gt;')
                && str_contains($html, 'Nina &lt;test&gt;') && str_contains($html, 'Sala de prueba'),
                $phase . ' real view explicit warning not false no-alerts, retained escaped data actor ' . $actor);
            $rendered = $html . json_encode($actual, JSON_THROW_ON_ERROR);
            permissionCheck(!preg_match('/SQLSTATE|1142|SELECT command denied|synthetic_reader|alerta_sistema|ALERT-TEXT-PRIVATE/', $rendered),
                $phase . ' no raw database error or alert free-text leakage actor ' . $actor);
            permissionCheck($actor === 1
                ? (str_contains($html, 'FOLLOWUP-PRIVATE') && str_contains($html, 'VACCINE-APPLIED') && str_contains($html, 'APTO-PRIVATE') && str_contains($html, 'CARE-PRIVATE') && str_contains($html, 'INACTIVE-PRIVATE'))
                : !preg_match('/PRIVATE|grupo_sanguineo|seguimiento_escuela45|resultado_diagnostico|indicaciones_cuidado/', $rendered),
                $phase . ' full history retained or preventive restricted fields absent actor ' . $actor);
        }
    }
    $safeLog = 'SGIEL: dossier alert summary unavailable (SELECT permission denied on alerta_sistema).';
    $lines = preg_split('/\r?\n/', trim((string) file_get_contents($logPath)));
    permissionCheck(count($lines) === 4 && count(array_filter($lines, static fn(string $line): bool => str_ends_with($line, $safeLog))) === 4
        && !str_contains(implode('\n', $lines), 'synthetic_reader'), 'four sanitized diagnostics only, no raw denial identity');
    $logBefore = file_get_contents($logPath);
    foreach ([
        'syntax'=>['42000',1064,'You have an error in your SQL syntax'],
        'other table'=>['42000',1142,"SELECT command denied to user 'synthetic_reader'@'fixture' for table 'vacuna_infante'"],
        'other driver code'=>['42000',1143,$denial],
        'other SQLSTATE'=>['HY000',1142,$denial],
        'other operation'=>['42000',1142,"UPDATE command denied to user 'synthetic_reader'@'fixture' for table 'alerta_sistema'"],
    ] as $label => [$state,$code,$message]) {
        foreach ([[1,'SuperAdmin'],[2,'Personal Pedagogico']] as [$actor,$role]) {
            $db->failure = permissionFailure($state, $code, $message); $hits = $db->injections; $caught = null;
            try { $model->dossier(1, $actor, $role); } catch (PDOException $e) { $caught = $e; }
            permissionCheck($caught === $db->failure && $db->injections === $hits + 1 && permissionState($db) === $before
                && file_get_contents($logPath) === $logBefore, $label . ' exception propagates unchanged without fallback or writes actor ' . $actor);
        }
    }
    $db->failure = permissionFailure('42000', 1142, $denial);
    foreach ([[0,'SuperAdmin'],[3,'SuperAdmin'],[2,'SuperAdmin'],[1,'Administrativo']] as [$actor,$role]) {
        $hits = $db->injections; $result = $model->dossier(1, $actor, $role);
        permissionCheck($result['clinica'] === ['nivel'=>'ninguno'] && $db->injections === $hits
            && permissionState($db) === $before && file_get_contents($logPath) === $logBefore,
            'existing nonclinical role rule avoids optional query actor ' . $actor . ' role ' . $role);
    }
    echo 'CHECKS ' . $GLOBALS['checks'] . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n"); $exit = 1;
} finally {
    ini_set('error_log', (string) $oldLog);
    restore_error_handler();
    if (is_string($logPath) && is_file($logPath)) {
        if (!unlink($logPath)) { fwrite(STDERR, 'FAIL diagnostic temp cleanup ' . $logPath . "\n"); $exit = 1; }
        else echo "CLEANUP diagnostic temp removed\n";
    }
}
exit($exit);
