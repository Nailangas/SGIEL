<?php
$pageHeading = 'Parámetros del Sistema (Configuración Operativa)';
require dirname(__DIR__) . '/layout/header.php';
require dirname(__DIR__) . '/layout/nav.php';
$disponibilidadTimeValue = (string) ($settings['disponibilidad_horas_time'] ?? ParametroSistema::formatHoursAsTime($settings['disponibilidad_horas'] ?? null));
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
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<input type="hidden" name="version" value="<?= (int) $settings['version'] ?>">

<!-- Tarjetas Temáticas -->
<div style="display: flex; flex-direction: column; gap: 1.5rem; margin-bottom: 1.75rem;">

    <!-- Tarjeta 1: Ollama IA y Timeout -->
    <div class="sgiel-settings-card form-card" style="background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm);">
        <div style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff; padding: 0.75rem 1.25rem; display: flex; align-items: center; justify-content: space-between; border-top-left-radius: calc(var(--radius-lg) - 1px); border-top-right-radius: calc(var(--radius-lg) - 1px);">
            <span style="font-weight: 800; font-size: 0.95rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-brain text-amber-300"></i> 1. Inteligencia Artificial Local (Ollama) y Rendimiento
            </span>
            <span style="font-size: 0.75rem; background: rgba(255,255,255,0.2); padding: 0.2rem 0.5rem; border-radius: 999px;">Offline / LAN</span>
        </div>
        <div class="sgiel-settings-grid" style="padding: 1.25rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap: 1.25rem;">
            <div>
                <?php
                $currentModel = (string) ($settings['ia_modelo'] ?? 'llama3.1:8b');
                $ollamaStatus = $ollamaStatus ?? ParametroSistema::detectOllamaModels();
                $catalogModels = $ollamaStatus['models'] ?? [];
                $installedModels = array_filter($catalogModels, static fn(array $m): bool => !empty($m['installed']));
                $fallbackModels = array_filter($catalogModels, static fn(array $m): bool => empty($m['installed']));
                ?>
                <label for="ia_modelo" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: flex; align-items: center; margin-bottom: 0.35rem; gap: 0.35rem; flex-wrap: wrap;">
                    <span><i class="fa-solid fa-microchip text-purple-600 mr-1"></i> Modelo local de IA (predeterminado: llama3.1:8b)</span>
                    <?php if (!empty($ollamaStatus['online'])): ?>
                        <span style="background: #dcfce7; color: #166534; border: 1px solid #86efac; font-size: 0.7rem; padding: 0.1rem 0.45rem; border-radius: 9999px; font-weight: 800;">
                            Ollama activo: <?= count($ollamaStatus['installed']) ?> modelo(s)
                        </span>
                    <?php else: ?>
                        <span style="background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; font-size: 0.7rem; padding: 0.1rem 0.45rem; border-radius: 9999px; font-weight: 700;">
                            Ollama offline (catálogo base)
                        </span>
                    <?php endif; ?>
                    <span class="sgiel-tooltip-wrapper">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger"></i>
                        <span class="sgiel-tooltip-content">Motor LLM ejecutado de forma 100% local en Ollama sin conexión externa (Ley N° 25.326). Detecta modelos reales desde <code>/api/tags</code> y ofrece catálogo compatible con 16 GB RAM: <strong>llama3.1:8b</strong> (redacción legal), <strong>qwen2.5:7b</strong> (precisión estadística), <strong>llama3.2:3b</strong> (ultrarrápido) y <strong>mistral:7b</strong>.</span>
                    </span>
                </label>
                <select id="ia_modelo" name="ia_modelo" class="form-control" required style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
                    <?php if ($currentModel !== '' && !array_key_exists($currentModel, $catalogModels)): ?>
                        <option value="<?= escape($currentModel) ?>" selected><?= escape($currentModel) ?> (Configurado actualmente)</option>
                    <?php endif; ?>
                    <?php if ($installedModels !== []): ?>
                        <optgroup label="Modelos instalados en Ollama Local (/api/tags)">
                            <?php foreach ($installedModels as $mVal => $mInfo): ?>
                                <option value="<?= escape((string) $mVal) ?>" <?= $currentModel === $mVal ? 'selected' : '' ?>><?= escape((string) $mVal . ' — ' . $mInfo['label']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                    <?php if ($fallbackModels !== []): ?>
                        <optgroup label="Catálogo base compatible (16 GB RAM)">
                            <?php foreach ($fallbackModels as $mVal => $mInfo): ?>
                                <option value="<?= escape((string) $mVal) ?>" <?= $currentModel === $mVal ? 'selected' : '' ?>><?= escape((string) $mVal . ' — ' . $mInfo['label']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endif; ?>
                </select>
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Inferencia offline sin envío a servidores externos (Ley N° 25.326).</small>
            </div>

            <div>
                <?php
                $currentTimeout = (int) ($settings['ia_timeout_segundos'] ?? 45);
                $knownTimeouts = [
                    15 => '15s — Hardware Rápido (GPU dedicada)',
                    30 => '30s — Rendimiento Estándar',
                    45 => '45s — Predeterminado (Recomendado)',
                    60 => '60s — CPU sin GPU (Tolerancia extendida)',
                    90 => '90s — CPU con carga pesada (8B en frío)',
                    120 => '120s — Máxima tolerancia local',
                ];
                ?>
                <label for="ia_timeout_segundos" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: flex; align-items: center; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-hourglass-half text-purple-600 mr-1"></i> Tiempo máximo IA en segundos (predeterminado: 45)
                    <span class="sgiel-tooltip-wrapper">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger"></i>
                        <span class="sgiel-tooltip-content">Tiempo límite de espera en segundos antes de abortar la consulta asistida a Ollama si el equipo está ocupado. Evita que la interfaz se congele. Opción sugerida: <strong>45s</strong>.</span>
                    </span>
                </label>
                <select id="ia_timeout_segundos" name="ia_timeout_segundos" class="form-control" required style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
                    <?php if ($currentTimeout > 0 && !array_key_exists($currentTimeout, $knownTimeouts)): ?>
                        <option value="<?= $currentTimeout ?>" selected><?= $currentTimeout ?>s (Personalizado)</option>
                    <?php endif; ?>
                    <?php foreach ($knownTimeouts as $tVal => $tLabel): ?>
                        <option value="<?= $tVal ?>" <?= $currentTimeout === $tVal ? 'selected' : '' ?>><?= escape($tLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Evita el bloqueo de la interfaz web durante la redacción asistida.</small>
            </div>

            <div>
                <?php
                $currentPaginacion = (int) ($settings['paginacion_filas'] ?? 20);
                $knownPagination = [10, 20, 25, 50, 100];
                ?>
                <label for="paginacion_filas" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: flex; align-items: center; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-list-ol text-purple-600 mr-1"></i> Filas por página (10–100)
                    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger"></i>
                        <span class="sgiel-tooltip-content">Cantidad de registros desplegados por defecto en las tablas de auditoría inmutable y padrón de colaboradores. Opción sugerida: <strong>20 filas</strong>.</span>
                    </span>
                </label>
                <select id="paginacion_filas" name="paginacion_filas" class="form-control" required style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
                    <?php if ($currentPaginacion > 0 && !in_array($currentPaginacion, $knownPagination, true)): ?>
                        <option value="<?= $currentPaginacion ?>" selected><?= $currentPaginacion ?> filas (Personalizado)</option>
                    <?php endif; ?>
                    <?php foreach ($knownPagination as $pVal): ?>
                        <option value="<?= $pVal ?>" <?= $currentPaginacion === $pVal ? 'selected' : '' ?>><?= $pVal ?> filas<?= $pVal === 20 ? ' (Predeterminado)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Aplica a las vistas de auditoría y padrón de colaboradores.</small>
            </div>
        </div>
    </div>

    <!-- Tarjeta 2: Capacidad de Salas / FIFO / Seguros -->
    <div class="sgiel-settings-card form-card" style="background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm);">
        <div style="background: linear-gradient(120deg, #1E4D2B 0%, #2B3A42 50%, #4A235A 100%); color: #ffffff; padding: 0.75rem 1.25rem; display: flex; align-items: center; justify-content: space-between; border-top-left-radius: calc(var(--radius-lg) - 1px); border-top-right-radius: calc(var(--radius-lg) - 1px);">
            <span style="font-weight: 800; font-size: 0.95rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-children text-amber-300"></i> 2. Salas, Cupos, Vacantes y Seguros EBY
            </span>
            <span style="font-size: 0.75rem; background: rgba(255,255,255,0.2); padding: 0.2rem 0.5rem; border-radius: 999px;">Protección Integral</span>
        </div>
        <div class="sgiel-settings-grid" style="padding: 1.25rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap: 1.25rem;">
            <div>
                <label for="vacante_horas" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: flex; align-items: center; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-clock-rotate-left text-green-700 mr-1"></i> Confirmación de vacantes (horas)
                    <span class="sgiel-tooltip-wrapper">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger"></i>
                        <span class="sgiel-tooltip-content">Plazo en horas otorgado a los tutores para confirmar la vacante antes de avanzar en la lista de espera FIFO. Predeterminado: <strong>72 horas</strong>.</span>
                    </span>
                </label>
                <input id="vacante_horas" type="number" name="vacante_horas" class="form-control" value="<?= escape((string) ($settings['vacante_horas'] ?? '')) ?>" required min="1" max="9999" step="1" placeholder="72" style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Tiempo máximo otorgado a tutores para aceptar o rechazar la vacante.</small>
            </div>

            <div>
                <label for="alerta_seguro_dias" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: flex; align-items: center; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-shield-halved text-green-700 mr-1"></i> Anticipación alerta seguro (días)
                    <span class="sgiel-tooltip-wrapper">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger"></i>
                        <span class="sgiel-tooltip-content">Días de anticipación previa con que el sistema emite alerta a la Directora antes del vencimiento de la póliza de la EBY. Predeterminado: <strong>30 días</strong>.</span>
                    </span>
                </label>
                <input id="alerta_seguro_dias" type="number" name="alerta_seguro_dias" class="form-control" value="<?= escape((string) ($settings['alerta_seguro_dias'] ?? '')) ?>" required min="1" max="365" step="1" placeholder="30" style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Anticipación preventiva para la renovación de póliza colectiva EBY. <a href="<?= escape(BASE_PATH) ?>/seguros" style="color: var(--primary); font-weight: 700; text-decoration: underline;">Ir a Pólizas EBY &rarr;</a></small>
            </div>

            <div>
                <label for="kiosco_token_dias" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: flex; align-items: center; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-desktop text-green-700 mr-1"></i> Duración habilitación de terminal (días)
                    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger"></i>
                        <span class="sgiel-tooltip-content">Cantidad de días que permanece autorizada una terminal física de fichaje sin pedir reautenticación criptográfica. Predeterminado: <strong>30 días</strong>.</span>
                    </span>
                </label>
                <input id="kiosco_token_dias" type="number" name="kiosco_token_dias" class="form-control" value="<?= escape((string) ($settings['kiosco_token_dias'] ?? '')) ?>" required min="1" max="365" step="1" placeholder="30" style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Vigencia del token criptográfico seguro en la terminal de fichaje.</small>
            </div>

            <div>
                <label for="disponibilidad_horas" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: flex; align-items: center; margin-bottom: 0.35rem;">
                    <i class="fa-regular fa-clock text-green-700 mr-1"></i> Anticipación de disponibilidad
                    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger"></i>
                        <span class="sgiel-tooltip-content">Horas de anticipación requeridas al personal voluntario para modificar su disponibilidad semanal, asegurando cobertura de salas (formato HH:MM, ej. <strong>12:00</strong> equivale a 12 horas).</span>
                    </span>
                </label>
                <input id="disponibilidad_horas" type="time" name="disponibilidad_horas" class="form-control" step="3600" value="<?= escape($disponibilidadTimeValue) ?>" required style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Plazo preventivo para reorganizar la cobertura de salas y suplencias.</small>
            </div>
        </div>
    </div>

    <!-- Tarjeta 3: Turnos, Cocina y Tarifa -->
    <div class="sgiel-settings-card form-card" style="background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm);">
        <div style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff; padding: 0.75rem 1.25rem; display: flex; align-items: center; justify-content: space-between; border-top-left-radius: calc(var(--radius-lg) - 1px); border-top-right-radius: calc(var(--radius-lg) - 1px);">
            <span style="font-weight: 800; font-size: 0.95rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-utensils text-amber-300"></i> 3. Turnos de Atención, Cocina y Tarifa Horaria
            </span>
            <span style="font-size: 0.75rem; background: rgba(255,255,255,0.2); padding: 0.2rem 0.5rem; border-radius: 999px;">Jornada Operativa</span>
        </div>
        <div class="sgiel-settings-grid" style="padding: 1.25rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap: 1.25rem;">
            <div>
                <label for="comedor_corte_turno_hora" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: flex; align-items: center; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-bell-concierge text-amber-600 mr-1"></i> Comedor: inicio del turno tarde
                    <span class="sgiel-tooltip-wrapper">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger"></i>
                        <span class="sgiel-tooltip-content">Horario de corte para separar las comandas de almuerzo de las meriendas del turno tarde. Predeterminado: <strong>13:00 hs</strong>.</span>
                    </span>
                </label>
                <input id="comedor_corte_turno_hora" type="time" name="comedor_corte_turno_hora" class="form-control" value="<?= escape((string) ($settings['comedor_corte_turno_hora'] ?? '')) ?>" required style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Límite para la confirmación de raciones de almuerzo y merienda.</small>
            </div>

            <div>
                <label for="manana_inicio" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-sun text-amber-500 mr-1"></i> Mañana: inicio
                </label>
                <input id="manana_inicio" type="time" name="manana_inicio" class="form-control" value="<?= escape((string) ($settings['manana_inicio'] ?? '')) ?>" style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
            </div>

            <div>
                <label for="manana_fin" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-sun text-amber-500 mr-1"></i> Mañana: fin
                </label>
                <input id="manana_fin" type="time" name="manana_fin" class="form-control" value="<?= escape((string) ($settings['manana_fin'] ?? '')) ?>" style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
            </div>

            <div>
                <label for="tarde_inicio" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-cloud-sun text-orange-500 mr-1"></i> Tarde: inicio
                </label>
                <input id="tarde_inicio" type="time" name="tarde_inicio" class="form-control" value="<?= escape((string) ($settings['tarde_inicio'] ?? '')) ?>" style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
            </div>

            <div>
                <label for="tarde_fin" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-cloud-sun text-orange-500 mr-1"></i> Tarde: fin
                </label>
                <input id="tarde_fin" type="time" name="tarde_fin" class="form-control" value="<?= escape((string) ($settings['tarde_fin'] ?? '')) ?>" style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
            </div>

            <div>
                <label for="faltas_limite" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: flex; align-items: center; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600 mr-1"></i> Inasistencias consecutivas para alerta
                    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger"></i>
                        <span class="sgiel-tooltip-content">Cantidad de inasistencias consecutivas sin justificar que activan la alerta no punitiva a Dirección para seguimiento pedagógico y social en el barrio. Predeterminado: <strong>3</strong>.</span>
                    </span>
                </label>
                <input id="faltas_limite" type="text" name="faltas_limite" class="form-control" value="<?= escape((string) ($settings['faltas_limite'] ?? '')) ?>" placeholder="3" style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Dispara el seguimiento pedagógico y social sin penalizar al niño.</small>
            </div>

            <div>
                <label for="tarifa_hora" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: flex; align-items: center; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-coins text-amber-600 mr-1"></i> Tarifa horaria general ($)
                    <span class="sgiel-tooltip-wrapper sgiel-tooltip-wrapper--right">
                        <i class="fa-solid fa-circle-question sgiel-tooltip-trigger"></i>
                        <span class="sgiel-tooltip-content">Valor base por hora de referencia para liquidación no fiscal de apoyo al voluntariado. Congela el valor vigente al emitir la orden. Predeterminado: <strong>$1500.00</strong>.</span>
                    </span>
                </label>
                <input id="tarifa_hora" type="text" name="tarifa_hora" class="form-control" value="<?= escape((string) ($settings['tarifa_hora'] ?? '')) ?>" placeholder="1500.00" style="width: 100%; padding: 0.6rem 0.85rem; border-radius: var(--radius); font-size: 0.92rem; margin: 0;">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Base de cálculo de la liquidación semanal del personal voluntario.</small>
            </div>
        </div>
    </div>

</div>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-top: 0.5rem;">
    <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
        <button type="submit" class="btn btn-accent" style="margin: 0; padding: 0.75rem 2rem; font-size: 1rem; font-weight: 700; background-color: var(--accent); color: #ffffff; border: none; border-radius: var(--radius); cursor: pointer; transition: all 0.2s ease; box-shadow: var(--shadow-sm);">
            <i class="fa-solid fa-floppy-disk mr-1"></i> Guardar parámetros
        </button>
        <a href="<?= escape(BASE_PATH) ?>/configuracion" class="btn btn-secondary" style="margin: 0; padding: 0.75rem 1.25rem; font-size: 0.92rem; text-decoration: none; display: inline-flex; align-items: center;">
            Cancelar / Restablecer
        </a>
    </div>
    <div style="display: flex; gap: 0.45rem; flex-wrap: wrap; font-size: 0.82rem;">
        <a href="<?= escape(BASE_PATH) ?>/auditoria" class="btn btn-secondary" style="margin: 0; padding: 0.4rem 0.75rem; text-decoration: none;"><i class="fa-solid fa-list-check mr-1"></i> Auditoría</a>
        <a href="<?= escape(BASE_PATH) ?>/comedor" class="btn btn-secondary" style="margin: 0; padding: 0.4rem 0.75rem; text-decoration: none;"><i class="fa-solid fa-utensils mr-1"></i> Comedor</a>
        <a href="<?= escape(BASE_PATH) ?>/infantes/espera" class="btn btn-secondary" style="margin: 0; padding: 0.4rem 0.75rem; text-decoration: none;"><i class="fa-solid fa-list-ol mr-1"></i> Espera FIFO</a>
        <a href="<?= escape(BASE_PATH) ?>/terminal" class="btn btn-secondary" style="margin: 0; padding: 0.4rem 0.75rem; text-decoration: none;"><i class="fa-solid fa-desktop mr-1"></i> Terminal</a>
        <a href="<?= escape(BASE_PATH) ?>/memoria-anual" class="btn btn-secondary" style="margin: 0; padding: 0.4rem 0.75rem; text-decoration: none;"><i class="fa-solid fa-robot mr-1"></i> Memoria IA</a>
    </div>
</div>
</form>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
