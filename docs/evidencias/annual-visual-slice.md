# Corte visual anual: evidencia y límites

## Alcance de revisión
- S2: contraste anual oscuro con `body.dark-mode` y `[data-theme="dark"]`: texto principal `#F8FAFC`, secundario `#CBD5E1`, aviso preventivo `rgba(245, 158, 11, 0.14)` y texto `#FDE68A`.
- El modal de previsualización se monta fuera de la raíz anual; sus clases requieren cobertura propia. La hoja A4 aprobada conserva fondo `#FFFFFF` y texto `#111827` en ambos temas.
- S3, corte visual compartido: controles de encabezado de `38px` y `padding-right: 16px` a `1366px`. La revisión funcional completa de roles no se presume.
- El CSS compartido de trabajo contiene también cambios de Personnel/Infant; el padre seleccionará únicamente el alcance anual para staging.

## Evidencia previa comunicada
- Fixture sintético de vista previa anual en navegador: 12 combinaciones y 4 comprobaciones del modal; contrato estructural: 6 comprobaciones.
- Previsualización de rol: 32 comprobaciones; UI: 20; asistencia: 3. Son resultados previos comunicados, no una ejecución nueva de esta unidad documental.
- El bloqueo independiente anterior del modal se resolvió. El timeout del verificador completo antiguo corresponde a Personnel posterior, no a este corte.

## Límites
- No se certifican todos los componentes o estados ni la autenticación completa en producción. S2 y S3 permanecen parciales; el padre verificará este corte de nuevo.
- Sin acceso a base productiva ni migraciones; no se afirma cobertura ni legibilidad universal del 100%.
- El primer corte de reapertura fue comprometido en `5759093`, revisado y aprobado con acuse consumido `review-9ce2e16df6995f13`; el corte visual es el siguiente pendiente.
