-- Apply manually only after a verified backup and effective privilege review.
CREATE TABLE observacion_pedagogica (
    id_observacion INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    id_infante INT NOT NULL,
    id_usuario INT NOT NULL,
    observacion TEXT NOT NULL,
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_observacion_historia (id_infante, fecha_hora, id_observacion),
    CONSTRAINT fk_observacion_infante FOREIGN KEY (id_infante) REFERENCES infante (id_infante),
    CONSTRAINT fk_observacion_autor FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
