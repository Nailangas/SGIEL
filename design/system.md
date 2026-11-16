# SGIEL — sistema institucional capturado
Fuente única: `public/style.css` (:root claro, body, h1/h2, nav y controles). No es un starter propuesto. Sin importación de iconos externa ni fuentes remotas. Captura acotada al uso de esta maqueta; modo oscuro fuera de alcance.

## Colores (15)
| Token | Valor | Uso / fuente |
| --- | --- | --- |
| `--primary` | `#1e4d2b` | Acción/marca; public/style.css |
| `--primary-hover` | `#15391e` | Hover; public/style.css |
| `--primary-light` | `#eaf2eb` | Contexto; public/style.css |
| `--accent` | `#4a235a` | Selección; public/style.css |
| `--accent-light` | `#f5eef8` | Vistas; public/style.css |
| `--bg` | `#f8f9fa` | Fondo; public/style.css |
| `--surface` | `#ffffff` | Panel; public/style.css |
| `--surface-alt` | `#f1f5f2` | Filas; public/style.css |
| `--text` | `#1e293b` | Texto; public/style.css |
| `--text-muted` | `#64748b` | Metadatos; public/style.css |
| `--border` | `#e2e8f0` | Separador; public/style.css |
| `--danger-bg` | `#fee2e2` | Advertencia; public/style.css |
| `--danger-text` | `#991b1b` | Advertencia legible; public/style.css |
| `--success-bg` | `#dcfce7` | Estado; public/style.css |
| `--success-text` | `#14532d` | Estado legible; public/style.css |

## Radios (3)
| Token | Valor | Fuente |
| --- | --- | --- |
| `--radius-sm` | `6px` | public/style.css |
| `--radius` | `10px` | public/style.css |
| `--radius-lg` | `16px` | public/style.css |

## Sombras (1)
| Token | Valor | Fuente |
| --- | --- | --- |
| `--shadow` | `0 4px 14px rgba(0, 0, 0, 0.07)` | public/style.css |

## Tipografía y composición
Fuente de sistema de body: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif. Body 0.975rem/1.5; h1 1.75rem/700; h2 1.35rem/600. Fuente: public/style.css. Escala de espacios observada: 0.5rem, 0.75rem, 1rem, 1.25rem, 1.5rem, 2rem; no nuevos tokens atribuidos al proyecto.

## Componentes
Navegación envuelta verde suave; ubicación activa púrpura/blanco. Panel blanco con borde superior verde y radio16. Botón primario verde/blanco; secundario blanco/verde. Texto de estados oscuro sobre fondos suaves, nunca solo color. Tablas con encabezado verde y filas alternadas; desborde dentro de región desplazable, no del documento. Foco visible y controles de al menos44px en maqueta. Variantes de diseño no implican extracción productiva de layout.

## Self-check T31
Artboard y muestrario usan únicamente los15 colores anteriores y la pila de sistema capturada. Sin fuentes externas, CDN, imágenes o CSS dependiente. Radios/sombra capturados; dimensiones de rejilla y breakpoints son decisiones de maqueta, no tokens nuevos.
