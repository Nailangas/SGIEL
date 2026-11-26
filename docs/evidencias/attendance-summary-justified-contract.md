# Resumen de asistencia: justificados

T9 / S3. `InfantAttendance::allSpacesOverview` asigna `justificados` como entero y usa cero cuando falta el estado en los resultados. La vista ahora muestra ese valor por tarjeta; no cambia el modelo, controlador, permisos ni CSS compartido.

## Contrato de render sintético

`php tests/attendance-summary-justified-contract.php`, antes del cambio: exit 1; stdout vacío; stderr:

```text
FAIL: default zero shown on first card
```

Mismo comando después del cambio: exit 0; stderr vacío; stdout:

```text
PASS: default zero shown on first card
PASS: nonzero shown on second card
PASS: one justified count per card
PASS: first card present and absent preserved
PASS: second card present and absent preserved
PASS: overview hidden by view role condition
```

La prueba renderiza la plantilla y layouts con variables y helpers sintéticos, sin bootstrap completo ni base de datos. El cero simula el valor por defecto producido por el modelo; no ejecuta su consulta. La condición de rol es solo de presentación: no verifica autenticación ni autorización. No prueba navegador, persistencia, comedor, integración o responsividad. No se ejecutaron suites previas agotadas. T9 sigue parcial.

`php -l tests/attendance-summary-justified-contract.php` y `php -l views/attendance/index.php`: exit 0, sin errores de sintaxis.
