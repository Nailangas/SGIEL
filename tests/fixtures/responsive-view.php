<?php
declare(strict_types=1);
// Synthetic render only: no bootstrap, configuration, controller or database.
require_once dirname(__DIR__, 2) . '/models/ParametroSistema.php';
require_once dirname(__DIR__, 2) . '/models/SpaceRegistry.php';
const BASE_PATH = '';
function escape($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-csrf'; }
$ollamaStatus = [
    'online' => false,
    'installed' => [],
    'models' => array_map(static fn(string $label): array => ['label' => $label, 'installed' => false, 'parameter_size' => '', 'size_gb' => null], ParametroSistema::BASE_OLLAMA_MODELS),
    'error' => '',
];
$view = $argv[1] ?? '';
$state = $argv[2] ?? '';
if (!in_array($view, ['settings', 'spaces', 'absences'], true) || !in_array($state, ['filled', 'empty'], true)) {
    fwrite(STDERR, "Invalid synthetic fixture arguments\n");
    exit(2);
}
$user = ['role' => $view === 'absences' ? 'Auxiliar de Sala' : 'SuperAdmin', 'username' => 'Usuario Sintético con Nombre Institucional Muy Extenso'];
$settings = ['version' => 1, 'disponibilidad_horas_time' => '12:00', 'ia_modelo' => 'modelo-sintetico-con-nombre-muy-largo'];
$spaces = $state === 'empty' ? [] : [[
    'id_espacio' => 1, 'nombre_espacio' => 'Sala Sintética de Aprendizaje y Acompañamiento Institucional de Nombre Extenso',
    'tipo_espacio' => 'Salita Maternal', 'turno' => 'Manana', 'cupo_maximo' => 20,
    'ratio_recomendado_auxiliar' => 10, 'activo' => 1, 'cupo_disponible' => 15,
    'ocupados' => 5, 'personas_recomendadas' => 1,
]];
$aux = ['apellido' => 'Apellido Sintético Extraordinariamente Extenso', 'nombre' => 'Nombre de Prueba Institucional'];
$error = $state === 'filled' ? 'Aviso sintético de prueba con una descripción institucional suficientemente extensa para observar el ajuste de texto.' : '';
$success = '';
$old = $state === 'filled' ? ['observacion' => 'Observación sintética extensa de prueba sin información personal.'] : [];
$notices = $state === 'empty' ? [] : [[
    'fecha_ausencia' => '2026-01-01', 'turno' => 'Mañana', 'tipo_novedad' => 'Inasistencia Total',
    'motivo' => 'Motivo sintético institucional de longitud extendida', 'estado' => 'Vigente',
    'estado_cobertura' => 'Sin asignación', 'alerta_prioridad' => 'Sin alerta', 'id_aviso' => 1,
]];
require dirname(__DIR__, 2) . '/views/' . ['settings' => 'settings/index.php', 'spaces' => 'spaces/create.php', 'absences' => 'absences/form.php'][$view];
