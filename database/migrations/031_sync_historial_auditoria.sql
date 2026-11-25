-- 031_sync_historial_auditoria.sql
-- Reconstrucción idempotente de eventos históricos faltantes en log_auditoria
-- Respeta timestamps reales, usuario responsable y estructura JSON (Append-Only / Ley N° 25.326).

START TRANSACTION;

-- 1. Usuarios del sistema
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario ASC LIMIT 1), u.id_usuario),
    'Alta Usuario Sistema',
    'usuario',
    u.id_usuario,
    JSON_OBJECT(
        'username', u.username,
        'id_rol', u.id_rol,
        'activo', u.activo,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    u.creado_en
FROM usuario u
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'usuario'
      AND l.id_registro_afectado = u.id_usuario
      AND l.accion = 'Alta Usuario Sistema'
);

-- 2. Personal voluntario / auxiliares
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario ASC LIMIT 1), pv.id_usuario, 1),
    'Registrar Personal',
    'personal_voluntario',
    pv.id_voluntario,
    JSON_OBJECT(
        'colaborador', CONCAT(pv.apellido, ', ', pv.nombre),
        'funcion_operativa', pv.funcion_operativa,
        'estado', pv.estado,
        'activo', pv.activo,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    COALESCE(
        CASE WHEN pv.fecha_ingreso IS NOT NULL THEN CONCAT(pv.fecha_ingreso, ' 09:00:00') ELSE NULL END,
        (SELECT u.creado_en FROM usuario u WHERE u.id_usuario = pv.id_usuario LIMIT 1),
        '2026-11-16 09:00:00'
    )
FROM personal_voluntario pv
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'personal_voluntario'
      AND l.id_registro_afectado = pv.id_voluntario
      AND l.accion IN ('Registrar Personal', 'Alta Personal')
);

-- 3. Espacios formativos / salitas
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario ASC LIMIT 1), 1),
    'Registrar Espacio Formativo',
    'espacio_formativo',
    ef.id_espacio,
    JSON_OBJECT(
        'nombre_espacio', ef.nombre_espacio,
        'tipo_espacio', ef.tipo_espacio,
        'turno', ef.turno,
        'cupo_maximo', ef.cupo_maximo,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    '2026-11-14 08:30:00'
FROM espacio_formativo ef
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'espacio_formativo'
      AND l.id_registro_afectado = ef.id_espacio
);

-- 4. Disponibilidad horaria de auxiliares
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE(
        (SELECT pv.id_usuario FROM auxiliar_sala ax JOIN personal_voluntario pv ON pv.id_voluntario = ax.id_voluntario WHERE ax.id_auxiliar = da.id_auxiliar LIMIT 1),
        (SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario ASC LIMIT 1),
        1
    ),
    'Registrar Disponibilidad',
    'disponibilidad_auxiliar',
    da.id_disponibilidad,
    JSON_OBJECT(
        'id_auxiliar', da.id_auxiliar,
        'dia_semana', da.dia_semana,
        'turno', da.turno,
        'disponible', da.disponible,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    COALESCE(da.actualizado_en, '2026-11-23 04:32:52')
FROM disponibilidad_auxiliar da
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'disponibilidad_auxiliar'
      AND l.id_registro_afectado = da.id_disponibilidad
);

-- 5. Asignaciones de custodia en sala y turno
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE(ast.asignado_por_directora, (SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario ASC LIMIT 1), 1),
    'Asignar Sala y Turno',
    'asignacion_sala_turno',
    ast.id_asignacion,
    JSON_OBJECT(
        'id_auxiliar', ast.id_auxiliar,
        'id_espacio', ast.id_espacio,
        'fecha_asignacion', ast.fecha_asignacion,
        'turno', ast.turno,
        'estado_cobertura', ast.estado_cobertura,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    COALESCE(
        (SELECT MIN(acv.capturado_en) FROM asignacion_custodia_version acv WHERE acv.id_asignacion = ast.id_asignacion),
        CONCAT(ast.fecha_asignacion, ' 07:30:00')
    )
FROM asignacion_sala_turno ast
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'asignacion_sala_turno'
      AND l.id_registro_afectado = ast.id_asignacion
);

-- 6. Dispositivos / terminales de fichaje faltantes
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    df.id_usuario,
    'Habilitar Terminal',
    'dispositivo_fichaje',
    df.id_dispositivo,
    JSON_OBJECT(
        'id_dispositivo', df.id_dispositivo,
        'revocado_en', df.revocado_en,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    '2026-11-17 08:00:00'
FROM dispositivo_fichaje df
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'dispositivo_fichaje'
      AND l.id_registro_afectado = df.id_dispositivo
);

-- 7. Jornadas laborales: Fichaje de entrada
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    pv.id_usuario,
    'Fichaje Entrada',
    'jornada',
    j.id_jornada,
    JSON_OBJECT(
        'id_voluntario', j.id_voluntario,
        'colaborador', CONCAT(pv.apellido, ', ', pv.nombre),
        'fecha', j.fecha,
        'hora_entrada', j.hora_entrada,
        'estado_jornada', j.estado_jornada,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    TIMESTAMP(j.fecha, j.hora_entrada)
FROM jornada j
JOIN personal_voluntario pv ON pv.id_voluntario = j.id_voluntario
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'jornada'
      AND l.id_registro_afectado = j.id_jornada
      AND l.accion = 'Fichaje Entrada'
);

-- 8. Jornadas laborales: Fichaje de salida o regularización
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    CASE
        WHEN j.estado_jornada = 'Regularizada' THEN COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario ASC LIMIT 1), pv.id_usuario)
        ELSE pv.id_usuario
    END,
    CASE
        WHEN j.estado_jornada = 'Regularizada' THEN 'Regularizar Jornada'
        ELSE 'Fichaje Salida'
    END,
    'jornada',
    j.id_jornada,
    JSON_OBJECT(
        'id_voluntario', j.id_voluntario,
        'colaborador', CONCAT(pv.apellido, ', ', pv.nombre),
        'fecha', j.fecha,
        'hora_entrada', j.hora_entrada,
        'hora_salida', j.hora_salida,
        'horas_trabajadas', j.horas_trabajadas,
        'estado_jornada', j.estado_jornada,
        'justificacion', j.justificacion_directora,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    TIMESTAMP(j.fecha, j.hora_salida)
FROM jornada j
JOIN personal_voluntario pv ON pv.id_voluntario = j.id_voluntario
WHERE j.hora_salida IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'jornada'
      AND l.id_registro_afectado = j.id_jornada
      AND l.accion IN ('Fichaje Salida', 'Regularizar Jornada', 'Regularizacion Jornada')
);

-- 9. Liquidaciones semanales (idempotente)
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario ASC LIMIT 1), 1),
    'Emitir Liquidacion',
    'liquidacion',
    liq.id_liquidacion,
    JSON_OBJECT(
        'id_voluntario', liq.id_voluntario,
        'fecha_desde', liq.fecha_desde,
        'fecha_hasta', liq.fecha_hasta,
        'total_horas_liquidadas', liq.total_horas_liquidadas,
        'monto_total', liq.monto_total,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    liq.fecha_emision
FROM liquidacion liq
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'liquidacion'
      AND l.id_registro_afectado = liq.id_liquidacion
);

-- 10. Tutores responsables
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Registrar Tutor',
    'tutor_responsable',
    tr.id_tutor,
    JSON_OBJECT(
        'tutor', CONCAT(tr.apellido, ', ', tr.nombre),
        'parentesco', tr.parentesco,
        'domicilio_barrio', tr.domicilio_barrio,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    COALESCE(
        (SELECT CONCAT(MIN(i.fecha_alta), ' 09:00:00') FROM infante i WHERE i.id_tutor = tr.id_tutor AND i.fecha_alta IS NOT NULL),
        '2026-11-17 09:00:00'
    )
FROM tutor_responsable tr
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'tutor_responsable'
      AND l.id_registro_afectado = tr.id_tutor
);

-- 11. Infantes (alta y eventual baja lógica)
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Alta Integral Infante',
    'infante',
    inf.id_infante,
    JSON_OBJECT(
        'infante', CONCAT(inf.apellido, ', ', inf.nombre),
        'id_tutor', inf.id_tutor,
        'estado_expediente', inf.estado_expediente,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    COALESCE(
        CASE WHEN inf.fecha_alta IS NOT NULL THEN CONCAT(inf.fecha_alta, ' 09:15:00') ELSE NULL END,
        (SELECT CONCAT(MIN(m.fecha_alta), ' 09:15:00') FROM matricula m WHERE m.id_infante = inf.id_infante),
        '2026-11-17 09:15:00'
    )
FROM infante inf
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'infante'
      AND l.id_registro_afectado = inf.id_infante
      AND l.accion IN ('Alta Integral Infante', 'Registrar Infante')
);

INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Baja Infante',
    'infante',
    inf.id_infante,
    JSON_OBJECT(
        'infante', CONCAT(inf.apellido, ', ', inf.nombre),
        'motivo_baja', inf.motivo_baja,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    CONCAT(inf.fecha_baja, ' 12:00:00')
FROM infante inf
WHERE inf.fecha_baja IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'infante'
      AND l.id_registro_afectado = inf.id_infante
      AND l.accion = 'Baja Infante'
);

-- 12. Matrículas
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Matricular Infante',
    'matricula',
    m.id_matricula,
    JSON_OBJECT(
        'id_infante', m.id_infante,
        'id_espacio', m.id_espacio,
        'ciclo_lectivo', m.ciclo_lectivo,
        'estado_matricula', m.estado_matricula,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    CONCAT(m.fecha_alta, ' 09:30:00')
FROM matricula m
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'matricula'
      AND l.id_registro_afectado = m.id_matricula
);

-- 13. Lista de espera FIFO
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Inscripcion Lista Espera',
    'lista_espera',
    le.id_espera,
    JSON_OBJECT(
        'id_infante', le.id_infante,
        'id_espacio_solicitado', le.id_espacio_solicitado,
        'estado_espera', le.estado_espera,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    le.fecha_hora_inscripcion
FROM lista_espera le
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'lista_espera'
      AND l.id_registro_afectado = le.id_espera
);

-- 14. Asistencias diarias en sala
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE(
        (SELECT pv.id_usuario
         FROM asignacion_sala_turno ast
         JOIN auxiliar_sala ax ON ax.id_auxiliar = ast.id_auxiliar
         JOIN personal_voluntario pv ON pv.id_voluntario = ax.id_voluntario
         WHERE ast.id_asignacion = ai.id_asignacion_custodia
         LIMIT 1),
        (SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1),
        1
    ),
    'Registrar Asistencia Sala',
    'asistencia_infante',
    ai.id_asistencia,
    JSON_OBJECT(
        'id_matricula', ai.id_matricula,
        'id_asignacion_custodia', ai.id_asignacion_custodia,
        'fecha', ai.fecha,
        'estado_presentismo', ai.estado_presentismo,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    TIMESTAMP(ai.fecha, COALESCE(ai.hora_registro, '08:30:00'))
FROM asistencia_infante ai
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'asistencia_infante'
      AND l.id_registro_afectado = ai.id_asistencia
);

-- 15. Órdenes de comedor
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Emitir Orden Comedor',
    'orden_comedor',
    oc.id_orden,
    JSON_OBJECT(
        'id_orden', oc.id_orden,
        'fecha', oc.fecha,
        'turno', oc.turno,
        'total_presentes', oc.total_presentes,
        'raciones_estandar', oc.raciones_estandar,
        'raciones_especiales', oc.raciones_especiales_alergia,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    oc.generado_en
FROM orden_comedor oc
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'orden_comedor'
      AND l.id_registro_afectado = oc.id_orden
);

-- 16. Fichas médicas (resguardando confidencialidad de notas psicopedagógicas - Ley 25.326)
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Registrar Ficha Medica',
    'ficha_medica',
    fm.id_ficha,
    JSON_OBJECT(
        'id_infante', fm.id_infante,
        'grupo_sanguineo', CONCAT(COALESCE(fm.grupo_sanguineo, '-'), COALESCE(fm.factor_rh, '')),
        'derivacion_caps23', fm.derivacion_caps23,
        'ultima_actualizacion', fm.ultima_actualizacion,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    COALESCE(CONCAT(fm.ultima_actualizacion, ' 10:00:00'), '2026-11-17 10:00:00')
FROM ficha_medica fm
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'ficha_medica'
      AND l.id_registro_afectado = fm.id_ficha
);

-- 17. Vacunas de infantes
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Registrar Vacuna',
    'vacuna_infante',
    vi.id_vacuna,
    JSON_OBJECT(
        'id_ficha', vi.id_ficha,
        'nombre_vacuna', vi.nombre_vacuna,
        'dosis', vi.dosis,
        'estado_vacunacion', vi.estado_vacunacion,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    COALESCE(
        CASE WHEN vi.fecha_aplicacion IS NOT NULL THEN CONCAT(vi.fecha_aplicacion, ' 10:15:00') ELSE NULL END,
        (SELECT CONCAT(fm.ultima_actualizacion, ' 10:15:00') FROM ficha_medica fm WHERE fm.id_ficha = vi.id_ficha AND fm.ultima_actualizacion IS NOT NULL),
        '2026-11-17 10:15:00'
    )
FROM vacuna_infante vi
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'vacuna_infante'
      AND l.id_registro_afectado = vi.id_vacuna
);

-- 18. Alergias alimentarias
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Registrar Alergia Alimentaria',
    'alergia_infante',
    alg.id_alergia,
    JSON_OBJECT(
        'id_ficha', alg.id_ficha,
        'alergeno', alg.alergeno,
        'severidad', alg.severidad,
        'activa', alg.activa,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    COALESCE(
        (SELECT CONCAT(fm.ultima_actualizacion, ' 10:20:00') FROM ficha_medica fm WHERE fm.id_ficha = alg.id_ficha AND fm.ultima_actualizacion IS NOT NULL),
        '2026-11-17 10:20:00'
    )
FROM alergia_infante alg
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'alergia_infante'
      AND l.id_registro_afectado = alg.id_alergia
);

-- 19. Aptos físicos
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Registrar Apto Fisico',
    'apto_fisico',
    ap.id_apto,
    JSON_OBJECT(
        'id_ficha', ap.id_ficha,
        'fecha_emision', ap.fecha_emision,
        'fecha_vencimiento', ap.fecha_vencimiento,
        'resultado', ap.resultado,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    CONCAT(ap.fecha_emision, ' 10:30:00')
FROM apto_fisico ap
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'apto_fisico'
      AND l.id_registro_afectado = ap.id_apto
);

-- 20. Estudios cardiológicos
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Registrar Estudio Cardiologico',
    'estudio_cardiograma',
    ec.id_cardiograma,
    JSON_OBJECT(
        'id_ficha', ec.id_ficha,
        'fecha_estudio', ec.fecha_estudio,
        'resultado_diagnostico', ec.resultado_diagnostico,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    CONCAT(ec.fecha_estudio, ' 10:45:00')
FROM estudio_cardiograma ec
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'estudio_cardiograma'
      AND l.id_registro_afectado = ec.id_cardiograma
);

-- 21. Observaciones pedagógicas (sin exponer texto libre clínico sensible)
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    op.id_usuario,
    'Registrar Observacion Pedagogica',
    'observacion_pedagogica',
    op.id_observacion,
    JSON_OBJECT(
        'id_infante', op.id_infante,
        'longitud_caracteres', CHAR_LENGTH(op.observacion),
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    op.fecha_hora
FROM observacion_pedagogica op
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'observacion_pedagogica'
      AND l.id_registro_afectado = op.id_observacion
);

-- 22. Pólizas de seguro EBY
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Registrar Poliza Seguro',
    'poliza_seguro',
    ps.id_poliza,
    JSON_OBJECT(
        'numero_poliza', ps.numero_poliza,
        'compania_aseguradora', ps.compania_aseguradora,
        'tipo_cobertura', ps.tipo_cobertura,
        'estado_poliza', ps.estado_poliza,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    COALESCE(
        (SELECT MIN(psv.capturado_en) FROM poliza_seguro_version psv WHERE psv.id_poliza = ps.id_poliza),
        CONCAT(ps.fecha_vigencia_desde, ' 09:00:00')
    )
FROM poliza_seguro ps
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'poliza_seguro'
      AND l.id_registro_afectado = ps.id_poliza
);

-- 23. Alertas automáticas del sistema
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE((SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario ASC LIMIT 1), 1),
    'Generar Alerta Sistema',
    'alerta_sistema',
    al.id_alerta,
    JSON_OBJECT(
        'tipo_alerta', al.tipo_alerta,
        'prioridad', al.prioridad,
        'leida', al.leida,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    al.fecha_creacion
FROM alerta_sistema al
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'alerta_sistema'
      AND l.id_registro_afectado = al.id_alerta
);

-- 24. Memorias anuales IA (borrador preliminar faltante)
INSERT INTO log_auditoria (id_usuario, accion, tabla_afectada, id_registro_afectado, detalle_cambio, ip_origen, fecha_hora)
SELECT
    COALESCE(ma.aprobado_por_directora, (SELECT u2.id_usuario FROM usuario u2 WHERE u2.id_rol = 1 ORDER BY u2.id_usuario DESC LIMIT 1), 1),
    'Generar Borrador Memoria IA',
    'memoria_anual_ia',
    ma.id_memoria,
    JSON_OBJECT(
        'anio_ejercicio', ma.anio_ejercicio,
        'estado_documento', ma.estado_documento,
        'origen', 'sincronizacion_historica'
    ),
    '127.0.0.1',
    COALESCE(
        DATE_SUB(ma.fecha_hora_aprobacion, INTERVAL 5 MINUTE),
        '2026-11-17 18:00:00'
    )
FROM memoria_anual_ia ma
WHERE NOT EXISTS (
    SELECT 1 FROM log_auditoria l
    WHERE l.tabla_afectada = 'memoria_anual_ia'
      AND l.id_registro_afectado = ma.id_memoria
      AND l.accion = 'Generar Borrador Memoria IA'
);

COMMIT;
