# Duración del token de kiosco

La Directora puede configurar en parámetros la duración de nuevas habilitaciones entre 1 y 365 días; el valor inicial es 30. Cambiarlo no modifica los vencimientos ya emitidos. La validación del token sigue consultando el vencimiento almacenado.

En un fixture HTTP aislado, un token de dos días dejó de ser válido al tercer día después de guardar 45 días mediante el modelo público, mientras uno nuevo permaneció válido. El tiempo se controla con un reloj inyectado solo en el fixture; el guardado HTTP de configuración no se probó.

La migración `010_kiosco_token_dias.sql` debe aplicarse después de las migraciones anteriores. Antes de aplicarla, las lecturas usan 30 y el guardado de parámetros falla de manera segura. La migración no fue aplicada ni verificada en MySQL; tampoco se comprobó despliegue TLS real.
