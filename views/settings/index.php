<?php
$pageHeading = 'Parámetros del Sistema (Configuración Operativa)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$disponibilidadTimeValue = (string) ($settings['disponibilidad_horas_time'] ?? ParametroSistema::formatHoursAsTime($settings['disponibilidad_horas'] ?? null));

$ollamaStatus = $ollamaStatus ?? ParametroSistema::detectOllamaModels();
$catalogModels = $ollamaStatus['models'] ?? [];
$installedModels = array_filter($catalogModels, static fn(array $m): bool => !empty($m['installed']));
$fallbackModels = array_filter($catalogModels, static fn(array $m): bool => empty($m['installed']));

$rawModel = trim((string) ($settings['ia_modelo'] ?? ''));
if ($rawModel === '' || ($rawModel === 'llama3' && !array_key_exists('llama3', $installedModels))) {
    if (array_key_exists('llama3.1:8b', $installedModels)) {
        $currentModel = 'llama3.1:8b';
    } elseif ($installedModels !== []) {
        $currentModel = (string) array_key_first($installedModels);
    } else {
        $currentModel = 'llama3.1:8b';
    }
} else {
    $currentModel = $rawModel;
}
?>

<div class="sgiel-settings-intro">
    <i class="fa-solid fa-sliders sgiel-settings-intro__icon" aria-hidden="true"></i>
    <div>
        <h3 class="sgiel-settings-intro__title">Reglas y Parámetros Operativos Institucionales</h3>
        <p class="sgiel-settings-intro__desc">
            Los campos vacíos están <em>Sin configurar</em>. Los ajustes aplican a nuevos eventos y no tienen efecto retroactivo sobre registros inmutables.
        </p>
    </div>
</div>

<form method="post" action="<?= escape(BASE_PATH) ?>/configuracion">
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<input type="hidden" name="version" value="<?= (int) $settings['version'] ?>">

<div class="sgiel-settings-stack">

    <!-- Tarjeta 1: Ollama IA y Timeout -->
    <section class="sgiel-settings-card form-card" aria-labelledby="settings-card-ia">
        <div class="sgiel-settings-card__header sgiel-settings-card__header--ia">
            <span id="settings-card-ia" class="sgiel-settings-card__title">
                <i class="fa-solid fa-brain" aria-hidden="true"></i> 1. Inteligencia Artificial Local (Ollama) y Rendimiento
            </span>
            <div class="sgiel-settings-card__badges">
                <?php if (!empty($ollamaStatus['online'])): ?>
                    <span class="sgiel-status-pill sgiel-status-pill--online">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i> Ollama activo (<?= count($ollamaStatus['installed']) ?>)
                    </span>
                <?php else: ?>
                    <span class="sgiel-status-pill sgiel-status-pill--offline">
                        <i class="fa-solid fa-circle-pause" aria-hidden="true"></i> Ollama offline
                    </span>
                <?php endif; ?>
                <span class="sgiel-settings-card__pill">Offline / LAN</span>
                <a href="<?= escape(BASE_PATH) ?>/configuracion" class="sgiel-settings-card__pill" style="text-decoration: none;" title="Volver a comprobar modelos instalados en Ollama">
                    <i class="fa-solid fa-rotate-right" aria-hidden="true"></i> Recargar detección
                </a>
            </div>
        </div>

        <div class="sgiel-settings-grid">
            <div class="sgiel-settings-field">
                <label for="ia_modelo" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-microchip sgiel-icon--accent" aria-hidden="true"></i> Asistente IA local
                    </span>
                    <span class="sgiel-tooltip-wrapper">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Asistente IA local"></i>
                        <span class="sgiel-tooltip-content">Se ejecuta 100% en la red local mediante Ollama sin enviar datos fuera de la institución (Ley N° 25.326). Recomendado: <strong>llama3.1:8b</strong>.</span>
                    </span>
                </label>
                <select id="ia_modelo" name="ia_modelo" class="form-control sgiel-select" required>
                    <?php if ($currentModel !== '' && !array_key_exists($currentModel, $catalogModels)): ?>
                        <option value="<?= escape($currentModel) ?>" selected><?= escape($currentModel) ?> · Configurado</option>
                    <?php endif; ?>
                    <?php if ($installedModels !== []): ?>
                        <optgroup label="Listos para usar (instalados en Ollama)">
                            <?php foreach ($installedModels as $mVal => $mInfo): ?>
                                <option value="<?= escape((string) $mVal) ?>" <?= $currentModel === $mVal ? 'selected' : '' ?>><?= escape((string) $mVal . ' — ' . $mInfo['label']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                    <?php if ($fallbackModels !== []): ?>
                        <optgroup label="Catálogo sugerido (requiere descarga previa)">
                            <?php foreach ($fallbackModels as $mVal => $mInfo): ?>
                                <option value="<?= escape((string) $mVal) ?>" <?= $currentModel === $mVal ? 'selected' : '' ?>><?= escape((string) $mVal . ' — ' . $mInfo['label']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                </select>
                <small class="sgiel-settings-field__help">Procesamiento local sin conexión externa (Ley N° 25.326).</small>
            </div>

            <div class="sgiel-settings-field">
                <?php
                $currentTimeout = (int) ($settings['ia_timeout_segundos'] ?? 45);
                if ($currentTimeout < 1) {
                    $currentTimeout = 45;
                }
                $knownTimeouts = [
                    15 => '15s — Hardware rápido (GPU)',
                    30 => '30s — Rendimiento ágil',
                    45 => '45s — Predeterminado (Recomendado)',
                    60 => '60s — Extendido (PC sin GPU)',
                    90 => '90s — Alta tolerancia (carga pesada)',
                    120 => '120s — Máximo permitido',
                ];
                ?>
                <label for="ia_timeout_segundos" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-hourglass-half sgiel-icon--accent" aria-hidden="true"></i> Tiempo de espera IA
                    </span>
                    <span class="sgiel-tooltip-wrapper">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Tiempo de espera IA"></i>
                        <span class="sgiel-tooltip-content">Segundos máximos que espera el sistema antes de cancelar una consulta a Ollama para no trabar la pantalla. Predeterminado: <strong>45s</strong>.</span>
                    </span>
                </label>
                <select id="ia_timeout_segundos" name="ia_timeout_segundos" class="form-control sgiel-select" required>
                    <?php if (!array_key_exists($currentTimeout, $knownTimeouts)): ?>
                        <option value="<?= $currentTimeout ?>" selected><?= $currentTimeout ?>s — Personalizado</option>
                    <?php endif; ?>
                    <?php foreach ($knownTimeouts as $tVal => $tLabel): ?>
                        <option value="<?= $tVal ?>" <?= $currentTimeout === $tVal ? 'selected' : '' ?>><?= escape($tLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="sgiel-settings-field__help">Evita que la interfaz se congele si la IA demora.</small>
            </div>

            <div class="sgiel-settings-field">
                <?php
                $currentPaginacion = (int) ($settings['paginacion_filas'] ?? 20);
                if ($currentPaginacion < 1) {
                    $currentPaginacion = 20;
                }
                $knownPagination = [10, 20, 25, 50, 100];
                ?>
                <label for="paginacion_filas" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-list-ol sgiel-icon--accent" aria-hidden="true"></i> Filas por página
                    </span>
                    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Filas por página"></i>
                        <span class="sgiel-tooltip-content">Cantidad de registros por página en las tablas de auditoría y padrón de colaboradores. Recomendado: <strong>20 filas</strong>.</span>
                    </span>
                </label>
                <select id="paginacion_filas" name="paginacion_filas" class="form-control sgiel-select" required>
                    <?php if (!in_array($currentPaginacion, $knownPagination, true)): ?>
                        <option value="<?= $currentPaginacion ?>" selected><?= $currentPaginacion ?> filas — Personalizado</option>
                    <?php endif; ?>
                    <?php foreach ($knownPagination as $pVal): ?>
                        <option value="<?= $pVal ?>" <?= $currentPaginacion === $pVal ? 'selected' : '' ?>><?= $pVal ?> filas<?= $pVal === 20 ? ' (Recomendado)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="sgiel-settings-field__help">Aplica a listados de auditoría y personal.</small>
            </div>

            <div class="sgiel-settings-field">
                <?php
                $currentSessionIdle = (int) ($settings['sesion_inactividad_minutos'] ?? 60);
                if ($currentSessionIdle < 5) {
                    $currentSessionIdle = 60;
                }
                $knownSessionIdle = [
                    15 => '15 min — Seguridad estricta',
                    30 => '30 min — Uso compartido',
                    60 => '60 min (1 hora — Recomendado)',
                    120 => '120 min (2 horas)',
                    240 => '240 min (4 horas)',
                    480 => '480 min (8 horas — Jornada completa)',
                ];
                ?>
                <label for="sesion_inactividad_minutos" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-user-clock sgiel-icon--accent" aria-hidden="true"></i> Tiempo de sesión iniciada
                    </span>
                    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Tiempo de sesión iniciada"></i>
                        <span class="sgiel-tooltip-content">Minutos de inactividad tras los cuales se cierra la sesión web automáticamente. Predeterminado: <strong>60 minutos</strong>.</span>
                    </span>
                </label>
                <select id="sesion_inactividad_minutos" name="sesion_inactividad_minutos" class="form-control sgiel-select" required>
                    <?php if (!array_key_exists($currentSessionIdle, $knownSessionIdle)): ?>
                        <option value="<?= $currentSessionIdle ?>" selected><?= $currentSessionIdle ?> min — Personalizado</option>
                    <?php endif; ?>
                    <?php foreach ($knownSessionIdle as $sVal => $sLabel): ?>
                        <option value="<?= $sVal ?>" <?= $currentSessionIdle === $sVal ? 'selected' : '' ?>><?= escape($sLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="sgiel-settings-field__help">Cierra la sesión tras este tiempo sin actividad.</small>
            </div>
        </div>
    </section>

    <!-- Tarjeta 2: Capacidad de Salas / FIFO / Seguros -->
    <section class="sgiel-settings-card form-card" aria-labelledby="settings-card-salas">
        <div class="sgiel-settings-card__header sgiel-settings-card__header--salas">
            <span id="settings-card-salas" class="sgiel-settings-card__title">
                <i class="fa-solid fa-children" aria-hidden="true"></i> 2. Salas, Cupos, Vacantes y Seguros EBY
            </span>
            <span class="sgiel-settings-card__pill">Protección Integral</span>
        </div>
        <div class="sgiel-settings-grid">
            <div class="sgiel-settings-field">
                <label for="vacante_horas" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-clock-rotate-left sgiel-icon--green" aria-hidden="true"></i> Confirmación de vacantes (hs)
                    </span>
                    <span class="sgiel-tooltip-wrapper">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Confirmación de vacantes"></i>
                        <span class="sgiel-tooltip-content">Plazo en horas otorgado a los tutores para confirmar la vacante antes de avanzar en la lista de espera FIFO. Predeterminado: <strong>120 horas</strong>.</span>
                    </span>
                </label>
                <input id="vacante_horas" type="number" name="vacante_horas" class="form-control sgiel-input" value="<?= escape((string) ($settings['vacante_horas'] ?? '')) ?>" required min="1" max="9999" step="1" placeholder="120">
                <small class="sgiel-settings-field__help">Plazo para que tutores acepten o rechacen la vacante.</small>
            </div>

            <div class="sgiel-settings-field">
                <label for="alerta_seguro_dias" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-shield-halved sgiel-icon--green" aria-hidden="true"></i> Alerta de seguro (días)
                    </span>
                    <span class="sgiel-tooltip-wrapper">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Alerta de seguro"></i>
                        <span class="sgiel-tooltip-content">Días previos al vencimiento de la póliza EBY para emitir alerta a Dirección. Predeterminado: <strong>15 días</strong>.</span>
                    </span>
                </label>
                <input id="alerta_seguro_dias" type="number" name="alerta_seguro_dias" class="form-control sgiel-input" value="<?= escape((string) ($settings['alerta_seguro_dias'] ?? '')) ?>" required min="1" max="365" step="1" placeholder="30">
                <small class="sgiel-settings-field__help">Anticipación preventiva para renovar póliza EBY. <a href="<?= escape(BASE_PATH) ?>/seguros" class="sgiel-inline-link">Ver pólizas &rarr;</a></small>
            </div>

            <div class="sgiel-settings-field">
                <label for="kiosco_token_dias" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-desktop sgiel-icon--green" aria-hidden="true"></i> Vigencia de terminal (días)
                    </span>
                    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Vigencia de terminal"></i>
                        <span class="sgiel-tooltip-content">Días que permanece autorizada una terminal física de fichaje sin pedir nueva habilitación. Predeterminado: <strong>30 días</strong>.</span>
                    </span>
                </label>
                <input id="kiosco_token_dias" type="number" name="kiosco_token_dias" class="form-control sgiel-input" value="<?= escape((string) ($settings['kiosco_token_dias'] ?? '')) ?>" required min="1" max="365" step="1" placeholder="30">
                <small class="sgiel-settings-field__help">Duración de la autorización en la terminal de fichaje.</small>
            </div>

            <div class="sgiel-settings-field">
                <label for="fichaje_codigo_vigencia_minutos" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-key sgiel-icon--green" aria-hidden="true"></i> Vigencia PIN temporal (min)
                    </span>
                    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Vigencia PIN temporal"></i>
                        <span class="sgiel-tooltip-content">Minutos de validez del PIN temporal enviado por correo o generado como respaldo por Dirección. Predeterminado: <strong>10 minutos</strong>.</span>
                    </span>
                </label>
                <input id="fichaje_codigo_vigencia_minutos" type="number" name="fichaje_codigo_vigencia_minutos" class="form-control sgiel-input" value="<?= escape((string) ($settings['fichaje_codigo_vigencia_minutos'] ?? '10')) ?>" required min="1" max="60" step="1" placeholder="10">
                <small class="sgiel-settings-field__help">Contempla demoras de correo al fichar con PIN temporal.</small>
            </div>

            <div class="sgiel-settings-field">
                <label for="disponibilidad_horas" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-regular fa-clock sgiel-icon--green" aria-hidden="true"></i> Anticipación disponibilidad
                    </span>
                    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Anticipación disponibilidad"></i>
                        <span class="sgiel-tooltip-content">Horas mínimas de anticipación para que el voluntariado modifique su disponibilidad semanal (ej. <strong>12:00</strong> = 12 horas).</span>
                    </span>
                </label>
                <input id="disponibilidad_horas" type="time" name="disponibilidad_horas" class="form-control sgiel-input" step="3600" value="<?= escape($disponibilidadTimeValue) ?>" required>
                <small class="sgiel-settings-field__help">Plazo previo para reorganizar cobertura de salas.</small>
            </div>
        </div>
    </section>

    <!-- Tarjeta 3: Turnos, Cocina y Tarifa -->
    <section class="sgiel-settings-card form-card" aria-labelledby="settings-card-turnos">
        <div class="sgiel-settings-card__header sgiel-settings-card__header--turnos">
            <span id="settings-card-turnos" class="sgiel-settings-card__title">
                <i class="fa-solid fa-utensils" aria-hidden="true"></i> 3. Turnos de Atención, Cocina y Tarifa Horaria
            </span>
            <span class="sgiel-settings-card__pill">Jornada Operativa</span>
        </div>
        <div class="sgiel-settings-grid">
            <div class="sgiel-settings-field">
                <label for="comedor_corte_turno_hora" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-bell-concierge sgiel-icon--amber" aria-hidden="true"></i> Comedor: corte turno tarde
                    </span>
                    <span class="sgiel-tooltip-wrapper">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Comedor corte turno tarde"></i>
                        <span class="sgiel-tooltip-content">Horario de corte para separar comandas de almuerzo de meriendas del turno tarde. Predeterminado: <strong>13:00 hs</strong>.</span>
                    </span>
                </label>
                <input id="comedor_corte_turno_hora" type="time" name="comedor_corte_turno_hora" class="form-control sgiel-input" value="<?= escape((string) ($settings['comedor_corte_turno_hora'] ?? '')) ?>" required>
                <small class="sgiel-settings-field__help">Separa comandas de almuerzo y merienda.</small>
            </div>

            <div class="sgiel-settings-field">
                <label for="manana_inicio" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-sun sgiel-icon--amber" aria-hidden="true"></i> Turno mañana: inicio
                    </span>
                </label>
                <input id="manana_inicio" type="time" name="manana_inicio" class="form-control sgiel-input" value="<?= escape((string) ($settings['manana_inicio'] ?? '')) ?>">
                <small class="sgiel-settings-field__help">Hora de apertura de la jornada matutina.</small>
            </div>

            <div class="sgiel-settings-field">
                <label for="manana_fin" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-sun sgiel-icon--amber" aria-hidden="true"></i> Turno mañana: fin
                    </span>
                </label>
                <input id="manana_fin" type="time" name="manana_fin" class="form-control sgiel-input" value="<?= escape((string) ($settings['manana_fin'] ?? '')) ?>">
                <small class="sgiel-settings-field__help">Hora de cierre de la jornada matutina.</small>
            </div>

            <div class="sgiel-settings-field">
                <label for="tarde_inicio" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-cloud-sun sgiel-icon--amber" aria-hidden="true"></i> Turno tarde: inicio
                    </span>
                </label>
                <input id="tarde_inicio" type="time" name="tarde_inicio" class="form-control sgiel-input" value="<?= escape((string) ($settings['tarde_inicio'] ?? '')) ?>">
                <small class="sgiel-settings-field__help">Hora de apertura de la jornada vespertina.</small>
            </div>

            <div class="sgiel-settings-field">
                <label for="tarde_fin" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-cloud-sun sgiel-icon--amber" aria-hidden="true"></i> Turno tarde: fin
                    </span>
                </label>
                <input id="tarde_fin" type="time" name="tarde_fin" class="form-control sgiel-input" value="<?= escape((string) ($settings['tarde_fin'] ?? '')) ?>">
                <small class="sgiel-settings-field__help">Hora de cierre de la jornada vespertina.</small>
            </div>

            <div class="sgiel-settings-field">
                <label for="faltas_limite" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-triangle-exclamation sgiel-icon--amber" aria-hidden="true"></i> Faltas para alerta
                    </span>
                    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Faltas para alerta"></i>
                        <span class="sgiel-tooltip-content">Inasistencias consecutivas sin justificar que activan la alerta no punitiva a Dirección para seguimiento pedagógico. Predeterminado: <strong>3</strong>.</span>
                    </span>
                </label>
                <input id="faltas_limite" type="text" inputmode="numeric" name="faltas_limite" class="form-control sgiel-input" value="<?= escape((string) ($settings['faltas_limite'] ?? '')) ?>" placeholder="3">
                <small class="sgiel-settings-field__help">Activa seguimiento pedagógico sin penalizar.</small>
            </div>

            <div class="sgiel-settings-field">
                <label for="tarifa_hora" class="sgiel-settings-field__label">
                    <span class="sgiel-settings-field__label-text">
                        <i class="fa-solid fa-coins sgiel-icon--amber" aria-hidden="true"></i> Tarifa horaria general ($)
                    </span>
                    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger" tabindex="0" aria-label="Ayuda sobre Tarifa horaria"></i>
                        <span class="sgiel-tooltip-content">Valor base por hora de referencia para liquidación de apoyo al voluntariado. Predeterminado: <strong>$1500.00</strong>.</span>
                    </span>
                </label>
                <input id="tarifa_hora" type="text" inputmode="decimal" name="tarifa_hora" class="form-control sgiel-input" value="<?= escape((string) ($settings['tarifa_hora'] ?? '')) ?>" placeholder="1500.00">
                <small class="sgiel-settings-field__help">Base de cálculo para liquidación semanal.</small>
            </div>
        </div>
    </section>

</div>

<div class="sgiel-settings-actions">
    <button type="submit" class="btn btn-accent sgiel-settings-actions__save">
        <i class="fa-solid fa-floppy-disk mr-1" aria-hidden="true"></i> Guardar parámetros
    </button>
    <a href="<?= escape(BASE_PATH) ?>/configuracion" class="btn btn-secondary sgiel-settings-actions__cancel">
        Descartar cambios
    </a>
</div>
</form>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
