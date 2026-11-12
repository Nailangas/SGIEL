# CU-34: Registrar Apto Físico Infantil

## Alcance y Reglas de Negocio
Implementa el alta y lectura de certificados médicos de apto físico (`models/MedicalRecord.php`, `controllers/MedicalController.php`, `views/medical/index.php`) en la ficha 3FN (`apto_fisico`):
- **Autorización:** Exclusiva de Directora activa (`DirectorPolicy`); Auxiliar, Admin genérico e Inactiva son rechazados con HTTP 403. Vista muestra formulario solo con `canAddApto`.
- **Fechas:** `fecha_emision` y `fecha_vencimiento` requeridas sin valor predeterminado en interfaz; `emision <= vencimiento` (rechazo 409). Validación `DateTimeImmutable::createFromFormat('!Y-m-d')` con roundtrip (rechaza bisiesto inválido y nulos); rango técnico MySQL 1000..9999.
- **Entrada:** Longitud Unicode vía `mb_strlen` en `profesional_firmante` (<=100), `matricula_profesional` (<=40) y `observaciones` (<=255).
- **Corrección agrupada 1:** Rechazo de `component_type` no escalar (ej. `component_type[]=apto`) con HTTP 400 exacto `Datos de apto físico inválidos.` antes de bifurcar, corrigiendo el desvío previo que redirigía silenciosamente (303 no-op).
- **Atomicidad y Privacidad:** Transacción PDO con inserción en `apto_fisico` y `log_auditoria` (metadatos mínimos sin observaciones clínicas privadas). Falla de auditoría ejecuta rollback atómico y retorna 500 genérico sin revelar SQL.
- **Historia:** Append-only cronológico; preservación estricta de las operaciones preexistentes (`saveBasic`, `vacuna`, `alergia`, `cardio`).

## Evidencia y Comprobaciones
- **Suite enfocada:** `php tests/medical-clearance.php` con fixture web local `tests/medical-clearance-fixture.php`: 28 PASS, exit 0, stderr vacío (27 comprobaciones independientes iniciales previas a la corrección; 28 del autor tras la corrección agrupada).
- **Diferencial:** Paridad exacta de salida y código de retorno contra HEAD (6c13ac0) en métodos compartidos y rechazo intencional de tipos malformados.
- **Límites conocidos:** Comprobaciones deterministas sobre SQLite; verificación en MySQL 8.4 y revisión RDD nativa pendientes de aprovisionamiento. Sin migración DDL (tabla ya existe en esquema).
