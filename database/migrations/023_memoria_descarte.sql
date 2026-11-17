-- CU54: preparada solamente; NO APLICADA por esta unidad.
-- Aplicación futura requiere verificar layout, respaldo y autorización de despliegue.
-- Conserva los literales/orden previos y no cambia datos históricos ni los completa.
ALTER TABLE memoria_anual_ia
    MODIFY COLUMN estado_documento ENUM('En Cola Asincrona','Borrador Preliminar','Aprobado Oficial','Descartado') NOT NULL DEFAULT 'Borrador Preliminar',
    ADD COLUMN fecha_hora_descarte DATETIME DEFAULT NULL,
    ADD COLUMN descartado_por_directora INT DEFAULT NULL,
    ADD COLUMN motivo_descarte VARCHAR(255) DEFAULT NULL,
    ADD KEY fk_memoria_descarte_directora (descartado_por_directora),
    ADD CONSTRAINT fk_memoria_descarte_directora FOREIGN KEY (descartado_por_directora) REFERENCES usuario (id_usuario);
