<?php
declare(strict_types=1);

// This CLI deliberately loads no application bootstrap or database configuration for help/errors.
if (PHP_SAPI !== 'cli') {
    exit(2);
}
$usage = "Usage: php bin/garden-simulation-inventory.php --read-only\n"
    . "       php bin/garden-simulation-inventory.php --help\n"
    . "Run --read-only only under an external 30-second process timeout.\n";
if ($argc === 2 && $argv[1] === '--help') {
    fwrite(STDOUT, $usage);
    exit(0);
}
if ($argc !== 2 || $argv[1] !== '--read-only') {
    fwrite(STDERR, $usage);
    exit(2);
}

ini_set('display_errors', '0');
ini_set('log_errors', '0');

// Fixed identifiers from database/schema.sql and migrations 037 and 047.
// Categories describe the inventory only; they do not authorize or recommend seeding.
$tables = [
    'domain' => [
        'alergia_infante', 'alerta_sistema', 'apto_fisico', 'asignacion_sala_turno',
        'asistencia_infante', 'auxiliar_sala', 'aviso_inasistencia', 'disponibilidad_auxiliar',
        'espacio_formativo', 'estudio_cardiograma', 'ficha_medica', 'infante', 'jornada',
        'liquidacion', 'lista_espera', 'matricula', 'memoria_anual_ia', 'observacion_pedagogica',
        'orden_comedor', 'personal_voluntario', 'poliza_seguro', 'tutor_responsable',
        'vacuna_infante', 'asistencia_evento', 'insurance_policy_attachment',
        'poliza_seguro_version', 'asignacion_custodia_version', 'retiro_infante', 'retiro_evento',
        'annual_report_reopenings', 'report_attachment', 'insurance_incident',
        'report_incident_selection', 'report_attachment_selection', 'report_evidence',
        'liquidacion_jornada', 'asignacion_habitual_sala',
    ],
    'identity_access' => ['usuario', 'rol'],
    'technical' => [
        'parametro_sistema', 'dispositivo_fichaje', 'log_auditoria', 'password_recovery_quota',
        'password_recovery_state', 'password_recovery_request', 'fichaje_verificacion_token',
        'parametro_operativo_extra', 'schema_migrations',
    ],
];

// Only a five-character alphanumeric SQLSTATE may leave the process.
function inventorySqlState(Throwable $error): ?string
{
    if (!$error instanceof PDOException) {
        return null;
    }
    $state = $error->errorInfo[0] ?? $error->getCode();
    return is_string($state) && preg_match('/\A[A-Za-z0-9]{5}\z/D', $state) ? $state : null;
}

$inventory = [];
foreach ($tables as $category => $names) {
    foreach ($names as $name) {
        $inventory[$name] = ['table' => $name, 'category' => $category, 'state' => 'unknown', 'count' => null];
    }
}
$types = [
    'Salita Maternal' => null,
    'Taller Apoyo Escolar' => null,
    'Taller Comunitario' => null,
];
$complete = true;
$failure = null;
$db = null;
$started = false;
$context = 'bootstrap';
try {
    require_once __DIR__ . '/../config/Database.php';
    $db = Database::getConexion();
    if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
        throw new RuntimeException('Unsupported driver');
    }
    $context = 'transaction';
    $db->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
    $started = true;
    $abort = false;
    foreach ($tables as $names) {
        foreach ($names as $name) {
            $context = $name;
            try {
                // $name is exclusively from the fixed list above, never input or database content.
                $count = $db->query('SELECT COUNT(*) FROM `' . $name . '`')->fetchColumn();
                $inventory[$name]['state'] = 'ok';
                $inventory[$name]['count'] = (int) $count;
            } catch (PDOException $error) {
                $state = inventorySqlState($error);
                $inventory[$name]['state'] = $state === '42S02' ? 'missing' : 'error';
                $inventory[$name]['sqlstate'] = $state;
                $complete = false;
                if ($state !== '42S02') {
                    $failure = ['context' => $name, 'sqlstate' => $state];
                    $abort = true;
                    break 2;
                }
            }
        }
    }
    if (!$abort && $inventory['espacio_formativo']['state'] === 'ok') {
        $context = 'espacio_formativo_types';
        foreach (array_keys($types) as $type) {
            $statement = $db->prepare('SELECT COUNT(*) FROM `espacio_formativo` WHERE `tipo_espacio` = ?');
            $statement->execute([$type]);
            $types[$type] = (int) $statement->fetchColumn();
        }
    }
} catch (Throwable $error) {
    $complete = false;
    $failure = ['context' => $context, 'sqlstate' => inventorySqlState($error)];
    if (isset($inventory[$context])) {
        $inventory[$context]['state'] = 'error';
        $inventory[$context]['sqlstate'] = inventorySqlState($error);
    }
}
if ($started) {
    try {
        $db->exec('ROLLBACK');
    } catch (Throwable $error) {
        $complete = false;
        // Preserve the first failure, if any, without exposing driver details.
        if ($failure === null) {
            $failure = ['context' => 'rollback', 'sqlstate' => inventorySqlState($error)];
        }
    }
}
$report = [
    'inventory_complete' => $complete,
    'tables' => array_values($inventory),
    'space_types' => $types,
    'failure' => $failure,
];
fwrite(STDOUT, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n");
exit($complete ? 0 : 1);
