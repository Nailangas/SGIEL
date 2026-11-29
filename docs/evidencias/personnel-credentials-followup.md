# Seguimiento F3: credenciales de personal

S1/S2: `index.php` carga `config/bootstrap.php`, que carga `PersonnelRegistration.php` antes de `PersonnelEditing.php`; registro carga explícitamente `PersonnelWebCredentials.php`. Por tanto el supuesto helper indefinido no se reproduce en ese punto de entrada: no se añadió una carga redundante.

La búsqueda ya limitaba a 50 caracteres y probaba la base seguida de sufijos 2 a 9999. Se nombraron ambos límites sin cambiar el contrato ni la política de reintento. SQLite sintético prueba colisiones con base de 50 caracteres, incluidos sufijos 2 y 10, truncamiento estable y rechazo atómico de email o nombre duplicado en creación/edición. No se introdujo normalizador adicional.

Las pruebas nuevas pasaron antes de la modificación de constantes (24 comprobaciones); no había un fallo funcional reproducible que justificara un RED artificial. Después: 24/24. La prueba original de 12 comprobaciones pasó antes y contra copia temporal del árbol de modelos de HEAD; no se cambió el comportamiento público. Las pruebas autorizadas restantes pasaron: reset 8, HTTP 6, edición 57, transacción 43 y contrato de autoreset 142. PHP lint pasó en ambos archivos PHP modificados. Sin base productiva ni migraciones.
