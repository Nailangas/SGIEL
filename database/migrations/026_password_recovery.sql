-- CU-03 auxiliary persistence. Active verifier/UTC expiry remain in usuario.
-- Additive migration; no credentials, seeds or changes to existing tables.
CREATE TABLE password_recovery_quota (
 scope CHAR(1) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 quota_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 PRIMARY KEY(scope, quota_key), CHECK (scope IN ('a','i'))
) ENGINE=InnoDB;
CREATE TABLE password_recovery_state (
 id_usuario INT NOT NULL PRIMARY KEY,
 revision BIGINT NOT NULL DEFAULT 0,
 password_snapshot VARCHAR(255) NULL,
 attempts INT NOT NULL DEFAULT 0,
 CONSTRAINT recovery_state_user FOREIGN KEY(id_usuario) REFERENCES usuario(id_usuario),
 CHECK (attempts BETWEEN 0 AND 5)
) ENGINE=InnoDB;
CREATE TABLE password_recovery_request (
 id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 account_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 ip_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 requested_at BIGINT NOT NULL,
 INDEX recovery_account_window(account_key,requested_at),
 INDEX recovery_ip_window(ip_key,requested_at)
) ENGINE=InnoDB;
