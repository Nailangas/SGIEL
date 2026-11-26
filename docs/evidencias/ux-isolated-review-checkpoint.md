# Revisión nativa de unidades aisladas UX

Corte documental del workspace primario `83b571e`; no es aceptación final. La persona seleccionó `prepare_small_review_units`. Ambos worktrees están registrados en el mismo clon y se preservan; no eliminarlos. Base común `4c3758cffe4b1b51f9f674fba167640f69679122`.

| Unidad | Worktree y rama | Commit y alcance | Resultado |
|---|---|---|---|
| T6 apellido de tutor | `C:/laragon/www/SGIEL-review-tutor`, `review/ux-tutor-surname` | `1d28f25`, 5 archivos, 125 adiciones | Revisión cerrada, ACK y aprobación solo del candidato aislado. |
| T9 autorización de comedor | `C:/laragon/www/SGIEL-review-kitchen`, `review/ux-kitchen-authorization` | `b532918`, 5 archivos, 243 adiciones y 4 eliminaciones, 247 líneas autoradas | Revisión en `reviewing`, sin aprobación: admisión bloqueada por el proveedor. |

T6 usa los cinco blobs exactos de `50bca78`. T9 conserva los archivos propios del checkpoint y solo tres ediciones de rol en configuración; se verificó la diferencia por hash. Excluye las adiciones de ruta de memoria anual y preserva el checkpoint. La aprobación T6 no se transfiere al checkpoint primario completo ni cierra T6.

## Unidad posterior de evidencia aislada

Procedencia comunicada por el parent, sin nueva ejecución en esta consolidación: commit `245a1d757dcb9e3f508ea932c8acd0c81151e0dc`, base `f3e0cfb92399a957b606fb834d6a88c74332136a`, 9 archivos, 313 adiciones y 8 eliminaciones; incluye documentación y pruebas aisladas de auditoría 8/8, tutores 13/13 y disponibilidad 10/10. La revisión nativa `review-a1892cf06662159f` terminó CLOSED con ACK exacto exitoso y autoridad consumida; objetivo `sha256:b8769cec1000fc87ec4e3edc59f8b7a61f65b092d1307c6b417001fd60e68c69`, dos ejecuciones de modelo host, lentes de riesgo y fiabilidad. Su aprobación alcanza exclusivamente esta unidad, no el checkpoint original, T7/T10 completos ni comedor. El antiguo assessment no disponible no describe esta unidad posterior; permanece la historia y los límites de otras fuentes.

El riesgo nativo fue alto por proceso/sink del harness. El verifier independiente `mwxh0juv`, mediante inspección estática/lint, no encontró brecha concreta de bootstrap privado ni base real; señaló limpieza excepcional CGI sin finally, cobertura de auditoría solo de los extremos 0001/0055 y no de los 55 marcadores, límite 1001 en lugar de 1000, y `proc_close` sin comprobar. No hubo runtime independiente ni repetición; estas observaciones no amplían la cobertura de las pruebas aisladas.

## Linajes y límite actual

- T6 `review-b3189e901e37220a`: objetivo `sha256:3568504c4aaab2bee9a6984aa6db54025c149a0f0076bdfd5e9a74e271ec576c`, lentes riesgo y fiabilidad, sin hallazgos consultivos devueltos. Autoridad de esa ejecución consumida.
- T9 `review-3c53e46fc5832858`: tres lentes riesgo, legibilidad y fiabilidad. Riesgo admitido 1/3; legibilidad rechazada por `subject_hash_binding_mismatch`. STATUS fresco ofreció exactamente legibilidad y fiabilidad restantes; la continuación produjo resultados nuevos una vez, pero legibilidad volvió a rechazarse por la misma causa, con cero admisiones nuevas y total 1/3. Hash de sujeto esperado: `sha256:153bb4040f916f3bab8bea462c9414609ab2949d0c73239ba4f5d3fe73df364b`.
- El rechazo es fallo de transporte/admisión del proveedor, no hallazgo de código ni defecto grave de fuente demostrado. No hubo ACK, recuperación, reset ni abandono de T9. Preservar artefactos rechazados en metadata Git nativa sin leerlos, reescribir hashes ni reproducir bytes.

## Continuidad

Síntoma público relacionado: tracker #6001 y corrección integrada #6295; la versión estable 5.0.0 precede esa corrección, según consulta pública previa de solo lectura. Esto no demuestra por sí solo que resuelva este caso. La persona difirió comedor para el final; no se publicó reporte, ni se hizo reintento o reset de revisión. No realizar reintento automático, contacto ni publicación remota. Una sesión posterior del parent solo puede reanudar STATUS nativo ante nueva acción humana o del proveedor, no por reintento especulativo. La disponibilidad nativa existe: el antiguo bloqueo de ruta `odd` fue resuelto y permanece como historia, no explica el rechazo actual.

T4 sigue parcial y bloqueada por dependencias. No se repitieron pruebas funcionales ni se reiniciaron presupuestos: permanecen los límites agotados y las pruebas faltantes S5, S6 y demás unidades. Este corte no modifica fuente, pruebas, ramas, commits, base real ni migraciones; no implica push ni entrega certificada.
