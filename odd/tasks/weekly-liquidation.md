# MVP Weekly Honorarium Liquidation and Internal Receipt — CU-16, CU-17
Cálculo semanal de honorarios de voluntarios con horas válidas (cerradas o regularizadas), congelación de tarifa histórica, bloqueo preventivo por jornadas inconclusas (RN-03, Trigger MySQL), emisión de comprobante imprimible HTML/CSS (A4 no fiscal) e inserción en LogAuditoria.
Base 0182186; feature branch, local commits only.

## Specs
S1. "continua trabajando en el Mvp ahorrando tokens y guardando en la memoria lo que dejas para programar despues de terminar de armar el \"esqueleto\"...Si hay, resuelve los Fallos y Advertencia existentes...Acepto tus sugerencias y te doy la autorizacion. recuerda: reutilizar herramientas,materiales,etc, de la web para ahorrar trabajo y tokens..aplicar las funcionalidades de git... tienes la autorizacion de detectar mejoras fuera de la documentacion original base @\"Documentacion en Proceso S.I.G.E.L. .md\" ... quiero un codigo bien organizado y limpio"
S2. Precondiciones y Reglas de Negocio (CU-16 / RN-03):
    - Actor: Directora (`SuperAdmin`).
    - Parámetros: `id_voluntario`, `fecha_desde`, `fecha_hasta`. Fechas deben ser válidas y `fecha_desde <= fecha_hasta`.
    - Bloqueo preventivo: Si el colaborador tiene 1 o más jornadas con `estado_jornada = 'Inconclusa'` en el rango de fechas, la liquidación queda estrictamente bloqueada (HTTP 409 con mensaje informativo que instruye regularizar primero en CU-15). Respaldado tanto a nivel aplicación como por el trigger MySQL `trg_validar_y_congelar_liquidacion`.
    - Horas liquidables: Suma de `horas_trabajadas` de jornadas en estado `'Cerrada'` o `'Regularizada'` dentro del período, que no hayan sido comprendidas en una liquidación previa del mismo voluntario.
    - Si las horas netas son 0.00 o no hay jornadas válidas: rechazo con mensaje informativo ("El colaborador no registra horas pendientes de liquidación en el período seleccionado").
    - Congelación de tarifa: Al liquidar, se congela la `valor_hora` vigente del colaborador en `tarifa_hora_congelada` y se persiste `monto_total = round(total_horas_liquidadas * tarifa, 2)`.
S3. CU-17 Generación de comprobante interno:
    - Comprobante no fiscal (RN-08) renderizado en vista web optimizada para impresión (CSS `@media print` en tamaño A4 vertical con membrete de Fundación "Esperanza de Luz", Posadas, Misiones).
    - Muestra desglose día por día de las jornadas liquidadas (fecha, entrada, salida, horas), total de horas, tarifa horaria congelada, monto final a percibir y firmas.
    - Se difiere la integración con la librería PDF pesada (Dompdf) al backlog post-esqueleto, ofreciendo en el MVP el comprobante oficial renderizado directamente para visualización e impresión inmediata sin dependencias innecesarias.
S4. Permisos mínimos de runtime:
    - SELECT en `personal_voluntario(id_voluntario, nombre, apellido, dni, valor_hora, activo)`.
    - SELECT en `jornada`.
    - SELECT, INSERT en `liquidacion`.
    - INSERT en `log_auditoria`.
    - Sin DELETE en ninguna tabla.
S5. Pruebas y verificación:
    - Pruebas HTTP sintéticas en `tests/http.php`.
    - Pruebas MySQL scratch en `tests/personnel-mysql.php` evaluando el trigger de base de datos y la congelación de tarifa.
    - Revisión, documentación en ledger y commit local.

## Tasks
T1 | S2 | parent | done | WeeklyLiquidation model y LiquidationController para pre-liquidación y emisión (/liquidacion y /liquidacion/emitir). Bloqueo preventivo por inconclusas y congelación de tarifa.
T2 | S3 | parent | done | Vista de comprobante interno imprimible en tamaño A4 vertical con membrete no fiscal y desglose diario (/liquidacion/recibo?id=N).
T3 | S4-S5 | parent | done | 153 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. Permisos mínimos aplicados con verificación negativa. Ledger, backlog y commits locales.
