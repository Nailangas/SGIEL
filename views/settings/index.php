<?php
$pageHeading = 'Parámetros del Sistema (Configuración Operativa)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
?>

<div style="background: var(--surface-alt); padding: 1.15rem 1.35rem; border-radius: var(--radius); margin-bottom: 1.5rem; border: 1.5px solid var(--border); border-left: 5px solid var(--primary);">
    <div style="display: flex; align-items: flex-start; gap: 0.75rem;">
        <i class="fa-solid fa-sliders" style="color: var(--primary); font-size: 1.25rem; margin-top: 0.15rem;"></i>
        <div>
            <h3 style="margin: 0 0 0.25rem; font-size: 1rem; color: var(--primary); font-weight: 700;">Reglas y Parámetros Operativos Institucionales (CU-04)</h3>
            <p style="margin: 0; color: var(--text-muted); font-size: 0.88rem; line-height: 1.5;">
                Los campos vacíos están <em>Sin configurar</em>. Los ajustes aplican a nuevos eventos y no tienen efecto retroactivo sobre registros inmutables.
            </p>
        </div>
    </div>
</div>

<form method="post" action="<?= escape(BASE_PATH) ?>/configuracion">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><input type="hidden" name="version" value="<?= (int) $settings['version'] ?>">
<div style="background: var(--surface); padding: 1.75rem; border: 1.5px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); margin-bottom: 1.5rem;">
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem 1.5rem;">
<?php foreach (['paginacion_filas' => 'Filas por página (5–100)', 'ia_modelo' => 'Modelo local de IA (predeterminado: llama3)', 'ia_timeout_segundos' => 'Tiempo máximo IA en segundos (predeterminado: 45)', 'vacante_horas' => 'Confirmación de vacantes (horas)', 'kiosco_token_dias' => 'Duración habilitación de terminal (días)', 'alerta_seguro_dias' => 'Anticipación alerta seguro (días)', 'comedor_corte_turno_hora' => 'Comedor: inicio del turno tarde', 'disponibilidad_horas' => 'Anticipación de disponibilidad (horas, 1–9999)', 'manana_inicio' => 'Mañana: inicio', 'manana_fin' => 'Mañana: fin', 'tarde_inicio' => 'Tarde: inicio', 'tarde_fin' => 'Tarde: fin', 'faltas_limite' => 'Inasistencias consecutivas para alerta', 'tarifa_hora' => 'Tarifa horaria general'] as $key => $label): ?>
<label style="font-weight: 600; font-size: 0.88rem; color: var(--text); display: flex; flex-direction: column; gap: 0.35rem;"><?= escape($label) ?> <input type="<?= in_array($key, ['vacante_horas','disponibilidad_horas','alerta_seguro_dias','kiosco_token_dias','ia_timeout_segundos','paginacion_filas'], true) ? 'number' : (str_contains($key, 'inicio') || str_contains($key, 'fin') || $key === 'comedor_corte_turno_hora' ? 'time' : 'text') ?>" name="<?= $key ?>" value="<?= escape((string) ($settings[$key] ?? '')) ?>" <?= in_array($key, ['vacante_horas','disponibilidad_horas','alerta_seguro_dias','comedor_corte_turno_hora','kiosco_token_dias','ia_modelo','ia_timeout_segundos','paginacion_filas'], true) ? 'required' : '' ?> <?= $key === 'paginacion_filas' ? 'min="5" max="100" step="1"' : ($key === 'ia_modelo' ? 'maxlength="100" pattern="[A-Za-z0-9][A-Za-z0-9._:/-]{0,99}"' : ($key === 'ia_timeout_segundos' ? 'min="1" max="300" step="1"' : (in_array($key, ['vacante_horas','disponibilidad_horas'], true) ? 'min="1" max="9999" step="1"' : (in_array($key, ['alerta_seguro_dias','kiosco_token_dias'], true) ? 'min="1" max="365" step="1"' : '')))) ?> style="padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);"></label>
<?php endforeach; ?>
</div>
</div>
<button type="submit" class="btn btn-accent" style="margin-top: 0.5rem; padding: 0.75rem 2rem; font-size: 1rem; font-weight: 700; background-color: var(--accent); color: #ffffff; border: none; border-radius: var(--radius); cursor: pointer; transition: all 0.2s ease; box-shadow: var(--shadow-sm);">
    <i class="fa-solid fa-floppy-disk mr-1"></i> Guardar parámetros
</button>
</form>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
