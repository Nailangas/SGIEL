-- ============================================================================
-- S.G.I.E.L. — Script de Demostración Técnica en Vivo (Fase 6: Defensa)
-- Propósito: Exhibir ante el tribunal evaluador la integridad referencial 3FN,
--            reglas de dominio, triggers de inmutabilidad y consultas de negocio.
-- Nota: Ejecutar en base de datos de prueba/demostración (NO en producción).
-- ============================================================================

USE `sgiel`;

-- ----------------------------------------------------------------------------
-- 1. DEMO: Parametrización Dinámica y Control Optimista CAS (CU-04)
-- Muestra los umbrales vivos del sistema y su columna de versión CAS.
-- ----------------------------------------------------------------------------
SELECT
    id,
    version,
    vacante_horas,
    alerta_seguro_dias,
    faltas_limite,
    comedor_corte_turno_hora,
    ia_modelo,
    ia_timeout_segundos,
    paginacion_filas
FROM parametro_sistema
WHERE id = 1;

-- ----------------------------------------------------------------------------
-- 2. DEMO: Expediente Clínico 3FN + Vista Derivada (CU-31..CU-35)
-- Muestra cómo se articulan las 5 entidades clínicas sin redundancia.
-- ----------------------------------------------------------------------------
SELECT
    i.id_infante,
    CONCAT(i.apellido, ', ', i.nombre) AS infante,
    fm.grupo_sanguineo,
    fm.factor_rh,
    (SELECT COUNT(*) FROM vacuna_infante v WHERE v.id_ficha = fm.id_ficha) AS total_vacunas,
    (SELECT COUNT(*) FROM alergia_infante a WHERE a.id_ficha = fm.id_ficha AND a.activa = 1) AS alergias_activas,
    (SELECT MAX(caf.fecha_vencimiento) FROM certificado_apto_fisico caf WHERE caf.id_ficha = fm.id_ficha) AS ultimo_apto_vence,
    (SELECT COUNT(*) FROM estudio_cardiograma ec WHERE ec.id_ficha = fm.id_ficha) AS total_cardiogramas
FROM infante i
LEFT JOIN ficha_medica fm ON fm.id_infante = i.id_infante
WHERE i.estado_expediente = 'Activo'
LIMIT 10;

-- ----------------------------------------------------------------------------
-- 3. DEMO: Cadena de Custodia Ex-Ante y Trazabilidad de Asistencia (CU-12 / CU-29 / CU-30)
-- Verifica quién tuvo a cargo a cada infante y qué evento inmutable lo respalda.
-- ----------------------------------------------------------------------------
SELECT
    ae.fecha,
    ae.turno,
    ef.nombre_espacio,
    CONCAT(pv.apellido, ', ', pv.nombre) AS auxiliar_custodio,
    CONCAT(i.apellido, ', ', i.nombre) AS infante,
    ai.estado_presentismo,
    ae.estado_cobertura
FROM asistencia_evento ae
JOIN asistencia_infante ai ON ai.id_asistencia = ae.id_asistencia
JOIN matricula m ON m.id_matricula = ai.id_matricula
JOIN infante i ON i.id_infante = m.id_infante
JOIN espacio_formativo ef ON ef.id_espacio = ae.id_espacio
JOIN auxiliar_sala aux ON aux.id_auxiliar = ae.id_auxiliar
JOIN personal_voluntario pv ON pv.id_voluntario = aux.id_voluntario
ORDER BY ae.fecha DESC, ae.id_evento DESC
LIMIT 15;

-- ----------------------------------------------------------------------------
-- 4. DEMO: Tablero de Comedor con Descuento de Retiros Anticipados (CU-36 / CU-52)
-- Contabiliza presentes del día excluyendo retiros activos y cruzando alergias.
-- ----------------------------------------------------------------------------
SELECT
    ef.nombre_espacio,
    COUNT(ai.id_asistencia) AS presentes_totales,
    SUM(CASE WHEN ri.id_retiro IS NOT NULL THEN 1 ELSE 0 END) AS retiros_anticipados,
    SUM(CASE WHEN ri.id_retiro IS NULL THEN 1 ELSE 0 END) AS comensales_efectivos,
    SUM(CASE WHEN ri.id_retiro IS NULL AND EXISTS (
        SELECT 1 FROM ficha_medica fm
        JOIN alergia_infante al ON al.id_ficha = fm.id_ficha AND al.activa = 1
        WHERE fm.id_infante = m.id_infante
    ) THEN 1 ELSE 0 END) AS raciones_especiales_alergia
FROM asistencia_infante ai
JOIN matricula m ON m.id_matricula = ai.id_matricula
JOIN espacio_formativo ef ON ef.id_espacio = m.id_espacio
LEFT JOIN retiro_infante ri ON ri.id_asistencia = ai.id_asistencia AND ri.activo = 1
WHERE ai.fecha = CURDATE()
  AND ai.estado_presentismo = 'Presente'
GROUP BY ef.id_espacio, ef.nombre_espacio;

-- ----------------------------------------------------------------------------
-- 5. DEMO: Prueba en Vivo de Triggers de Inmutabilidad (Ley N.º 25.326 / 26.529)
-- Descomentar UNA sentencia por vez ante el jurado para demostrar el bloqueo SQLSTATE '45000'.
-- ----------------------------------------------------------------------------
-- DELETE FROM log_auditoria LIMIT 1;
-- Expected: ERROR 1644 (45000): Violación RF-08 (Ley 25.326): Prohibido eliminar registros de auditoría.

-- DELETE FROM infante LIMIT 1;
-- Expected: ERROR 1644 (45000): Violación RN-08 (Ley 26.529): Prohibido eliminar físicamente un expediente infantil.

-- ----------------------------------------------------------------------------
-- 6. DEMO: Ranking de Inasistencias Reiteradas según Parámetro Vivo (CU-39)
-- ----------------------------------------------------------------------------
SELECT
    i.id_infante,
    CONCAT(i.apellido, ', ', i.nombre) AS infante,
    CONCAT(t.apellido, ', ', t.nombre) AS tutor,
    t.telefono_whatsapp,
    COUNT(*) AS total_faltas
FROM asistencia_infante ai
JOIN matricula m ON m.id_matricula = ai.id_matricula
JOIN infante i ON i.id_infante = m.id_infante
JOIN tutor_responsable t ON t.id_tutor = i.id_tutor
CROSS JOIN parametro_sistema ps
WHERE ai.estado_presentismo = 'Ausente'
  AND ps.id = 1
  AND ps.faltas_limite IS NOT NULL
GROUP BY i.id_infante, infante, tutor, t.telefono_whatsapp, ps.faltas_limite
HAVING total_faltas >= ps.faltas_limite
ORDER BY total_faltas DESC;
