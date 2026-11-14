<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Parámetros — SGIEL</title><link rel="stylesheet" href="<?= escape(BASE_PATH) ?>/public/style.css"></head>
<body><main><h1>Parámetros del sistema</h1><a href="<?= escape(BASE_PATH) ?>/">Inicio</a>
<p>Los campos vacíos están Sin configurar. No se aplican cambios retroactivos a registros existentes.</p>
<form method="post" action="<?= escape(BASE_PATH) ?>/configuracion">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="version" value="<?= (int) $settings['version'] ?>">
<?php foreach (['vacante_horas' => 'Confirmación de vacantes (horas)', 'comedor_corte_turno_hora' => 'Comedor: inicio del turno tarde', 'kiosco_token_dias' => 'Duración de nuevas terminales de kiosco (días, 1–365)', 'disponibilidad_horas' => 'Anticipación de disponibilidad (horas)', 'manana_inicio' => 'Mañana: inicio', 'manana_fin' => 'Mañana: fin', 'tarde_inicio' => 'Tarde: inicio', 'tarde_fin' => 'Tarde: fin', 'faltas_limite' => 'Inasistencias consecutivas para alerta', 'tarifa_hora' => 'Tarifa horaria general'] as $key => $label): ?>
<label><?= escape($label) ?> <input type="<?= str_contains($key, 'inicio') || str_contains($key, 'fin') || $key === 'comedor_corte_turno_hora' ? 'time' : 'text' ?>" name="<?= $key ?>" value="<?= escape((string) ($settings[$key] ?? '')) ?>" <?= in_array($key, ['vacante_horas','disponibilidad_horas','comedor_corte_turno_hora','kiosco_token_dias'], true) ? 'required' : '' ?>></label>
<?php endforeach; ?><button type="submit">Guardar parámetros</button></form>
</main></body></html>
