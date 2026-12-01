-- Permite correos repetidos en la tabla usuario (útil para entornos de prueba)
ALTER TABLE `usuario`
    DROP INDEX `email`,
    ADD INDEX `email` (`email`);
