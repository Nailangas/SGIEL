# Corte de estado de infantes (T3, S3)

## Contexto de revisión
- El lote usa PRG 303 y flash; el retorno conserva únicamente filtros de la lista permitida.
- La baja y reactivación individuales requieren motivo, Directora activa y CSRF; reutilizan transacciones existentes para cupo, historial y auditoría. Las acciones de tabla son compactas.

## Evidencia previa y límites
- SQLite temporal sintético: HTTP individual 46 comprobaciones, lote 63, vista 5 y archival 4; resultados previamente registrados, no reejecutados en esta unidad documental. No se utilizaron datos productivos.
- No demuestra concurrencia MySQL ni autenticación o integración de producción completas. T3/S3 sigue parcial; el verificador independiente no está disponible y no se reintenta.
