# Paridad administrativa de Directora y SuperAdmin

## Specs

- S1 — «las directoras son las superadmin, no deberia haber diferencias, ambos roles deben ver y controlar todo. actualmente es asi, modifica donde se diga lo contrario.»

## Tasks

- T1 — S1: núcleo web, alias, permisos y navegación; implementado y verificado localmente donde observó el parent; fundamentos en `71d86e4` con revisión aprobada según el parent, sin aprobación independiente completa de navegación o paridad global. La prueba aislada de fundamentos cubre únicamente política administrativa y middleware (27 comprobaciones).
- T2 — S1: guardas administrativas de informes, evidencia y asistencia; implementado y verificado localmente donde observó el parent; cobertura independiente incompleta; commit pendiente.
- T3 — S1: permisos restantes de dominio, incluidos medicina y personal; PARCIAL, bloqueado en frontera clínica. Lista de espera en `ab624ac`, con verificación independiente y aprobación nativa comunicadas por el parent. Archivo/lote: pruebas locales 4, 49 y 69 PASS sobre árbol sucio; contrato de vista de matriculación falla tres comprobaciones (código 1). Candidato aislado aún no verificado; depende de conexiones en `index.php`, `models/InfantBatch.php` y `models/InfantMatriculation.php`. `MedicalRecord`, `controllers/MedicalController.php` y `views/medical/` siguen retenidos por revisión `4e6a91`; paridad clínica no aplicada. Otros modelos clínicos requieren evaluación. Resto pendiente.
- T4 — S1: matriz independiente, regresiones y documentación; PARCIAL, cobertura y revisión pendientes; commit pendiente. Verificación y entrega de la funcionalidad bloqueadas; no desplegada.

## Log

- Checkpoint posterior de respaldo, no entrega ni aceptación de fuentes: HEAD informado `17d167a`; nuevos commits `7c22d1a`, `71d86e4`, `ab624ac`, `bfbb30a`, `60d4fc6`, `65762cf`, `17d167a`. Origin 38 detrás tras fetch anterior (31 más siete); sin push.
- `review-f59e30329324699c`: escalada `unknown_causality`, `R3-001`, `native_stop_required`, no aprobada. Recuperación autorizada por humano devolvió `native-input-required` con seis campos exactos requeridos, sin mutación; no se ejecutó reset ni recuperación. Esto actualiza, sin borrar, el historial inferior.
- Infante: intento independiente nuevo expresamente autorizado falló en setup con 0 probes por omitir tres untracked; guarda de corrección denegó reset/clean, sin rerun automático. Los 22/13/67 PASS anteriores no son prueba del candidato aislado exacto. Kiosco: 53, paridad 19 y bloqueo nativo de cuenta 14 PASS independientes; fail-closed limitado, no estrés. S1 sigue incompleto.
- `gh` no encontrado; reporte de defecto autorizado no presentado, sin operaciones GitHub. Para el respaldo Git se excluyen fuentes clínicas retenidas, secretos, `nul`, `.worktrees/` y capturas desconocidas; el responsable selecciona y hace el commit.

- T3/S1 parcial, edición de infante: diagnóstico por componente aisló el encabezado (66 PASS, 1 FAIL); el layout aporta otro `h1` y la vista el título con ayuda anidada. Corregido el test para exigir exactamente un título directo coincidente sin retirar los demás observables; sin cambios de producto. Después 67 PASS, paridad infante 22 y custodia administrativa 13 PASS, lint correcto, códigos 0 y stderr vacío. No se ejecutó custodia legacy; revisión independiente y riesgos 2/3 pendientes, sin afirmar S1 global.

- L1 — «las directoras son las superadmin, no deberia haber diferencias, ambos roles deben ver y controlar todo. actualmente es asi, modifica donde se diga lo contrario.»
- L2 — Autorización técnica: conservar cuenta activa, sesión y CSRF; Admin genérico, Auxiliar y roles pedagógicos no se convierten en administradores. Separar función operacional Directora de permiso administrativo. `Usuario::fetch` ya aliasa el rol Directora a SuperAdmin; `DirectorPolicy::isDirector` identifica actualmente la función activa de personal: no usarlo para convertir a todo el personal en Directora.
- La solicitud abarca permisos de todas las áreas; no es ampliación de alcance. Dividir en unidades revisables de hasta 400 líneas escritas, con revisión separada de riesgos 2 y 3. Superficies candidatas iniciales T1, no autorizadas por este documento: `models/Usuario.php`, `middleware/AuthMiddleware.php`, `models/DirectorPolicy.php` y posible nuevo `models/AdminAccessPolicy.php`; derivar navegación y pruebas antes de autorizar cada unidad.
- Revisión vinculada `4e6a91`: STATUS actual `correction_required`, `scope_changed`, acción recover manual. Forecast más reciente: binding disponible para selección untracked prevista; no se presentó selección, no hay autoridad de mutación ni recuperación ejecutada. ASSESS fue unassessable por declaración explícita de untracked; INSPECT exclude ready no inició por candidato incompleto que mezclaba clínica y omitía untracked. No hay nuevo resultado de revisión. Presupuesto original 125 líneas cambiadas; corrección lógica 63 restantes. No editar clínica retenida; migraciones 041–044 no aplicadas en DB real, sin despliegue ni S1 completo.
- Riesgos 2/3 siguen siendo candidatos por el alcance amplio y requieren evaluación nativa y cobertura independiente. Cuenta activa, sesión y CSRF se conservan; `DirectorPolicy` sigue identificando la función operacional.
