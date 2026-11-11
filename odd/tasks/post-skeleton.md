# Post-Skeleton Modules — Dompdf, Cronjobs, and Local Ollama AI
Implementación del Punto 2 (Generador de PDF binario descargable con Dompdf), Punto 3 (Cronjobs nocturnos automáticos CU-38 a CU-41), y Punto 4 (Generación asistida por IA local con Ollama CU-42/43).
Base 0934e53; feature branch, local commits only.

## Specs
S1. "dime cuanto de porcentaje avanzaste cuanto falta para terminar de codificar Todo el sistema aproximadamente. quiero que prosigas con el punto 2 y el punto 3 primero luego el punto 4, ya que los procesos que realices me ayudaran me ayudara a modificar la documentacion original si es que esta incorrecta... en la computadora ya esta instalado Ollama"
S2. Punto 2 — Motor PDF descargable con Dompdf:
    - Instalación segura de `dompdf/dompdf` vía Composer sin scripts ni plugins arbitrarios.
    - Servicio `PdfGenerator` que encapsula la generación de PDFs A4 limpios a partir de HTML/CSS.
    - Endpoint `/liquidacion/pdf?id=N`: Permite a la Directora descargar el recibo oficial en formato PDF nativo (`application/pdf`, `Content-Disposition: attachment; filename="recibo_XXX.pdf"`).
    - Preserva el comprobante HTML de impresión previa como fallback accesible.
S3. Punto 3 — Tareas programadas nocturnas (Cronjobs CU-38 a CU-41):
    - Script CLI ejecutable `bin/cron.php` (y endpoint directivo `/admin/cron` protegido para ejecución manual y auditoría).
    - **CU-40**: A las 23:59 hs, toda jornada del día que continúe en estado `'Abierta'` pasa automáticamente a `'Inconclusa'`.
    - **CU-38**: Detecta pólizas en `poliza_seguro` que vencen en 7 días o menos y certificados de apto físico vencidos, emitiendo alertas preventivas en `alerta_sistema` (`'Vencimiento Seguro EBY'`).
    - **CU-39**: Detecta infantes con faltas reiteradas no justificadas según el límite de `parametro_sistema.faltas_limite` (ej: 3 faltas) y emite alerta `'Inasistencia Reiterada Infante'`.
    - **CU-41**: Controla postulantes en `lista_espera` con vacante notificada; si superaron las 72 horas corridas (`parametro_sistema.vacante_horas`), pasa la solicitud a `'Expirada 120hs'` (o expirada reglamentaria) y promueve automáticamente al siguiente aspirante en la cola FIFO (Efecto Dominó).
    - Todo el lote se ejecuta de forma atómica y auditable en `log_auditoria`.
S4. Punto 4 — Asistente de Memoria Anual con IA local Ollama (CU-42 y CU-43):
    - Cliente HTTP local hacia `http://127.0.0.1:11434/api/generate`.
    - Recopila métricas estadísticas del año (infantes matriculados, horas voluntarias cumplidas, raciones de comedor servidas).
    - Envía prompt a Ollama para redactar el borrador en `memoria_anual_ia`.
    - Interfaz para que la Directora revise, edite el texto y apruebe oficialmente (*Human-in-the-loop*, CU-43), con descarga en PDF foliado.
S5. Permisos mínimos y pruebas:
    - Pruebas sintéticas en `tests/http.php`.
    - Pruebas en MySQL scratch.
    - Commits locales trazables.

## Tasks
T1 | S2 | parent | done | Dompdf instalado vía Composer y servicio PdfService operativo para descarga de PDFs A4.
T2 | S3 | parent | done | Cronjob nocturno bin/cron.php implementado y probado para CU-38, CU-39, CU-40 y CU-41 con auditoría.
T3 | S4 | parent | done | Integración con Ollama local y fallback determinista para CU-42 y CU-43 (revisión humana y descarga de PDF foliado).
T4 | S5 | parent | done | 195 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. Permisos mínimos aplicados con verificación negativa. Ledger, backlog y commits locales. 100% de los Casos de Uso del sistema implementados.
