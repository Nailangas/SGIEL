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
<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
<input type="hidden" name="version" value="<?= (int) $settings['version'] ?>">

<!-- Tarjetas Temáticas -->
<div style="display: flex; flex-direction: column; gap: 1.5rem; margin-bottom: 1.75rem;">

    <!-- Tarjeta 1: Ollama IA y Timeout -->
    <div style="background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); overflow: hidden;">
        <div style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff; padding: 0.75rem 1.25rem; display: flex; align-items: center; justify-content: space-between;">
            <span style="font-weight: 800; font-size: 0.95rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-brain text-amber-300"></i> 1. Inteligencia Artificial Local (Ollama) y Rendimiento
            </span>
            <span style="font-size: 0.75rem; background: rgba(255,255,255,0.2); padding: 0.2rem 0.5rem; border-radius: 999px;">Offline / LAN</span>
        </div>
        <div style="padding: 1.25rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
            <div>
                <label for="ia_modelo" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;" title="Nombre del modelo ejecutado localmente en Ollama (http://localhost:11434). Recomendados: llama3, mistral, gemma:2b.">
                    <i class="fa-solid fa-microchip text-purple-600 mr-1"></i> Modelo local de IA (predeterminado: llama3)
                </label>
                <input id="ia_modelo" type="text" name="ia_modelo" list="ia_modelos_list" value="<?= escape((string) ($settings['ia_modelo'] ?? '')) ?>" required maxlength="100" pattern="[A-Za-z0-9][A-Za-z0-9._:/-]{0,99}" placeholder="llama3" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
                <datalist id="ia_modelos_list">
                    <option value="llama3">Meta Llama 3 (8B) - Recomendado</option>
                    <option value="llama3.2">Meta Llama 3.2 (3B) - Rápido</option>
                    <option value="mistral">Mistral (7B) - Alta Precisión</option>
                    <option value="gemma:2b">Google Gemma (2B) - Ultra Liviano</option>
                    <option value="qwen2.5:3b">Qwen 2.5 (3B) - Eficiente</option>
                    <option value="phi3">Microsoft Phi-3 (3.8B)</option>
                </datalist>
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Inferencia offline sin envío a servidores externos (Ley N° 25.326).</small>
            </div>

            <div>
                <label for="ia_timeout_segundos" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;" title="Tiempo límite en segundos antes de abortar la inferencia si Ollama está sobrecargado.">
                    <i class="fa-solid fa-hourglass-half text-purple-600 mr-1"></i> Tiempo máximo IA en segundos (predeterminado: 45)
                </label>
                <input id="ia_timeout_segundos" type="number" name="ia_timeout_segundos" list="ia_timeout_list" value="<?= escape((string) ($settings['ia_timeout_segundos'] ?? '')) ?>" required min="1" max="300" step="1" placeholder="45" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
                <datalist id="ia_timeout_list">
                    <option value="15">15 segundos (Hardware Rápido)</option>
                    <option value="30">30 segundos (Estándar)</option>
                    <option value="45">45 segundos (Predeterminado)</option>
                    <option value="60">60 segundos (CPU sin GPU)</option>
                    <option value="120">120 segundos (Máxima Tolerancia)</option>
                </datalist>
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Evita el bloqueo de la interfaz web durante la redacción asistida.</small>
            </div>

            <div>
                <label for="paginacion_filas" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;" title="Cantidad de filas desplegadas por página en tablas y padrones.">
                    <i class="fa-solid fa-list-ol text-purple-600 mr-1"></i> Filas por página (5–100)
                </label>
                <input id="paginacion_filas" type="number" name="paginacion_filas" list="paginacion_list" value="<?= escape((string) ($settings['paginacion_filas'] ?? '')) ?>" required min="5" max="100" step="1" placeholder="20" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
                <datalist id="paginacion_list">
                    <option value="10">10 filas</option>
                    <option value="20">20 filas (Predeterminado)</option>
                    <option value="25">25 filas</option>
                    <option value="50">50 filas</option>
                    <option value="100">100 filas</option>
                </datalist>
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Aplica a las vistas de auditoría y padrón de colaboradores.</small>
            </div>
        </div>
    </div>

    <!-- Tarjeta 2: Capacidad de Salas / FIFO / Seguros -->
    <div style="background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); overflow: hidden;">
        <div style="background: linear-gradient(120deg, #1E4D2B 0%, #2B3A42 50%, #4A235A 100%); color: #ffffff; padding: 0.75rem 1.25rem; display: flex; align-items: center; justify-content: space-between;">
            <span style="font-weight: 800; font-size: 0.95rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-children text-amber-300"></i> 2. Salas, Cupos, Vacantes y Seguros EBY
            </span>
            <span style="font-size: 0.75rem; background: rgba(255,255,255,0.2); padding: 0.2rem 0.5rem; border-radius: 999px;">Protección Integral</span>
        </div>
        <div style="padding: 1.25rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
            <div>
                <label for="vacante_horas" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;" title="Plazo para confirmar vacante antes de avanzar en la lista de espera FIFO.">
                    <i class="fa-solid fa-clock-rotate-left text-green-700 mr-1"></i> Confirmación de vacantes (horas)
                </label>
                <input id="vacante_horas" type="number" name="vacante_horas" value="<?= escape((string) ($settings['vacante_horas'] ?? '')) ?>" required min="1" max="9999" step="1" placeholder="72" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Tiempo máximo otorgado a tutores para aceptar o rechazar la vacante.</small>
            </div>

            <div>
                <label for="alerta_seguro_dias" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;" title="Días previos al vencimiento para notificar a la Directora.">
                    <i class="fa-solid fa-shield-halved text-green-700 mr-1"></i> Anticipación alerta seguro (días)
                </label>
                <input id="alerta_seguro_dias" type="number" name="alerta_seguro_dias" value="<?= escape((string) ($settings['alerta_seguro_dias'] ?? '')) ?>" required min="1" max="365" step="1" placeholder="30" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Anticipación preventiva para la renovación de póliza colectiva EBY.</small>
            </div>

            <div>
                <label for="kiosco_token_dias" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;" title="Días que permanece autorizada una terminal física de fichaje.">
                    <i class="fa-solid fa-desktop text-green-700 mr-1"></i> Duración habilitación de terminal (días)
                </label>
                <input id="kiosco_token_dias" type="number" name="kiosco_token_dias" value="<?= escape((string) ($settings['kiosco_token_dias'] ?? '')) ?>" required min="1" max="365" step="1" placeholder="30" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Vigencia del token criptográfico seguro en la terminal de fichaje.</small>
            </div>

            <div>
                <label for="disponibilidad_horas" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;" title="Horas de anticipación requeridas al personal voluntario para modificar su disponibilidad semanal.">
                    <i class="fa-solid fa-calendar-check text-green-700 mr-1"></i> Anticipación de disponibilidad (horas, 1–9999)
                </label>
                <input id="disponibilidad_horas" type="number" name="disponibilidad_horas" value="<?= escape((string) ($settings['disponibilidad_horas'] ?? '')) ?>" required min="1" max="9999" step="1" placeholder="24" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Plazo preventivo para reorganizar la cobertura de salas y suplencias.</small>
            </div>
        </div>
    </div>

    <!-- Tarjeta 3: Turnos, Cocina y Tarifa -->
    <div style="background: var(--surface); border: 1.5px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); overflow: hidden;">
        <div style="background: linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%); color: #ffffff; padding: 0.75rem 1.25rem; display: flex; align-items: center; justify-content: space-between;">
            <span style="font-weight: 800; font-size: 0.95rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-utensils text-amber-300"></i> 3. Turnos de Atención, Cocina y Tarifa Horaria
            </span>
            <span style="font-size: 0.75rem; background: rgba(255,255,255,0.2); padding: 0.2rem 0.5rem; border-radius: 999px;">Jornada Operativa</span>
        </div>
        <div style="padding: 1.25rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
            <div>
                <label for="comedor_corte_turno_hora" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;" title="Horario de corte para separar la comanda de almuerzo del turno tarde.">
                    <i class="fa-solid fa-bell-concierge text-amber-600 mr-1"></i> Comedor: inicio del turno tarde
                </label>
                <input id="comedor_corte_turno_hora" type="time" name="comedor_corte_turno_hora" value="<?= escape((string) ($settings['comedor_corte_turno_hora'] ?? '')) ?>" required style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Límite para la confirmación de raciones de almuerzo y merienda.</small>
            </div>

            <div>
                <label for="manana_inicio" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-sun text-amber-500 mr-1"></i> Mañana: inicio
                </label>
                <input id="manana_inicio" type="time" name="manana_inicio" value="<?= escape((string) ($settings['manana_inicio'] ?? '')) ?>" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
            </div>

            <div>
                <label for="manana_fin" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-sun text-amber-500 mr-1"></i> Mañana: fin
                </label>
                <input id="manana_fin" type="time" name="manana_fin" value="<?= escape((string) ($settings['manana_fin'] ?? '')) ?>" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
            </div>

            <div>
                <label for="tarde_inicio" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-cloud-sun text-orange-500 mr-1"></i> Tarde: inicio
                </label>
                <input id="tarde_inicio" type="time" name="tarde_inicio" value="<?= escape((string) ($settings['tarde_inicio'] ?? '')) ?>" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
            </div>

            <div>
                <label for="tarde_fin" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;">
                    <i class="fa-solid fa-cloud-sun text-orange-500 mr-1"></i> Tarde: fin
                </label>
                <input id="tarde_fin" type="time" name="tarde_fin" value="<?= escape((string) ($settings['tarde_fin'] ?? '')) ?>" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
            </div>

            <div>
                <label for="faltas_limite" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;" title="Inasistencias consecutivas sin justificar que emiten alerta no punitiva a Dirección.">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600 mr-1"></i> Inasistencias consecutivas para alerta
                </label>
                <input id="faltas_limite" type="text" name="faltas_limite" value="<?= escape((string) ($settings['faltas_limite'] ?? '')) ?>" placeholder="3" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Dispara el seguimiento pedagógico y social sin penalizar al niño.</small>
            </div>

            <div>
                <label for="tarifa_hora" style="font-weight: 700; font-size: 0.88rem; color: var(--text); display: block; margin-bottom: 0.35rem;" title="Compensación horaria de apoyo al voluntariado para cálculo no fiscal.">
                    <i class="fa-solid fa-coins text-amber-600 mr-1"></i> Tarifa horaria general
                </label>
                <input id="tarifa_hora" type="text" name="tarifa_hora" value="<?= escape((string) ($settings['tarifa_hora'] ?? '')) ?>" placeholder="1500.00" style="width: 100%; padding: 0.6rem 0.85rem; border: 1.5px solid var(--border); border-radius: var(--radius); font-size: 0.92rem; background: var(--surface); color: var(--text);">
                <small style="color: var(--text-muted); font-size: 0.78rem; display: block; margin-top: 0.25rem;">Base de cálculo de la liquidación semanal del personal voluntario.</small>
            </div>
        </div>
    </div>

</div>

<button type="submit" class="btn btn-accent" style="padding: 0.75rem 2rem; font-size: 1rem; font-weight: 700; background-color: var(--accent); color: #ffffff; border: none; border-radius: var(--radius); cursor: pointer; transition: all 0.2s ease; box-shadow: var(--shadow-sm);">
    <i class="fa-solid fa-floppy-disk mr-1"></i> Guardar parámetros
</button>
</form>

<?php require dirname(__DIR__) . '/layout/footer.php'; ?>
