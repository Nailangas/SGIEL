const fs = require('node:fs');
const net = require('node:net');
const os = require('node:os');
const path = require('node:path');
const { execFileSync, spawn } = require('node:child_process');

const root = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(root, 'storage', 'playwright-browsers');
const { chromium, expect } = require('@playwright/test');

function resolvePhpBin() {
  if (process.env.PHP_BIN && fs.existsSync(process.env.PHP_BIN)) return process.env.PHP_BIN;
  const laragonPhp = 'C:\\laragon\\bin\\php\\php-8.3.36-Win32-vs16-x64\\php.exe';
  if (fs.existsSync(laragonPhp)) return laragonPhp;
  return 'php';
}

function getFreePort() {
  return new Promise((resolve, reject) => {
    const srv = net.createServer();
    srv.unref();
    srv.on('error', reject);
    srv.listen(0, '127.0.0.1', () => {
      const { port } = srv.address();
      srv.close(() => resolve(port));
    });
  });
}

function waitForPort(port, timeoutMs = 8000) {
  const start = Date.now();
  return new Promise((resolve, reject) => {
    const attempt = () => {
      const sock = net.createConnection({ host: '127.0.0.1', port });
      sock.once('connect', () => {
        sock.destroy();
        resolve();
      });
      sock.once('error', () => {
        sock.destroy();
        if (Date.now() - start > timeoutMs) {
          reject(new Error(`PHP server did not start on port ${port}`));
        } else {
          setTimeout(attempt, 60);
        }
      });
    };
    attempt();
  });
}

function seedIsolatedDb(phpBin, tmpDir) {
  const seedPhp = `
    $db = new PDO('sqlite:' . $argv[1] . '/fixture.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec("
      CREATE TABLE rol (id_rol INTEGER PRIMARY KEY, nombre_rol TEXT, descripcion TEXT);
      INSERT INTO rol VALUES (1, 'SuperAdmin', 'Directora'), (2, 'Personal Pedagogico', 'Auxiliar');
      CREATE TABLE usuario (id_usuario INTEGER PRIMARY KEY, id_rol INTEGER, activo INTEGER, password_hash TEXT, debe_cambiar_password INTEGER DEFAULT 0, username TEXT, email TEXT, token_recuperacion TEXT, expiracion_token TEXT, creado_en TEXT DEFAULT CURRENT_TIMESTAMP);
      CREATE TABLE personal_voluntario (id_voluntario INTEGER PRIMARY KEY, id_usuario INTEGER, dni TEXT, nombre TEXT, apellido TEXT, funcion_operativa TEXT, telefono_whatsapp TEXT, valor_hora REAL, pin_fichaje TEXT, activo INTEGER, fecha_nacimiento TEXT, fecha_ingreso TEXT, fecha_baja TEXT, estado TEXT DEFAULT 'Activo');
      CREATE TABLE auxiliar_sala (id_auxiliar INTEGER PRIMARY KEY, id_voluntario INTEGER, especialidad_pedagogica TEXT);
      CREATE TABLE parametro_sistema (id INTEGER PRIMARY KEY, version INTEGER DEFAULT 1, vacante_horas INTEGER DEFAULT 120, disponibilidad_horas INTEGER DEFAULT 12, manana_inicio TEXT DEFAULT '07:30', manana_fin TEXT DEFAULT '12:30', tarde_inicio TEXT DEFAULT '13:30', tarde_fin TEXT DEFAULT '17:30', faltas_limite INTEGER DEFAULT 3, tarifa_hora REAL DEFAULT 4000, alerta_seguro_dias INTEGER DEFAULT 15, comedor_corte_turno_hora TEXT DEFAULT '13:00', kiosco_token_dias INTEGER DEFAULT 30, ia_modelo TEXT DEFAULT 'llama3.1:8b', ia_timeout_segundos INTEGER DEFAULT 15, paginacion_filas INTEGER DEFAULT 20);
      INSERT INTO parametro_sistema (id) VALUES (1);
      CREATE TABLE parametro_operativo_extra (clave TEXT PRIMARY KEY, valor TEXT);
      CREATE TABLE dispositivo_fichaje (id_dispositivo INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, token_hash TEXT, vence_en INTEGER, revocado_en INTEGER);
      CREATE TABLE jornada (id_jornada INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas REAL, estado_jornada TEXT, justificacion_directora TEXT);
      CREATE TABLE liquidacion (id_liquidacion INTEGER PRIMARY KEY AUTOINCREMENT, id_voluntario INTEGER, fecha_desde TEXT, fecha_hasta TEXT, total_horas_liquidadas REAL, tarifa_hora_congelada REAL, ajuste_monto REAL DEFAULT 0, ajuste_concepto TEXT, monto_total REAL, ruta_recibo_pdf TEXT, fecha_emision TEXT DEFAULT CURRENT_TIMESTAMP);
      CREATE TABLE liquidacion_jornada (id_liquidacion INTEGER, id_jornada INTEGER, fecha TEXT, hora_entrada TEXT, hora_salida TEXT, horas_trabajadas REAL, estado_jornada TEXT, PRIMARY KEY (id_liquidacion, id_jornada));
      CREATE TABLE tutor_responsable (id_tutor INTEGER PRIMARY KEY, dni TEXT, nombre TEXT, apellido TEXT, telefono_whatsapp TEXT, parentesco TEXT, domicilio_barrio TEXT, domicilio TEXT, email TEXT, observaciones TEXT);
      CREATE TABLE infante (id_infante INTEGER PRIMARY KEY, id_tutor INTEGER, dni TEXT, nombre TEXT, apellido TEXT, fecha_nacimiento TEXT, estado_expediente TEXT DEFAULT 'Activo', fecha_alta TEXT, fecha_baja TEXT, motivo_baja TEXT, escuela_contra_turno TEXT, autorizados_retiro TEXT, observaciones_pedagogicas TEXT, estado TEXT DEFAULT 'Activo');
      CREATE TABLE espacio_formativo (id_espacio INTEGER PRIMARY KEY, nombre_espacio TEXT, descripcion TEXT, tipo_espacio TEXT, turno TEXT, dias_semana TEXT, horario_inicio TEXT, horario_fin TEXT, duracion_horas REAL, cupo_maximo INTEGER, cupo_disponible INTEGER, ratio_recomendado_auxiliar INTEGER DEFAULT 10, activo INTEGER DEFAULT 1);
      CREATE TABLE matricula (id_matricula INTEGER PRIMARY KEY, id_infante INTEGER, id_espacio INTEGER, estado_matricula TEXT, ciclo_lectivo INTEGER, fecha_alta TEXT, motivo_baja TEXT);
      CREATE TABLE asignacion_sala_turno (id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT, id_auxiliar INTEGER, id_espacio INTEGER, fecha_asignacion TEXT, turno TEXT, estado_cobertura TEXT, asignado_por_directora INTEGER);
      CREATE TABLE asignacion_habitual_sala (id_habitual INTEGER PRIMARY KEY AUTOINCREMENT, id_espacio INTEGER, turno TEXT, id_auxiliar INTEGER, actualizado_por INTEGER, actualizado_en TEXT DEFAULT CURRENT_TIMESTAMP);
      CREATE TABLE asignacion_custodia_version (id_version INTEGER PRIMARY KEY AUTOINCREMENT, id_asignacion INTEGER, version INTEGER, id_usuario INTEGER, origen_anterior TEXT, anterior TEXT, posterior TEXT, capturado_en TEXT);
      CREATE TABLE disponibilidad_auxiliar (id_disponibilidad INTEGER PRIMARY KEY AUTOINCREMENT, id_auxiliar INTEGER, dia_semana TEXT, turno TEXT, disponible INTEGER, actualizado_en TEXT DEFAULT CURRENT_TIMESTAMP);
      CREATE TABLE aviso_inasistencia (id_aviso INTEGER PRIMARY KEY AUTOINCREMENT, id_auxiliar INTEGER, fecha_ausencia TEXT, turno TEXT, tipo_novedad TEXT, motivo TEXT, observacion TEXT, estado TEXT DEFAULT 'Vigente', id_asignacion_original INTEGER, id_auxiliar_original INTEGER, id_alerta_cobertura INTEGER, actualizado_en TEXT DEFAULT CURRENT_TIMESTAMP);
      CREATE TABLE alerta_sistema (id_alerta INTEGER PRIMARY KEY AUTOINCREMENT, tipo_alerta TEXT, prioridad TEXT, mensaje TEXT, enlace_whatsapp_uri TEXT, leida INTEGER DEFAULT 0, fecha_creacion TEXT DEFAULT CURRENT_TIMESTAMP, id_infante_apto INTEGER, id_espacio_alerta INTEGER, fecha_alerta TEXT, turno_alerta TEXT, id_jornada INTEGER);
      CREATE TABLE asistencia_infante (id_asistencia INTEGER PRIMARY KEY AUTOINCREMENT, id_matricula INTEGER, fecha TEXT, estado_presentismo TEXT, hora_registro TEXT, id_asignacion_custodia INTEGER);
      CREATE TABLE asistencia_evento (id_evento INTEGER PRIMARY KEY AUTOINCREMENT, id_asistencia INTEGER, id_usuario INTEGER, fecha TEXT, hora_registro TEXT, estado_presentismo TEXT, id_asignacion INTEGER, id_auxiliar INTEGER, id_espacio INTEGER, fecha_asignacion TEXT, turno TEXT, estado_cobertura TEXT);
      CREATE TABLE retiro_infante (id_retiro INTEGER PRIMARY KEY AUTOINCREMENT, id_asistencia INTEGER, id_asignacion INTEGER, id_usuario INTEGER, registrado_en TEXT, activo INTEGER DEFAULT 1);
      CREATE TABLE retiro_evento (id_evento INTEGER PRIMARY KEY AUTOINCREMENT, id_retiro INTEGER, id_usuario INTEGER, tipo TEXT, registrado_en TEXT, motivo TEXT);
      CREATE TABLE orden_comedor (id_orden INTEGER PRIMARY KEY AUTOINCREMENT, fecha TEXT, turno TEXT, total_presentes INTEGER, raciones_estandar INTEGER, raciones_especiales_alergia INTEGER, detalle_alertas_nominales TEXT, generado_en TEXT DEFAULT CURRENT_TIMESTAMP);
      CREATE TABLE ficha_medica (id_ficha INTEGER PRIMARY KEY, id_infante INTEGER, grupo_sanguineo TEXT, factor_rh TEXT, peso_kg REAL, talla_cm REAL, derivacion_caps23 INTEGER DEFAULT 0, seguimiento_escuela45 TEXT, ultima_actualizacion TEXT, obs_psicopedagogica_confidencial TEXT, derivacion TEXT);
      CREATE TABLE alergia_infante (id_alergia INTEGER PRIMARY KEY, id_ficha INTEGER, alergeno TEXT, menu_sustituto_indicado TEXT, severidad TEXT, activa INTEGER DEFAULT 1, protocolo_emergencia TEXT, menu_sustituto_obligatorio TEXT, gravedad TEXT);
      CREATE TABLE vacuna_infante (id_vacuna INTEGER PRIMARY KEY, id_ficha INTEGER, nombre_vacuna TEXT, dosis TEXT, estado_vacunacion TEXT, fecha_aplicacion TEXT, lote TEXT, centro_salud_efector TEXT, id_alerta_pendiente INTEGER);
      CREATE TABLE apto_fisico (id_apto INTEGER PRIMARY KEY, id_ficha INTEGER, profesional_firmante TEXT, matricula_profesional TEXT, fecha_emision TEXT, fecha_vencimiento TEXT, observaciones TEXT, resultado TEXT, medico_firmante TEXT);
      CREATE TABLE estudio_cardiograma (id_cardiograma INTEGER PRIMARY KEY, id_ficha INTEGER, fecha_estudio TEXT, cardiologo_firmante TEXT, matricula_profesional TEXT, resultado_diagnostico TEXT, indicaciones_cuidado TEXT, resultado TEXT, medico_cardiologo TEXT);
      CREATE VIEW certificado_apto_fisico AS SELECT id_apto AS id_certificado, id_ficha, fecha_emision, fecha_vencimiento, resultado, medico_firmante FROM apto_fisico;
      CREATE TABLE poliza_seguro (id_poliza INTEGER PRIMARY KEY, numero_poliza TEXT, compania_aseguradora TEXT, tipo_cobertura TEXT, fecha_vigencia_desde TEXT, fecha_vencimiento TEXT, estado_poliza TEXT);
      CREATE TABLE poliza_seguro_version (id_version INTEGER PRIMARY KEY AUTOINCREMENT, id_poliza INTEGER, version INTEGER, id_usuario INTEGER, operacion TEXT, origen_anterior TEXT, anterior TEXT, posterior TEXT, capturado_en TEXT);
      CREATE TABLE insurance_policy_attachment (id INTEGER PRIMARY KEY AUTOINCREMENT, policy_id INTEGER, actor_id INTEGER, filename TEXT, mime TEXT, payload BLOB, created_at TEXT);
      CREATE TABLE insurance_incident (id INTEGER PRIMARY KEY AUTOINCREMENT, policy_id INTEGER, actor_id INTEGER, event_date TEXT, known_date TEXT, kind TEXT, title TEXT, description TEXT, status TEXT DEFAULT 'Registrada', claim_reference TEXT, notification_date TEXT);
      CREATE TABLE lista_espera (id_espera INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_espacio_solicitado INTEGER, estado_espera TEXT, fecha_hora_inscripcion TEXT, fecha_hora_notificacion TEXT, fecha_hora_vencimiento TEXT, token_confirmacion_tutor TEXT);
      CREATE TABLE observacion_pedagogica (id_observacion INTEGER PRIMARY KEY AUTOINCREMENT, id_infante INTEGER, id_usuario INTEGER, observacion TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);
      CREATE TABLE memoria_anual_ia (id_memoria INTEGER PRIMARY KEY AUTOINCREMENT, anio_ejercicio INTEGER, tipo_plantilla TEXT DEFAULT 'memoria_anual_dgpjrp', periodo_mes INTEGER DEFAULT 0, periodo_etiqueta TEXT, prompt_metricas_anonimas TEXT, notas_crudas TEXT, incluir_ddjj_polizas INTEGER DEFAULT 1, incluir_cuadros_estadisticos INTEGER DEFAULT 0, datos_complementarios_json TEXT, generado_fallback INTEGER DEFAULT 0, borrador_generado_ollama TEXT, texto_final_editado TEXT, estado_documento TEXT, declaracion_revision_humana INTEGER DEFAULT 0, aprobado_por_directora INTEGER, fecha_hora_aprobacion TEXT, ruta_memoria_pdf TEXT, fecha_hora_descarte TEXT, descartado_por_directora INTEGER, motivo_descarte TEXT);
      CREATE TABLE annual_report_reopenings (id INTEGER PRIMARY KEY AUTOINCREMENT, report_id INTEGER, year INTEGER, version INTEGER, report_json TEXT, reason TEXT, actor_id INTEGER, reopened_at TEXT);
      CREATE TABLE report_attachment (id INTEGER PRIMARY KEY AUTOINCREMENT, report_id INTEGER, epoch INTEGER DEFAULT 0, actor_id INTEGER, filename TEXT, mime TEXT, payload BLOB, created_at TEXT);
      CREATE TABLE report_attachment_selection (report_id INTEGER, epoch INTEGER, attachment_id INTEGER, PRIMARY KEY (report_id, epoch, attachment_id));
      CREATE TABLE report_evidence (report_id INTEGER, epoch INTEGER DEFAULT 0, attachment_id INTEGER, PRIMARY KEY (report_id, epoch, attachment_id));
      CREATE TABLE report_incident_selection (report_id INTEGER, epoch INTEGER, incident_id INTEGER, selection_order INTEGER, institutional_summary TEXT, PRIMARY KEY (report_id, epoch, incident_id));
      CREATE TABLE log_auditoria (id_log INTEGER PRIMARY KEY AUTOINCREMENT, id_usuario INTEGER, accion TEXT, tabla_afectada TEXT, id_registro_afectado INTEGER, detalle_cambio TEXT, ip_origen TEXT, fecha_hora TEXT DEFAULT CURRENT_TIMESTAMP);
    ");
    $hash = password_hash('E2e-Browser-Pass-2026!', PASSWORD_BCRYPT);
    $pin = password_hash('1234', PASSWORD_BCRYPT);
    $db->prepare('INSERT INTO usuario (id_usuario, id_rol, activo, password_hash, debe_cambiar_password, username, email) VALUES (1, 1, 1, ?, 0, ?, ?)')->execute([$hash, 'e2e_directora', 'dir@sgiel.local']);
    $db->prepare('INSERT INTO personal_voluntario (id_voluntario, id_usuario, dni, nombre, apellido, funcion_operativa, telefono_whatsapp, valor_hora, pin_fichaje, activo, fecha_nacimiento, fecha_ingreso, estado) VALUES (1, 1, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)')->execute(['91000001', 'VOLUNTARIO 1', 'Prueba', 'Directora', '5493764910001', 4200, $pin, '1990-01-01', '2025-01-01', 'Activo']);
    $db->exec("INSERT INTO espacio_formativo (id_espacio, nombre_espacio, tipo_espacio, turno, cupo_maximo, cupo_disponible, ratio_recomendado_auxiliar, activo) VALUES (1, 'SALA DE PRUEBA 1', 'Salita Maternal', 'Manana', 10, 9, 5, 1)");
    $db->exec("INSERT INTO tutor_responsable (id_tutor, dni, nombre, apellido, telefono_whatsapp, parentesco, domicilio_barrio) VALUES (1, '92000001', 'TUTOR 1', 'Prueba', '5493764920001', 'Madre', 'Barrio A-4')");
    $db->exec("INSERT INTO infante (id_infante, id_tutor, dni, nombre, apellido, fecha_nacimiento, estado_expediente, fecha_alta) VALUES (1, 1, '93000001', 'INFANTE 1', 'Prueba', '2023-03-10', 'Activo', '2026-03-01')");
    $db->exec("INSERT INTO matricula (id_matricula, id_infante, id_espacio, estado_matricula, ciclo_lectivo, fecha_alta) VALUES (1, 1, 1, 'Vigente', 2026, '2026-03-01')");
    $db->exec("INSERT INTO poliza_seguro (id_poliza, numero_poliza, compania_aseguradora, tipo_cobertura, fecha_vigencia_desde, fecha_vencimiento, estado_poliza) VALUES (1, 'POL-PRUEBA-001', 'Aseguradora 1', 'Edilicio EBY', '2026-01-01', '2027-01-01', 'Vigente')");
    $db->exec("INSERT INTO insurance_incident (id, policy_id, actor_id, event_date, kind, title, description, status) VALUES (1, 1, 1, '2026-12-01', 'incidente', 'INCIDENCIA DE PRUEBA 1', 'Detalle de prueba', 'Registrada')");
    $db->exec("INSERT INTO alerta_sistema (id_alerta, tipo_alerta, prioridad, mensaje, leida) VALUES (1, 'Vencimiento Seguro EBY', 'Critica', 'INCIDENCIA DE PRUEBA 1: Alerta', 0)");
    $db->exec("INSERT INTO memoria_anual_ia (id_memoria, anio_ejercicio, tipo_plantilla, periodo_mes, prompt_metricas_anonimas, borrador_generado_ollama, texto_final_editado, estado_documento, declaracion_revision_humana) VALUES (1, 2026, 'memoria_anual_dgpjrp', 0, 'Metricas', 'REPORTE DE PRUEBA 1', 'REPORTE DE PRUEBA 1', 'Borrador Preliminar', 0)");
  `;
  execFileSync(phpBin, ['-r', seedPhp, tmpDir], { stdio: 'pipe' });
}

(async () => {
  const phpBin = resolvePhpBin();
  const tmpDir = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-e2e-browser-'));
  let server = null;
  let browser = null;

  try {
    seedIsolatedDb(phpBin, tmpDir);
    const port = await getFreePort();
    const base = `http://127.0.0.1:${port}`;
    const router = path.join(root, 'tests', 'fixtures', 'urgent-defense-http.php');

    server = spawn(phpBin, ['-S', `127.0.0.1:${port}`, '-t', root, router], {
      cwd: root,
      env: { ...process.env, URGENT_HTTP_DIR: tmpDir },
      stdio: ['ignore', 'pipe', 'pipe'],
    });
    await waitForPort(port);

    browser = await chromium.launch();
    const context = await browser.newContext({ viewport: { width: 1366, height: 850 } });
    const page = await context.newPage();
    const pageErrors = [];
    page.on('pageerror', err => pageErrors.push(err.message));

    // 1. Login real en navegador
    await page.goto(`${base}/login`, { waitUntil: 'domcontentloaded' });
    await page.fill('input[name="username"]', 'e2e_directora');
    await page.fill('input[name="password"]', 'E2e-Browser-Pass-2026!');
    await Promise.all([
      page.waitForURL(`${base}/`),
      page.click('button[type="submit"]'),
    ]);

    // 2. Recorrido autenticado por los módulos principales del sistema
    const routes = [
      '/',
      '/personal',
      '/personal/alta',
      '/asignaciones',
      '/jornadas/inconclusas',
      '/liquidacion',
      '/salas',
      '/tutores/alta',
      '/infantes',
      '/infantes/espera',
      '/asistencia',
      '/comedor',
      '/seguros',
      '/seguros/incidencias?id=1',
      '/alertas',
      '/secretario-redactor',
      '/configuracion',
      '/auditoria',
    ];

    for (const route of routes) {
      const resp = await page.goto(`${base}${route}`, { waitUntil: 'domcontentloaded' });
      expect(resp.status(), `HTTP 200 en ${route}`).toBe(200);
      const bodyText = await page.evaluate(() => document.body ? document.body.innerText : '');
      expect(bodyText.length, `Contenido no vacío en ${route}`).toBeGreaterThan(20);
      expect(bodyText, `Sin Fatal Error en ${route}`).not.toMatch(/Fatal error|Uncaught|Parse error/i);
      console.log(`PASS [Chromium 200] ${route}`);
    }

    // 3. Validación rápida de Modo Oscuro en Secretario Redactor e Incidencias
    await page.evaluate(() => {
      localStorage.setItem('sgiel-theme', 'dark');
      document.documentElement.classList.add('dark');
      document.documentElement.setAttribute('data-theme', 'dark');
      document.body.classList.add('dark-mode');
    });
    for (const darkRoute of ['/secretario-redactor', '/seguros/incidencias?id=1']) {
      const resp = await page.goto(`${base}${darkRoute}`, { waitUntil: 'domcontentloaded' });
      expect(resp.status(), `Dark mode HTTP 200 en ${darkRoute}`).toBe(200);
      console.log(`PASS [Chromium Dark Mode] ${darkRoute}`);
    }

    expect(pageErrors, 'Cero errores JS no capturados en navegador').toEqual([]);
    console.log(`OK: E2E Browser Walkthrough completado (${routes.length} rutas + Dark Mode) sin errores.`);
  } finally {
    if (browser) await browser.close().catch(() => {});
    if (server) server.kill();
    fs.rmSync(tmpDir, { recursive: true, force: true });
  }
})().catch(err => {
  console.error(err);
  process.exitCode = 1;
});
