-- Migración 037: Tablas para fichaje temporal (QR/PIN), parámetros extra y asignación habitual de salas
CREATE TABLE IF NOT EXISTS `fichaje_verificacion_token` (
    `id_token` INT AUTO_INCREMENT PRIMARY KEY,
    `id_voluntario` INT NOT NULL,
    `otp_hash` VARCHAR(64) NOT NULL,
    `magic_token_hash` VARCHAR(64) NOT NULL,
    `source_mode` VARCHAR(30) NOT NULL DEFAULT 'kiosk_otp',
    `created_by_director` INT NULL,
    `expires_at` INT NOT NULL,
    `attempts` INT NOT NULL DEFAULT 0,
    `used_at` INT NULL,
    `created_at` INT NOT NULL,
    INDEX `idx_fvt_voluntario` (`id_voluntario`),
    INDEX `idx_fvt_magic` (`magic_token_hash`)
);

CREATE TABLE IF NOT EXISTS `parametro_operativo_extra` (
    `clave` VARCHAR(64) PRIMARY KEY,
    `valor` VARCHAR(64) NOT NULL
);

CREATE TABLE IF NOT EXISTS `asignacion_habitual_sala` (
    `id_habitual` INT AUTO_INCREMENT PRIMARY KEY,
    `id_espacio` INT NOT NULL,
    `turno` VARCHAR(20) NOT NULL,
    `id_auxiliar` INT NOT NULL,
    `actualizado_por` INT NOT NULL,
    `actualizado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_habitual_espacio_turno` (`id_espacio`, `turno`)
);
