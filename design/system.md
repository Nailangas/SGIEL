# S.G.I.E.L. — sistema institucional sincronizado

Captura de modo claro para propuestas de navegación; no es starter ni certificación. Fuente canónica de tokens de interfaz operativa: `public/style.css:11-43`. `public/kiosk-ui.css:1-8` define un contexto standalone distinto: por ejemplo `--primary-hover: #15391e`, `--surface-alt: #f8fafc`, `--border: #e2e8f0`, radio 10px y sombra diferente; no mezclarlo con los valores operativos. Se excluyen `storage/coverage` y `odd/scratch`: son salidas generadas o scratch, no fuentes canónicas. Modo oscuro existe en ambas fuentes pero no se propone en estos artboards.

## Colores (24)
| Token | Valor | Fuente |
| --- | --- | --- |
| `--primary` | `#1e4d2b` | public/style.css:11-43 |
| `--primary-hover` | `#14361e` | public/style.css:11-43 |
| `--primary-light` | `#eaf2eb` | public/style.css:11-43 |
| `--accent` | `#4a235a` | public/style.css:11-43 |
| `--accent-hover` | `#633078` | public/style.css:11-43 |
| `--accent-light` | `#f5eef8` | public/style.css:11-43 |
| `--amber` | `#d35400` | public/style.css:11-43 |
| `--amber-hover` | `#ba4a00` | public/style.css:11-43 |
| `--bg` | `#F6F4F9` | public/style.css:11-43 |
| `--surface` | `#ffffff` | public/style.css:11-43 |
| `--surface-alt` | `#f1f5f2` | public/style.css:11-43 |
| `--text` | `#1e293b` | public/style.css:11-43 |
| `--text-muted` | `#64748b` | public/style.css:11-43 |
| `--border` | `#E9D5FF` | public/style.css:11-43 |
| `--border-light` | `rgba(74, 35, 90, 0.08)` | public/style.css:11-43 |
| `--border-tint` | `rgba(74, 35, 90, 0.16)` | public/style.css:11-43 |
| `--danger` | `#dc2626` | public/style.css:11-43 |
| `--danger-bg` | `#fee2e2` | public/style.css:11-43 |
| `--danger-text` | `#991b1b` | public/style.css:11-43 |
| `--success` | `#16a34a` | public/style.css:11-43 |
| `--success-bg` | `#dcfce7` | public/style.css:11-43 |
| `--success-text` | `#14532d` | public/style.css:11-43 |
| `--info` | `#0284c7` | public/style.css:11-43 |
| `--info-bg` | `#e0f2fe` | public/style.css:11-43 |

## Radios (3)
| Token | Valor | Fuente |
| --- | --- | --- |
| `--radius-sm` | `8px` | public/style.css:11-43 |
| `--radius` | `12px` | public/style.css:11-43 |
| `--radius-lg` | `1rem` | public/style.css:11-43 |

## Sombras y gradiente (4)
| Token | Valor | Fuente |
| --- | --- | --- |
| `--shadow-sm` | `0 2px 8px -1px rgba(74, 35, 90, 0.06)` | public/style.css:11-43 |
| `--shadow` | `0 4px 20px -2px rgba(74, 35, 90, 0.08)` | public/style.css:11-43 |
| `--shadow-lg` | `0 10px 25px -3px rgba(74, 35, 90, 0.15)` | public/style.css:11-43 |
| `--ginura-gradient` | `linear-gradient(120deg, #1E4D2B 0%, #4A235A 100%)` | public/style.css:11-43 |

## Tipografía y espacio
Pila operativa `-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif`, 0.975rem/1.5 (`public/style.css:90-95`). H1 1.75rem/800, H2 1.35rem/800, H3 1.15rem/800 (`public/style.css:127-150`). Espaciados observados 0.5rem, 0.75rem, 1rem, 1.25rem, 1.5rem, 1.75rem (`public/style.css:103-107,127-150,176-195`); no son custom properties. Kiosco utiliza además `ui-monospace, monospace` para reloj y entrada (`public/kiosk-ui.css`).

## Componentes y estados
Navegación verde suave; activa púrpura/blanco; hover verde/blanco (`public/style.css:176-212`). Botones primarios verdes, entradas y paneles blancos; foco visible púrpura, deshabilitados diferenciados (`public/style.css`, `public/kiosk-ui.css`). Estados de error y éxito combinan fondo y texto correspondientes; añadir texto, no solo color. Las propuestas usan controles de 44px y organización adaptativa como decisiones de maqueta, no tokens existentes.
