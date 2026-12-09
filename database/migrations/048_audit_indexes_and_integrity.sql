-- Mejoras de eficiencia (índices compuestos), integridad referencial y trazabilidad derivadas de la auditoría de esquema.

-- 1. Eliminar índice redundante en report_attachment (prefijo cubierto por uq_report_attachment_identity)
ALTER TABLE `report_attachment`
  DROP INDEX `idx_report_attachment_epoch`;

-- 2. Índices compuestos para consultas operativas y analíticas
ALTER TABLE `alergia_infante`
  ADD KEY `idx_alergia_ficha_activa` (`id_ficha`, `activa`);

ALTER TABLE `alerta_sistema`
  ADD KEY `idx_alerta_bandeja` (`leida`, `prioridad`, `fecha_creacion`),
  ADD KEY `idx_alerta_tipo_leida` (`tipo_alerta`, `leida`);

ALTER TABLE `apto_fisico`
  ADD KEY `idx_apto_ficha_vencimiento` (`id_ficha`, `fecha_vencimiento`);

ALTER TABLE `asignacion_sala_turno`
  ADD KEY `idx_asig_fecha_turno_estado` (`fecha_asignacion`, `turno`, `estado_cobertura`),
  ADD KEY `idx_asig_espacio_fecha_turno` (`id_espacio`, `fecha_asignacion`, `turno`);

ALTER TABLE `asistencia_infante`
  ADD KEY `idx_asist_fecha_estado` (`fecha`, `estado_presentismo`);

ALTER TABLE `aviso_inasistencia`
  ADD KEY `idx_aviso_fecha_turno_estado` (`fecha_ausencia`, `turno`, `estado`),
  ADD CONSTRAINT `fk_aviso_asignacion_orig` FOREIGN KEY (`id_asignacion_original`) REFERENCES `asignacion_sala_turno` (`id_asignacion`),
  ADD CONSTRAINT `fk_aviso_auxiliar_orig` FOREIGN KEY (`id_auxiliar_original`) REFERENCES `auxiliar_sala` (`id_auxiliar`),
  ADD CONSTRAINT `fk_aviso_alerta_cob` FOREIGN KEY (`id_alerta_cobertura`) REFERENCES `alerta_sistema` (`id_alerta`);

ALTER TABLE `asignacion_habitual_sala`
  ADD CONSTRAINT `fk_habitual_espacio` FOREIGN KEY (`id_espacio`) REFERENCES `espacio_formativo` (`id_espacio`),
  ADD CONSTRAINT `fk_habitual_auxiliar` FOREIGN KEY (`id_auxiliar`) REFERENCES `auxiliar_sala` (`id_auxiliar`),
  ADD CONSTRAINT `fk_habitual_actor` FOREIGN KEY (`actualizado_por`) REFERENCES `usuario` (`id_usuario`);

ALTER TABLE `estudio_cardiograma`
  ADD KEY `idx_cardio_ficha_fecha` (`id_ficha`, `fecha_estudio`);

ALTER TABLE `fichaje_verificacion_token`
  ADD KEY `idx_fvt_voluntario_estado` (`id_voluntario`, `used_at`, `expires_at`),
  ADD CONSTRAINT `fk_fvt_voluntario` FOREIGN KEY (`id_voluntario`) REFERENCES `personal_voluntario` (`id_voluntario`),
  ADD CONSTRAINT `fk_fvt_director` FOREIGN KEY (`created_by_director`) REFERENCES `usuario` (`id_usuario`);

ALTER TABLE `infante`
  ADD KEY `idx_infante_estado_nombre` (`estado_expediente`, `apellido`, `nombre`);

ALTER TABLE `insurance_incident`
  ADD COLUMN `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD KEY `idx_incident_status_date` (`status`, `event_date`);

ALTER TABLE `jornada`
  ADD KEY `idx_jornada_voluntario_fecha_estado` (`id_voluntario`, `fecha`, `estado_jornada`);

ALTER TABLE `liquidacion`
  ADD KEY `idx_liq_voluntario_periodo` (`id_voluntario`, `fecha_desde`, `fecha_hasta`);

ALTER TABLE `lista_espera`
  ADD KEY `idx_espera_cola_fifo` (`id_espacio_solicitado`, `estado_espera`, `fecha_hora_inscripcion`);

ALTER TABLE `log_auditoria`
  ADD KEY `idx_log_fecha_hora` (`fecha_hora`),
  ADD KEY `idx_log_entidad_fecha` (`tabla_afectada`, `id_registro_afectado`, `fecha_hora`);

ALTER TABLE `matricula`
  ADD KEY `idx_mat_espacio_ciclo_estado` (`id_espacio`, `ciclo_lectivo`, `estado_matricula`),
  ADD KEY `idx_mat_infante_estado` (`id_infante`, `estado_matricula`);

ALTER TABLE `memoria_anual_ia`
  ADD KEY `idx_memoria_estado_anio` (`estado_documento`, `anio_ejercicio`);

ALTER TABLE `orden_comedor`
  ADD KEY `idx_orden_comedor_fecha_turno` (`fecha`, `turno`);

ALTER TABLE `personal_voluntario`
  ADD KEY `idx_voluntario_activo_funcion` (`activo`, `funcion_operativa`);

ALTER TABLE `poliza_seguro`
  ADD KEY `idx_poliza_estado_vencimiento` (`estado_poliza`, `fecha_vencimiento`);

ALTER TABLE `vacuna_infante`
  ADD KEY `idx_vacuna_estado_ficha` (`estado_vacunacion`, `id_ficha`);

-- 3. Restricciones CHECK de integridad
ALTER TABLE `parametro_sistema`
  ADD CONSTRAINT `chk_parametro_singleton` CHECK (`id` = 1);

ALTER TABLE `espacio_formativo`
  ADD CONSTRAINT `chk_espacio_cupo_valido` CHECK (`cupo_disponible` >= 0 AND `cupo_disponible` <= `cupo_maximo`);
