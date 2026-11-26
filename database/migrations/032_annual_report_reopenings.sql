-- Prepared only; not applied to a real database.
CREATE TABLE annual_report_reopenings (
    id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    year YEAR NOT NULL,
    version INT NOT NULL,
    report_json JSON NOT NULL,
    reason VARCHAR(255) NOT NULL,
    actor_id INT NOT NULL,
    reopened_at DATETIME NOT NULL,
    UNIQUE KEY annual_report_reopening_version (year, version),
    FOREIGN KEY (report_id) REFERENCES memoria_anual_ia (id_memoria),
    FOREIGN KEY (actor_id) REFERENCES usuario (id_usuario)
) ENGINE=InnoDB;
DELIMITER $$
CREATE TRIGGER annual_report_reopenings_no_update BEFORE UPDATE ON annual_report_reopenings
FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'History is immutable'; END$$
CREATE TRIGGER annual_report_reopenings_no_delete BEFORE DELETE ON annual_report_reopenings
FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'History is immutable'; END$$
DELIMITER ;
