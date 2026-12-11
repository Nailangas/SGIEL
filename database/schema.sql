
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `parametro_sistema` (
  `id` int NOT NULL PRIMARY KEY,
  `version` int NOT NULL DEFAULT 1,
  `vacante_horas` int NOT NULL DEFAULT 120,
  `disponibilidad_horas` int NOT NULL DEFAULT 12,
  `manana_inicio` varchar(5) DEFAULT NULL,
  `manana_fin` varchar(5) DEFAULT NULL,
  `tarde_inicio` varchar(5) DEFAULT NULL,
  `tarde_fin` varchar(5) DEFAULT NULL,
  `faltas_limite` int DEFAULT NULL,
  `tarifa_hora` decimal(10,2) DEFAULT NULL,
  `alerta_seguro_dias` int NOT NULL DEFAULT 15,
  `comedor_corte_turno_hora` varchar(5) NOT NULL DEFAULT '13:00',
  `kiosco_token_dias` int NOT NULL DEFAULT 30,
  `ia_modelo` varchar(100) NOT NULL DEFAULT 'llama3.1:8b',
  `ia_timeout_segundos` int NOT NULL DEFAULT 45,
  `paginacion_filas` int NOT NULL DEFAULT 20,
  CHECK (`id` = 1), CHECK (`version` > 0),
  CHECK (`vacante_horas` BETWEEN 1 AND 9999),
  CHECK (`disponibilidad_horas` BETWEEN 1 AND 9999),
  CHECK (`faltas_limite` IS NULL OR `faltas_limite` BETWEEN 1 AND 9999),
  CHECK (`tarifa_hora` IS NULL OR `tarifa_hora` > 0),
  CHECK (`alerta_seguro_dias` BETWEEN 1 AND 365),
  CHECK (`kiosco_token_dias` BETWEEN 1 AND 365),
  CHECK (`ia_timeout_segundos` BETWEEN 1 AND 300),
  CHECK (`paginacion_filas` BETWEEN 5 AND 100),
  CHECK (REGEXP_LIKE(`comedor_corte_turno_hora`, '^(0[0-9]|1[0-9]|2[0-3]):[0-5][0-9]$', 'c'))
) ENGINE=InnoDB;
INSERT INTO `parametro_sistema` (`id`) VALUES (1);
CREATE TABLE `alergia_infante` (
  `id_alergia` int NOT NULL AUTO_INCREMENT,
  `id_ficha` int NOT NULL,
  `alergeno` varchar(100) NOT NULL,
  `severidad` enum('Leve','Moderada','Severa Anafilaxia','Severa') NOT NULL,
  `menu_sustituto_indicado` varchar(255) NOT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT '1',
  `protocolo_emergencia` text,
  `menu_sustituto_obligatorio` varchar(255) DEFAULT NULL,
  `gravedad` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id_alergia`),
  KEY `fk_alergia_ficha` (`id_ficha`),
  CONSTRAINT `fk_alergia_ficha` FOREIGN KEY (`id_ficha`) REFERENCES `ficha_medica` (`id_ficha`),
  CONSTRAINT `chk_menu_sustituto_obligatorio` CHECK ((char_length(trim(`menu_sustituto_indicado`)) > 0)),
  CONSTRAINT `chk_alergia_activa` CHECK (`activa` in (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `alerta_sistema` (
  `id_alerta` int NOT NULL AUTO_INCREMENT,
  `tipo_alerta` enum('Sala Descubierta','Alergia Comedor','Vencimiento Seguro EBY','Inasistencia Reiterada Infante','Vacante FIFO Expirada','Jornada Inconclusa','Dosis Pendiente','Apto Fisico Vencido','Carga de asistencia incompleta') NOT NULL,
  `prioridad` enum('Baja','Media','Critica') NOT NULL,
  `mensaje` varchar(255) NOT NULL,
  `enlace_whatsapp_uri` varchar(500) DEFAULT NULL,
  `leida` tinyint(1) NOT NULL DEFAULT '0',
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_infante_apto` int DEFAULT NULL,
  `id_espacio_alerta` int DEFAULT NULL,
  `fecha_alerta` date DEFAULT NULL,
  `turno_alerta` enum('Manana','Tarde') DEFAULT NULL,
  `id_jornada` int DEFAULT NULL,
  `alerta_omision_pendiente` varchar(80) GENERATED ALWAYS AS (CASE WHEN `tipo_alerta` = 'Carga de asistencia incompleta' AND `leida` = 0 THEN CONCAT(`id_espacio_alerta`, '|', `fecha_alerta`, '|', `turno_alerta`) END) STORED,
  `apto_pendiente` int GENERATED ALWAYS AS (CASE WHEN `tipo_alerta` = 'Apto Fisico Vencido' AND `leida` = 0 THEN `id_infante_apto` ELSE NULL END) STORED,
  PRIMARY KEY (`id_alerta`),
  UNIQUE KEY `uk_alerta_apto_pendiente` (`apto_pendiente`),
  UNIQUE KEY `uk_alerta_omision_pendiente` (`alerta_omision_pendiente`),
  UNIQUE KEY `uk_alerta_jornada` (`id_jornada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `apto_fisico` (
  `id_apto` int NOT NULL AUTO_INCREMENT,
  `id_ficha` int NOT NULL,
  `profesional_firmante` varchar(100) NOT NULL,
  `matricula_profesional` varchar(40) NOT NULL,
  `fecha_emision` date NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  `observaciones` varchar(255) DEFAULT NULL,
  `resultado` varchar(100) DEFAULT NULL,
  `medico_firmante` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_apto`),
  KEY `fk_apto_ficha` (`id_ficha`),
  CONSTRAINT `fk_apto_ficha` FOREIGN KEY (`id_ficha`) REFERENCES `ficha_medica` (`id_ficha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asignacion_sala_turno` (
  `id_asignacion` int NOT NULL AUTO_INCREMENT,
  `id_auxiliar` int NOT NULL,
  `id_espacio` int NOT NULL,
  `fecha_asignacion` date NOT NULL,
  `turno` enum('Manana','Tarde') NOT NULL,
  `estado_cobertura` enum('Activa','Requiere Suplente','Finalizada') NOT NULL DEFAULT 'Activa',
  `asignado_por_directora` int NOT NULL,
  PRIMARY KEY (`id_asignacion`),
  KEY `fk_asig_auxiliar` (`id_auxiliar`),
  KEY `fk_asig_espacio` (`id_espacio`),
  KEY `fk_asig_directora` (`asignado_por_directora`),
  CONSTRAINT `fk_asig_auxiliar` FOREIGN KEY (`id_auxiliar`) REFERENCES `auxiliar_sala` (`id_auxiliar`),
  CONSTRAINT `fk_asig_directora` FOREIGN KEY (`asignado_por_directora`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `fk_asig_espacio` FOREIGN KEY (`id_espacio`) REFERENCES `espacio_formativo` (`id_espacio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asistencia_infante` (
  `id_asistencia` int NOT NULL AUTO_INCREMENT,
  `id_matricula` int NOT NULL,
  `id_asignacion_custodia` int NOT NULL,
  `fecha` date NOT NULL,
  `estado_presentismo` enum('Presente','Ausente','Justificado') NOT NULL,
  `hora_registro` time NOT NULL,
  PRIMARY KEY (`id_asistencia`),
  UNIQUE KEY `uk_matricula_fecha` (`id_matricula`,`fecha`),
  KEY `fk_asist_custodia` (`id_asignacion_custodia`),
  CONSTRAINT `fk_asist_custodia` FOREIGN KEY (`id_asignacion_custodia`) REFERENCES `asignacion_sala_turno` (`id_asignacion`),
  CONSTRAINT `fk_asist_matricula` FOREIGN KEY (`id_matricula`) REFERENCES `matricula` (`id_matricula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `auxiliar_sala` (
  `id_auxiliar` int NOT NULL AUTO_INCREMENT,
  `id_voluntario` int NOT NULL,
  `especialidad_pedagogica` varchar(100) DEFAULT NULL,
  `token_deeplink_jwt` varchar(255) DEFAULT NULL,
  `expiracion_jwt` datetime DEFAULT NULL,
  PRIMARY KEY (`id_auxiliar`),
  UNIQUE KEY `id_voluntario` (`id_voluntario`),
  CONSTRAINT `fk_auxiliar_voluntario` FOREIGN KEY (`id_voluntario`) REFERENCES `personal_voluntario` (`id_voluntario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `aviso_inasistencia` (
  `id_aviso` int NOT NULL AUTO_INCREMENT,
  `id_auxiliar` int NOT NULL,
  `fecha_ausencia` date NOT NULL,
  `turno` enum('Manana','Tarde') NOT NULL,
  `motivo` varchar(255) NOT NULL,
  `fecha_hora_aviso` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tipo_novedad` enum('Inasistencia Total','Llegada Tardía') DEFAULT NULL,
  `observacion` varchar(255) DEFAULT NULL,
  `estado` enum('Vigente','Cancelación Pendiente de Revisión','Cancelado Confirmado') NOT NULL DEFAULT 'Vigente',
  `id_asignacion_original` int DEFAULT NULL,
  `id_auxiliar_original` int DEFAULT NULL,
  `id_alerta_cobertura` int DEFAULT NULL,
  `actualizado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_aviso`),
  KEY `fk_aviso_auxiliar` (`id_auxiliar`),
  CONSTRAINT `fk_aviso_auxiliar` FOREIGN KEY (`id_auxiliar`) REFERENCES `auxiliar_sala` (`id_auxiliar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `disponibilidad_auxiliar` (
  `id_disponibilidad` int NOT NULL AUTO_INCREMENT,
  `id_auxiliar` int NOT NULL,
  `dia_semana` enum('Lunes','Martes','Miercoles','Jueves','Viernes') NOT NULL,
  `turno` enum('Manana','Tarde') NOT NULL,
  `disponible` tinyint(1) NOT NULL DEFAULT '1',
  `actualizado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_disponibilidad`),
  UNIQUE KEY `uk_auxiliar_dia_turno` (`id_auxiliar`,`dia_semana`,`turno`),
  CONSTRAINT `fk_disp_auxiliar` FOREIGN KEY (`id_auxiliar`) REFERENCES `auxiliar_sala` (`id_auxiliar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dispositivo_fichaje` (
  `id_dispositivo` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `vence_en` bigint NOT NULL,
  `revocado_en` bigint DEFAULT NULL,
  PRIMARY KEY (`id_dispositivo`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `fk_dispositivo_usuario` (`id_usuario`),
  CONSTRAINT `fk_dispositivo_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `espacio_formativo` (
  `id_espacio` int NOT NULL AUTO_INCREMENT,
  `nombre_espacio` varchar(80) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `tipo_espacio` enum('Salita Maternal','Taller Apoyo Escolar','Taller Comunitario') NOT NULL,
  `turno` enum('Manana','Tarde') NOT NULL,
  `cupo_maximo` int NOT NULL,
  `cupo_disponible` int NOT NULL,
  `ratio_recomendado_auxiliar` int NOT NULL DEFAULT '10',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_espacio`),
  CONSTRAINT `chk_cupo_coherente` CHECK (((`cupo_disponible` >= 0) and (`cupo_disponible` <= `cupo_maximo`)))
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `estudio_cardiograma` (
  `id_cardiograma` int NOT NULL AUTO_INCREMENT,
  `id_ficha` int NOT NULL,
  `fecha_estudio` date NOT NULL,
  `cardiologo_firmante` varchar(100) DEFAULT NULL,
  `matricula_profesional` varchar(40) DEFAULT NULL,
  `resultado_diagnostico` enum('Normal','Requiere Seguimiento','Patologia Detectada') NOT NULL,
  `indicaciones_cuidado` varchar(255) DEFAULT NULL,
  `resultado` varchar(50) DEFAULT NULL,
  `medico_cardiologo` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_cardiograma`),
  KEY `fk_cardio_ficha` (`id_ficha`),
  CONSTRAINT `fk_cardio_ficha` FOREIGN KEY (`id_ficha`) REFERENCES `ficha_medica` (`id_ficha`),
  CONSTRAINT `chk_indicaciones_cardiologicas_obligatorias` CHECK (((`resultado_diagnostico` = _utf8mb4'Normal') or (char_length(trim(`indicaciones_cuidado`)) > 0)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ficha_medica` (
  `id_ficha` int NOT NULL AUTO_INCREMENT,
  `id_infante` int NOT NULL,
  `grupo_sanguineo` enum('A','B','AB','O') NOT NULL,
  `factor_rh` enum('+','-') NOT NULL,
  `peso_kg` decimal(5,2) NOT NULL,
  `talla_cm` decimal(5,2) NOT NULL,
  `derivacion_caps23` tinyint(1) NOT NULL DEFAULT '0',
  `seguimiento_escuela45` text,
  `ultima_actualizacion` date NOT NULL,
  `obs_psicopedagogica_confidencial` text,
  `derivacion` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_ficha`),
  UNIQUE KEY `id_infante` (`id_infante`),
  CONSTRAINT `fk_ficha_infante` FOREIGN KEY (`id_infante`) REFERENCES `infante` (`id_infante`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `infante` (
  `id_infante` int NOT NULL AUTO_INCREMENT,
  `id_tutor` int NOT NULL,
  `dni` varchar(15) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `apellido` varchar(80) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `escuela_contra_turno` varchar(100) DEFAULT NULL,
  `estado_expediente` enum('Aspirante','Activo','Baja Logica') NOT NULL DEFAULT 'Activo',
  `fecha_alta` date DEFAULT NULL,
  `fecha_baja` date DEFAULT NULL,
  `motivo_baja` varchar(255) NULL,
  `autorizados_retiro` text,
  `observaciones_pedagogicas` text,
  `estado` varchar(50) DEFAULT 'Matriculado',
  PRIMARY KEY (`id_infante`),
  UNIQUE KEY `dni` (`dni`),
  KEY `fk_infante_tutor` (`id_tutor`),
  CONSTRAINT `fk_infante_tutor` FOREIGN KEY (`id_tutor`) REFERENCES `tutor_responsable` (`id_tutor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_impedir_delete_infante` BEFORE DELETE ON `infante` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Violación RN-08 (Ley 26.529): Prohibido eliminar físicamente un expediente infantil. Utilice Borrado Lógico.';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jornada` (
  `id_jornada` int NOT NULL AUTO_INCREMENT,
  `id_voluntario` int NOT NULL,
  `fecha` date NOT NULL,
  `hora_entrada` time NOT NULL,
  `hora_salida` time DEFAULT NULL,
  `horas_trabajadas` decimal(5,2) DEFAULT '0.00',
  `estado_jornada` enum('Abierta','Cerrada','Inconclusa','Regularizada','Anulada') NOT NULL DEFAULT 'Abierta',
  `justificacion_directora` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_jornada`),
  KEY `fk_jornada_voluntario` (`id_voluntario`),
  CONSTRAINT `fk_jornada_voluntario` FOREIGN KEY (`id_voluntario`) REFERENCES `personal_voluntario` (`id_voluntario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
ALTER TABLE `alerta_sistema`
  ADD CONSTRAINT `fk_alerta_jornada` FOREIGN KEY (`id_jornada`) REFERENCES `jornada` (`id_jornada`);
CREATE TABLE `liquidacion` (
  `id_liquidacion` int NOT NULL AUTO_INCREMENT,
  `id_voluntario` int NOT NULL,
  `fecha_desde` date NOT NULL,
  `fecha_hasta` date NOT NULL,
  `total_horas_liquidadas` decimal(6,2) NOT NULL,
  `tarifa_hora_congelada` decimal(10,2) NOT NULL,
  `monto_total` decimal(12,2) NOT NULL,
  `ruta_recibo_pdf` varchar(255) DEFAULT NULL,
  `fecha_emision` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_liquidacion`),
  KEY `fk_liq_voluntario` (`id_voluntario`),
  CONSTRAINT `fk_liq_voluntario` FOREIGN KEY (`id_voluntario`) REFERENCES `personal_voluntario` (`id_voluntario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_validar_y_congelar_liquidacion` BEFORE INSERT ON `liquidacion` FOR EACH ROW BEGIN
    DECLARE v_inconclusas INT DEFAULT 0;
    DECLARE v_valor_hora_actual DECIMAL(10,2);

    SELECT COUNT(*) INTO v_inconclusas
    FROM jornada
    WHERE id_voluntario = NEW.id_voluntario
      AND fecha BETWEEN NEW.fecha_desde AND NEW.fecha_hasta
      AND estado_jornada = 'Inconclusa';

    IF v_inconclusas > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Precondición CU-16 incumplida: El voluntario posee jornadas inconclusas sin resolver en el período (CU-15).';
    END IF;

    SELECT valor_hora INTO v_valor_hora_actual
    FROM personal_voluntario
    WHERE id_voluntario = NEW.id_voluntario;

    SET NEW.tarifa_hora_congelada = v_valor_hora_actual;
    SET NEW.monto_total = ROUND(NEW.total_horas_liquidadas * v_valor_hora_actual, 2);
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lista_espera` (
  `id_espera` int NOT NULL AUTO_INCREMENT,
  `id_infante` int NOT NULL,
  `id_espacio_solicitado` int NOT NULL,
  `fecha_hora_inscripcion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado_espera` enum('En Cola FIFO','Vacante Notificada','Confirmada','Expirada','Rechazada') NOT NULL DEFAULT 'En Cola FIFO',
  `fecha_hora_notificacion` datetime DEFAULT NULL,
  `fecha_hora_vencimiento` datetime DEFAULT NULL,
  `token_confirmacion_tutor` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_espera`),
  UNIQUE KEY `token_confirmacion_tutor` (`token_confirmacion_tutor`),
  KEY `fk_espera_infante` (`id_infante`),
  KEY `fk_espera_espacio` (`id_espacio_solicitado`),
  CONSTRAINT `fk_espera_espacio` FOREIGN KEY (`id_espacio_solicitado`) REFERENCES `espacio_formativo` (`id_espacio`),
  CONSTRAINT `fk_espera_infante` FOREIGN KEY (`id_infante`) REFERENCES `infante` (`id_infante`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `log_auditoria` (
  `id_log` bigint NOT NULL AUTO_INCREMENT,
  `id_usuario` int DEFAULT NULL,
  `accion` varchar(100) NOT NULL,
  `tabla_afectada` varchar(60) NOT NULL,
  `id_registro_afectado` int DEFAULT NULL,
  `detalle_cambio` text NOT NULL,
  `ip_origen` varchar(45) NOT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `fk_log_usuario` (`id_usuario`),
  CONSTRAINT `fk_log_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_inmutabilidad_log_auditoria` BEFORE UPDATE ON `log_auditoria` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Violación RF-08 (Ley 25.326): Los registros de LogAuditoria son estrictamente inmutables.';
END */;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_log_auditoria_no_delete` BEFORE DELETE ON `log_auditoria` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Violación RF-08 (Ley 25.326): Prohibido eliminar registros de auditoría.';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `matricula` (
  `id_matricula` int NOT NULL AUTO_INCREMENT,
  `id_infante` int NOT NULL,
  `id_espacio` int NOT NULL,
  `ciclo_lectivo` year NOT NULL,
  `fecha_alta` date NOT NULL,
  `estado_matricula` enum('Vigente','Suspendida','Inactiva') NOT NULL DEFAULT 'Vigente',
  `motivo_baja` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_matricula`),
  KEY `fk_mat_infante` (`id_infante`),
  KEY `fk_mat_espacio` (`id_espacio`),
  CONSTRAINT `fk_mat_espacio` FOREIGN KEY (`id_espacio`) REFERENCES `espacio_formativo` (`id_espacio`),
  CONSTRAINT `fk_mat_infante` FOREIGN KEY (`id_infante`) REFERENCES `infante` (`id_infante`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `memoria_anual_ia` (
  `id_memoria` int NOT NULL AUTO_INCREMENT,
  `anio_ejercicio` year NOT NULL,
  `tipo_plantilla` varchar(64) NOT NULL DEFAULT 'memoria_anual_dgpjrp',
  `periodo_mes` tinyint NOT NULL DEFAULT '0',
  `periodo_etiqueta` varchar(80) DEFAULT NULL,
  `prompt_metricas_anonimas` text NOT NULL,
  `notas_crudas` mediumtext,
  `incluir_ddjj_polizas` tinyint(1) NOT NULL DEFAULT '1',
  `incluir_cuadros_estadisticos` tinyint(1) NOT NULL DEFAULT '0',
  `datos_complementarios_json` json DEFAULT NULL,
  `generado_fallback` tinyint(1) NOT NULL DEFAULT '0',
  `borrador_generado_ollama` longtext NOT NULL,
  `texto_final_editado` longtext,
  `estado_documento` enum('En Cola Asincrona','Borrador Preliminar','Aprobado Oficial','Descartado') NOT NULL DEFAULT 'Borrador Preliminar',
  `declaracion_revision_humana` tinyint(1) NOT NULL DEFAULT '0',
  `aprobado_por_directora` int DEFAULT NULL,
  `fecha_hora_aprobacion` datetime DEFAULT NULL,
  `ruta_memoria_pdf` varchar(255) DEFAULT NULL,
  `fecha_hora_descarte` datetime DEFAULT NULL,
  `descartado_por_directora` int DEFAULT NULL,
  `motivo_descarte` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_memoria`),
  KEY `idx_memoria_plantilla_periodo` (`anio_ejercicio`,`tipo_plantilla`,`periodo_mes`),
  KEY `fk_memoria_descarte_directora` (`descartado_por_directora`),
  CONSTRAINT `fk_memoria_descarte_directora` FOREIGN KEY (`descartado_por_directora`) REFERENCES `usuario` (`id_usuario`),
  KEY `fk_memoria_directora` (`aprobado_por_directora`),
  CONSTRAINT `fk_memoria_directora` FOREIGN KEY (`aprobado_por_directora`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `chk_human_in_the_loop_aprobacion` CHECK (((`estado_documento` <> _utf8mb4'Aprobado Oficial') or ((`declaracion_revision_humana` = 1) and (`fecha_hora_aprobacion` is not null)))),
  CONSTRAINT `chk_memoria_periodo_mes` CHECK ((`periodo_mes` between 0 and 12)),
  CONSTRAINT `chk_memoria_ddjj_flag` CHECK ((`incluir_ddjj_polizas` in (0,1))),
  CONSTRAINT `chk_memoria_cuadros_flag` CHECK ((`incluir_cuadros_estadisticos` in (0,1))),
  CONSTRAINT `chk_memoria_fallback_flag` CHECK ((`generado_fallback` in (0,1)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `observacion_pedagogica` (
  `id_observacion` int NOT NULL AUTO_INCREMENT,
  `id_infante` int NOT NULL,
  `id_usuario` int NOT NULL,
  `observacion` text NOT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_observacion`),
  KEY `idx_observacion_historia` (`id_infante`,`fecha_hora`,`id_observacion`),
  KEY `fk_observacion_autor` (`id_usuario`),
  CONSTRAINT `fk_observacion_autor` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `fk_observacion_infante` FOREIGN KEY (`id_infante`) REFERENCES `infante` (`id_infante`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orden_comedor` (
  `id_orden` int NOT NULL AUTO_INCREMENT,
  `fecha` date NOT NULL,
  `turno` enum('Manana','Tarde') NOT NULL,
  `total_presentes` int NOT NULL DEFAULT '0',
  `raciones_estandar` int NOT NULL DEFAULT '0',
  `raciones_especiales_alergia` int NOT NULL DEFAULT '0',
  `detalle_alertas_nominales` text,
  `generado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_voluntario` (
  `id_voluntario` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int DEFAULT NULL,
  `dni` varchar(15) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `apellido` varchar(80) NOT NULL,
  `telefono_whatsapp` varchar(25) NOT NULL,
  `funcion_operativa` enum('Directora','Auxiliar de Sala','Cocina y Comedor','Mantenimiento y Limpieza','Gabinete Profesional') NOT NULL,
  `pin_fichaje` varchar(255) NOT NULL,
  `valor_hora` decimal(10,2) NOT NULL DEFAULT '0.00',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_nacimiento` date DEFAULT NULL,
  `fecha_ingreso` date DEFAULT NULL,
  `fecha_baja` date DEFAULT NULL,
  `estado` varchar(20) DEFAULT 'Activo',
  PRIMARY KEY (`id_voluntario`),
  UNIQUE KEY `dni` (`dni`),
  UNIQUE KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `fk_voluntario_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `chk_valor_hora_positivo` CHECK ((`valor_hora` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `poliza_seguro` (
  `id_poliza` int NOT NULL AUTO_INCREMENT,
  `numero_poliza` varchar(60) NOT NULL,
  `compania_aseguradora` varchar(100) NOT NULL,
  `tipo_cobertura` enum('Edilicio EBY','Responsabilidad Civil','Accidentes Personales Voluntariado') NOT NULL,
  `fecha_vigencia_desde` date NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  `estado_poliza` enum('Vigente','Proxima a Vencer','Vencida') NOT NULL DEFAULT 'Vigente',
  PRIMARY KEY (`id_poliza`),
  UNIQUE KEY `numero_poliza` (`numero_poliza`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rol` (
  `id_rol` int NOT NULL AUTO_INCREMENT,
  `nombre_rol` varchar(50) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `nombre_rol` (`nombre_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tutor_responsable` (
  `id_tutor` int NOT NULL AUTO_INCREMENT,
  `dni` varchar(15) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `apellido` varchar(80) NOT NULL,
  `parentesco` varchar(40) NOT NULL,
  `telefono_whatsapp` varchar(25) NOT NULL,
  `domicilio_barrio` varchar(150) NOT NULL,
  `domicilio` varchar(150) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `observaciones` text,
  PRIMARY KEY (`id_tutor`),
  UNIQUE KEY `dni` (`dni`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuario` (
  `id_usuario` int NOT NULL AUTO_INCREMENT,
  `id_rol` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `token_recuperacion` varchar(255) DEFAULT NULL,
  `expiracion_token` datetime DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `debe_cambiar_password` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `username` (`username`),
  KEY `email` (`email`),
  KEY `fk_usuario_rol` (`id_rol`),
  CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vacuna_infante` (
  `id_vacuna` int NOT NULL AUTO_INCREMENT,
  `id_ficha` int NOT NULL,
  `nombre_vacuna` varchar(100) NOT NULL,
  `dosis` varchar(50) NOT NULL,
  `estado_vacunacion` enum('Aplicada','Pendiente') NOT NULL DEFAULT 'Aplicada',
  `fecha_aplicacion` date DEFAULT NULL,
  `lote` varchar(40) DEFAULT NULL,
  `centro_salud_efector` varchar(100) DEFAULT NULL,
  `id_alerta_pendiente` int DEFAULT NULL,
  `vacuna` varchar(100) DEFAULT NULL,
  `efector` varchar(100) DEFAULT NULL,
  `estado` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id_vacuna`),
  UNIQUE KEY `uk_vacuna_alerta_pendiente` (`id_alerta_pendiente`),
  CONSTRAINT `fk_vacuna_alerta_pendiente` FOREIGN KEY (`id_alerta_pendiente`) REFERENCES `alerta_sistema` (`id_alerta`),
  UNIQUE KEY `uk_ficha_vacuna_dosis` (`id_ficha`,`nombre_vacuna`,`dosis`),
  CONSTRAINT `fk_vacuna_ficha` FOREIGN KEY (`id_ficha`) REFERENCES `ficha_medica` (`id_ficha`),
  CONSTRAINT `chk_vacuna_estado_fecha` CHECK (((`estado_vacunacion` = 'Aplicada' and `fecha_aplicacion` is not null) or (`estado_vacunacion` = 'Pendiente' and `fecha_aplicacion` is null)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
-- 019: immutable attendance-operation provenance; deliberately no legacy backfill.
CREATE TABLE `asistencia_evento` (
  `id_evento` int NOT NULL AUTO_INCREMENT,
  `id_asistencia` int NOT NULL,
  `id_usuario` int NOT NULL,
  `fecha` date NOT NULL,
  `hora_registro` time NOT NULL,
  `estado_presentismo` enum('Presente','Ausente','Justificado') NOT NULL,
  `id_asignacion` int NOT NULL,
  `id_auxiliar` int NOT NULL,
  `id_espacio` int NOT NULL,
  `fecha_asignacion` date NOT NULL,
  `turno` enum('Manana','Tarde') NOT NULL,
  `estado_cobertura` enum('Activa','Requiere Suplente','Finalizada') NOT NULL,
  PRIMARY KEY (`id_evento`),
  KEY `idx_evento_asistencia` (`id_asistencia`,`id_evento`),
  CONSTRAINT `fk_evento_asistencia` FOREIGN KEY (`id_asistencia`) REFERENCES `asistencia_infante` (`id_asistencia`),
  CONSTRAINT `fk_evento_actor` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `fk_evento_asignacion` FOREIGN KEY (`id_asignacion`) REFERENCES `asignacion_sala_turno` (`id_asignacion`),
  CONSTRAINT `fk_evento_auxiliar` FOREIGN KEY (`id_auxiliar`) REFERENCES `auxiliar_sala` (`id_auxiliar`),
  CONSTRAINT `fk_evento_espacio` FOREIGN KEY (`id_espacio`) REFERENCES `espacio_formativo` (`id_espacio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TRIGGER `asistencia_evento_no_update` BEFORE UPDATE ON `asistencia_evento`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance events are immutable';
CREATE TRIGGER `asistencia_evento_no_delete` BEFORE DELETE ON `asistencia_evento`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance events are immutable';
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- 041 PREPARED ONLY: protected attachment bytes; no backfill.
CREATE TABLE `insurance_policy_attachment` (
  `id` int NOT NULL AUTO_INCREMENT,
  `policy_id` int NOT NULL,
  `actor_id` int NOT NULL,
  `filename` varchar(255) NOT NULL,
  `mime` varchar(32) NOT NULL,
  `payload` mediumblob NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_attachment_policy` (`policy_id`),
  CONSTRAINT `fk_attachment_policy` FOREIGN KEY (`policy_id`) REFERENCES `poliza_seguro` (`id_poliza`),
  CONSTRAINT `fk_attachment_actor` FOREIGN KEY (`actor_id`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TRIGGER `attachment_no_update` BEFORE UPDATE ON `insurance_policy_attachment`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attachments are immutable';
CREATE TRIGGER `attachment_no_delete` BEFORE DELETE ON `insurance_policy_attachment`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attachments are immutable';

-- 020: prepared policy change snapshots; no legacy backfill.
CREATE TABLE `poliza_seguro_version` (
  `id_version` int NOT NULL AUTO_INCREMENT,
  `id_poliza` int NOT NULL,
  `version` int NOT NULL,
  `id_usuario` int NOT NULL,
  `operacion` enum('Actualizar','Renovar') NOT NULL,
  `origen_anterior` enum('Baseline','Observado') NOT NULL,
  `anterior` json NOT NULL,
  `posterior` json NOT NULL,
  `capturado_en` datetime NOT NULL,
  PRIMARY KEY (`id_version`),
  UNIQUE KEY `uq_poliza_version` (`id_poliza`,`version`),
  CONSTRAINT `fk_poliza_version_poliza` FOREIGN KEY (`id_poliza`) REFERENCES `poliza_seguro` (`id_poliza`),
  CONSTRAINT `fk_poliza_version_actor` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `chk_poliza_version_positiva` CHECK (`version` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TRIGGER `poliza_version_no_update` BEFORE UPDATE ON `poliza_seguro_version`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insurance versions are immutable';
CREATE TRIGGER `poliza_version_no_delete` BEFORE DELETE ON `poliza_seguro_version`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insurance versions are immutable';

-- PREPARED ONLY. Never apply without a separately authorized deployment window.
-- No backfill: first observed before-state has unknown historical provenance.
CREATE TABLE `asignacion_custodia_version` (
  `id_version` int NOT NULL AUTO_INCREMENT,
  `id_asignacion` int NOT NULL,
  `version` int NOT NULL,
  `id_usuario` int NOT NULL,
  `origen_anterior` enum('Inexistente','Desconocido','Observado') NOT NULL,
  `anterior` json DEFAULT NULL,
  `posterior` json NOT NULL,
  `capturado_en` datetime NOT NULL,
  PRIMARY KEY (`id_version`),
  UNIQUE KEY `uq_asignacion_version` (`id_asignacion`,`version`),
  CONSTRAINT `fk_version_asignacion` FOREIGN KEY (`id_asignacion`) REFERENCES `asignacion_sala_turno` (`id_asignacion`),
  CONSTRAINT `fk_version_actor` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `chk_version_positiva` CHECK (`version` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TRIGGER `asignacion_version_no_update` BEFORE UPDATE ON `asignacion_custodia_version`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Assignment versions are immutable';
CREATE TRIGGER `asignacion_version_no_delete` BEFORE DELETE ON `asignacion_custodia_version`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Assignment versions are immutable';

-- 033 PREPARED ONLY: no backfill or actual deployment.
CREATE TABLE `retiro_infante` (
  `id_retiro` int NOT NULL AUTO_INCREMENT,
  `id_asistencia` int NOT NULL,
  `id_asignacion` int NOT NULL,
  `id_usuario` int NOT NULL,
  `registrado_en` datetime NOT NULL,
  `activo` tinyint DEFAULT 1,
  PRIMARY KEY (`id_retiro`),
  UNIQUE KEY `uk_retiro_activo` (`id_asistencia`,`activo`),
  CONSTRAINT `chk_retiro_activo` CHECK (`activo` IS NULL OR `activo` = 1),
  CONSTRAINT `fk_retiro_asistencia` FOREIGN KEY (`id_asistencia`) REFERENCES `asistencia_infante` (`id_asistencia`),
  CONSTRAINT `fk_retiro_asignacion` FOREIGN KEY (`id_asignacion`) REFERENCES `asignacion_sala_turno` (`id_asignacion`),
  CONSTRAINT `fk_retiro_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `retiro_evento` (
  `id_evento` int NOT NULL AUTO_INCREMENT,
  `id_retiro` int NOT NULL,
  `id_usuario` int NOT NULL,
  `tipo` enum('Registro','Anulacion') NOT NULL,
  `registrado_en` datetime NOT NULL,
  `motivo` text DEFAULT NULL,
  PRIMARY KEY (`id_evento`),
  CONSTRAINT `fk_retiro_evento_retiro` FOREIGN KEY (`id_retiro`) REFERENCES `retiro_infante` (`id_retiro`),
  CONSTRAINT `fk_retiro_evento_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TRIGGER `retiro_evento_no_update` BEFORE UPDATE ON `retiro_evento`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Departure events are immutable';
CREATE TRIGGER `retiro_evento_no_delete` BEFORE DELETE ON `retiro_evento`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Departure events are immutable';
CREATE TRIGGER `retiro_no_delete` BEFORE DELETE ON `retiro_infante`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Departures cannot be deleted';
CREATE TRIGGER `retiro_no_rewrite` BEFORE UPDATE ON `retiro_infante`
FOR EACH ROW SET NEW.id_asistencia=OLD.id_asistencia, NEW.id_asignacion=OLD.id_asignacion, NEW.id_usuario=OLD.id_usuario, NEW.registrado_en=OLD.registrado_en;

-- 026: CU-03 password recovery quota and state persistence.
CREATE TABLE `password_recovery_quota` (
  `scope` char(1) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `quota_key` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (`scope`,`quota_key`),
  CHECK (`scope` IN ('a','i'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `password_recovery_state` (
  `id_usuario` int NOT NULL PRIMARY KEY,
  `revision` bigint NOT NULL DEFAULT '0',
  `password_snapshot` varchar(255) DEFAULT NULL,
  `attempts` int NOT NULL DEFAULT '0',
  CONSTRAINT `recovery_state_user` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`),
  CHECK (`attempts` BETWEEN 0 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TABLE `password_recovery_request` (
  `id` bigint NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `account_key` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `ip_key` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `requested_at` bigint NOT NULL,
  INDEX `recovery_account_window` (`account_key`,`requested_at`),
  INDEX `recovery_ip_window` (`ip_key`,`requested_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 028: physical clearance compatibility view.
CREATE OR REPLACE VIEW `certificado_apto_fisico` AS
SELECT
    `id_apto` AS `id_certificado`,
    `id_ficha`,
    `fecha_emision`,
    `fecha_vencimiento`,
    COALESCE(`resultado`, `observaciones`) AS `resultado`,
    COALESCE(`medico_firmante`, CONCAT(`profesional_firmante`, ' (', `matricula_profesional`, ')')) AS `medico_firmante`
FROM `apto_fisico`;

-- 032: audited annual report reopenings.
CREATE TABLE `annual_report_reopenings` (
  `id` bigint NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `report_id` int NOT NULL,
  `year` year NOT NULL,
  `version` int NOT NULL,
  `report_json` json NOT NULL,
  `reason` varchar(255) NOT NULL,
  `actor_id` int NOT NULL,
  `reopened_at` datetime NOT NULL,
  UNIQUE KEY `annual_report_reopening_version` (`year`,`version`),
  CONSTRAINT `fk_reopening_report` FOREIGN KEY (`report_id`) REFERENCES `memoria_anual_ia` (`id_memoria`),
  CONSTRAINT `fk_reopening_actor` FOREIGN KEY (`actor_id`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TRIGGER `annual_report_reopenings_no_update` BEFORE UPDATE ON `annual_report_reopenings`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'History is immutable';
CREATE TRIGGER `annual_report_reopenings_no_delete` BEFORE DELETE ON `annual_report_reopenings`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'History is immutable';

-- 043 PREPARED ONLY: immutable direct report uploads; no backfill.
CREATE TABLE `report_attachment` (
  `id` int NOT NULL AUTO_INCREMENT,
  `report_id` int NOT NULL,
  `epoch` bigint NOT NULL DEFAULT 0,
  `actor_id` int NOT NULL,
  `filename` varchar(255) NOT NULL,
  `mime` varchar(32) NOT NULL,
  `payload` mediumblob NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_report_attachment_epoch` (`report_id`,`epoch`),
  UNIQUE KEY `uq_report_attachment_identity` (`report_id`,`epoch`,`id`),
  CONSTRAINT `fk_report_attachment_report` FOREIGN KEY (`report_id`) REFERENCES `memoria_anual_ia` (`id_memoria`),
  CONSTRAINT `fk_report_attachment_actor` FOREIGN KEY (`actor_id`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `chk_report_attachment_epoch` CHECK (`epoch` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TRIGGER `report_attachment_no_update` BEFORE UPDATE ON `report_attachment`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attachments are immutable';
CREATE TRIGGER `report_attachment_no_delete` BEFORE DELETE ON `report_attachment`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attachments are immutable';

-- 045 PREPARED ONLY: policy-linked incidents; no backfill.
CREATE TABLE `insurance_incident` (
  `id` int NOT NULL AUTO_INCREMENT,
  `policy_id` int NOT NULL,
  `actor_id` int NOT NULL,
  `event_date` date NOT NULL,
  `known_date` date DEFAULT NULL,
  `kind` enum('incidente','reclamo','administrativo') NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` varchar(4000) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Registrada',
  `claim_reference` varchar(100) DEFAULT NULL,
  `notification_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_incident_policy_date` (`policy_id`,`event_date`,`id`),
  CONSTRAINT `fk_incident_policy` FOREIGN KEY (`policy_id`) REFERENCES `poliza_seguro` (`id_poliza`),
  CONSTRAINT `fk_incident_actor` FOREIGN KEY (`actor_id`) REFERENCES `usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 046 PREPARED ONLY: incident selections; no backfill.
CREATE TABLE `report_incident_selection` (
  `report_id` int NOT NULL,
  `epoch` bigint NOT NULL,
  `incident_id` int NOT NULL,
  `selection_order` int NOT NULL,
  `institutional_summary` text NOT NULL,
  PRIMARY KEY (`report_id`,`epoch`,`incident_id`),
  UNIQUE KEY `uq_report_incident_order` (`report_id`,`epoch`,`selection_order`),
  CONSTRAINT `fk_report_incident_report` FOREIGN KEY (`report_id`) REFERENCES `memoria_anual_ia` (`id_memoria`),
  CONSTRAINT `fk_report_incident_source` FOREIGN KEY (`incident_id`) REFERENCES `insurance_incident` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 044 PREPARED ONLY: direct attachment selections; no backfill.
CREATE TABLE `report_attachment_selection` (
  `report_id` int NOT NULL,
  `epoch` bigint NOT NULL,
  `attachment_id` int NOT NULL,
  PRIMARY KEY (`report_id`,`epoch`,`attachment_id`),
  CONSTRAINT `fk_direct_selection_attachment` FOREIGN KEY (`report_id`,`epoch`,`attachment_id`)
    REFERENCES `report_attachment` (`report_id`,`epoch`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 042 PREPARED ONLY: references by report and reopening epoch; no backfill.
CREATE TABLE `report_evidence` (
  `report_id` int NOT NULL,
  `epoch` bigint NOT NULL DEFAULT 0,
  `attachment_id` int NOT NULL,
  PRIMARY KEY (`report_id`,`epoch`,`attachment_id`),
  KEY `idx_report_evidence_attachment` (`attachment_id`),
  CONSTRAINT `fk_report_evidence_report` FOREIGN KEY (`report_id`) REFERENCES `memoria_anual_ia` (`id_memoria`),
  CONSTRAINT `fk_report_evidence_attachment` FOREIGN KEY (`attachment_id`) REFERENCES `insurance_policy_attachment` (`id`),
  CONSTRAINT `chk_report_evidence_epoch` CHECK (`epoch` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 022 PREPARED ONLY: exact membership and immutable receipt snapshots; no backfill.
CREATE TABLE `liquidacion_jornada` (
  `id_liquidacion` int NOT NULL,
  `id_jornada` int NOT NULL,
  `fecha` date NOT NULL,
  `hora_entrada` time NOT NULL,
  `hora_salida` time DEFAULT NULL,
  `horas_trabajadas` decimal(5,2) NOT NULL,
  `estado_jornada` enum('Cerrada','Regularizada') NOT NULL,
  PRIMARY KEY (`id_liquidacion`,`id_jornada`),
  UNIQUE KEY `uq_liquidacion_jornada` (`id_jornada`),
  CONSTRAINT `fk_lj_liquidacion` FOREIGN KEY (`id_liquidacion`) REFERENCES `liquidacion` (`id_liquidacion`),
  CONSTRAINT `fk_lj_jornada` FOREIGN KEY (`id_jornada`) REFERENCES `jornada` (`id_jornada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
CREATE TRIGGER `liquidacion_jornada_no_update` BEFORE UPDATE ON `liquidacion_jornada`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Liquidation journey snapshots are immutable';
CREATE TRIGGER `liquidacion_jornada_no_delete` BEFORE DELETE ON `liquidacion_jornada`
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Liquidation journey snapshots are immutable';

-- PREPARED ONLY: no backfill or live execution.
CREATE TABLE `child_activity_calendar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `activity_date` date NOT NULL,
  `activity` enum('school','daycare','workshop') NOT NULL,
  `status` enum('open','closed','pending') NOT NULL,
  `label` varchar(150) NOT NULL,
  `source` varchar(150) NOT NULL,
  `provisional` tinyint(1) NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `revision` int NOT NULL DEFAULT 1,
  `created_by` int NOT NULL,
  `updated_by` int NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_child_activity_date` (`activity_date`,`activity`),
  CONSTRAINT `fk_child_calendar_creator` FOREIGN KEY (`created_by`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `fk_child_calendar_updater` FOREIGN KEY (`updated_by`) REFERENCES `usuario` (`id_usuario`),
  CONSTRAINT `chk_child_calendar_revision` CHECK (`revision` > 0),
  CONSTRAINT `chk_child_calendar_provisional` CHECK (`provisional` IN (0,1)),
  CONSTRAINT `chk_child_calendar_hours` CHECK ((`start_time` IS NULL AND `end_time` IS NULL AND `status` <> 'open') OR (`start_time` IS NOT NULL AND `end_time` IS NOT NULL AND `start_time` < `end_time`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
