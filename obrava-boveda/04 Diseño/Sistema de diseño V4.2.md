---
tags:
  - obrava
  - diseno
  - marca
aliases:
  - Sistema de diseño
  - Diseño V4.2
  - Tokens
updated: 2026-12-01
---

# Sistema de diseño V4.2

Identidad "Industrial Tech / Geometría de conexión": azul profundo, amarillo de seguridad, acero y superficies claras. La fuente de verdad declarada es el **Kit web V4.2** (`obrava-tokens.css` / `tokens.json`) y el `MANUAL_DE_MARCA.md`, que **no están versionados** en este repositorio.

> [!info] Fuente
> `resources/css/app.css`, `resources/views/layouts/app.blade.php`, `resources/views/layouts/portal.blade.php`, `resources/views/components/*`, `public/images/brand/**`, `resources/css/filament/admin/theme.css`.

## Tokens

| Token | Valor | Uso |
|---|---|---|
| `--ob-navy` | `#0B1F3B` | Azul principal, texto, fondos oscuros |
| `--ob-yellow` | `#F4C542` | CTA, acentos, borde superior del footer |
| `--ob-yellow-hover` | `#E9B834` | Hover de CTA |
| `--ob-steel` | `#64748B` | Texto secundario |
| `--ob-white` | `#FFFFFF` | Superficies |
| `--ob-surface` | `#F8FAFC` | Fondo general |
| `--ob-text` | `#0B1F3B` | Texto principal |
| `--ob-border` | `#CBD5E1` | Bordes y divisores |
| `--ob-radius` | `8px` | Radio base |
| `--ob-space` | `8px` | Grilla de espaciado |

En Tailwind 4 se exponen como colores `obrava-azul`, `obrava-amarillo`, `obrava-acero`, `obrava-grafito`, `obrava-superficie`, `obrava-niebla` y `obrava-linea`.

## Tipografía

| Rol | Fuente | Dónde |
|---|---|---|
| Texto | **Inter** (400–800) | Todo el sitio |
| Display | **Inter Display** (fallback Inter) | Títulos |
| Campaña | **Roboto Condensed** 700 | Etiquetas de campaña |
| Mono | **IBM Plex Mono** | SKU, folios, RUT, datos técnicos |

Los títulos usan `font-extrabold` y `tracking-tight`. Los datos identificatorios (SKU, folio, RUT) van en mono para lectura operativa.

> [!warning] Carga de fuentes
> El sitio público carga Inter, Roboto Condensed e IBM Plex Mono desde **Bunny Fonts**; el portal desde **Google Fonts**. `@fontsource/montserrat` está instalado pero **no se usa**. Conviene unificar la carga y quitar la dependencia muerta.

## Layout público

- Navbar sticky azul en dos filas: logo, buscador, acceso y carrito; segunda fila de navegación.
- Menú móvil desplegable con Alpine.
- Barra de estado y error bajo el navbar.
- Contenido en `max-w-7xl` con padding `4/6/8`.
- Footer azul con borde superior amarillo de 4 px, cuatro columnas y barra legal.

## Hero V4.2

La clase `.ob-hero-v42` construye la geometría de marca:

- Fondo azul.
- Banda diagonal azul más clara a la derecha.
- Banda amarilla diagonal inferior.
- Ambas con `transform: skewX(-29deg)` y `pointer-events: none`.

El hero de inicio usa tipografía display de hasta 7xl y contraste blanco/amarillo.

## Portal

- Sidebar fija azul de 72 (18 rem) con logo, empresa activa, selector multiempresa y 11 secciones.
- Ítem activo: fondo amarillo, texto azul.
- Etapas (`Vender`, `P1`, `P2`, `SII`) como micro-badges mono.
- Topbar blanca con título, buscador y CTA "+ Cotizar requerimiento".
- Fondo `#F8FAFC`, tarjetas blancas con borde `#CBD5E1`.

## Admin

- Tema Filament propio en `resources/css/filament/admin/theme.css`.
- Tipografía Inter, primario azul `#0B1F3B`, warning amarillo `#F4C542`.
- Logo claro/oscuro según tema, favicon propio.

## Componentes base

- `x-button`: variantes `primary` (amarillo), `secondary` (azul), `outline`, `ghost`; tamaños `sm`, `md`, `lg`.
- `x-badge`: variantes `neutral`, `azul`, `amarillo`, `success`, `danger`.
- `x-product-card`: imagen, categoría, SKU, nombre, precio o CTA de cotización, disponibilidad.
- Clases de prosa: `.prose-obrava` para contenido CMS.

## Accesibilidad visual

- Foco visible global: `outline: 3px solid #c58c00` con offset 2 px.
- Selección de texto amarilla en el portal.
- Estados con texto, no solo color.
- Contraste alto azul/blanco y azul/amarillo.

## Activos de marca

```
public/images/brand/
├── logos/      Horizontal_compacto_azul.svg, Horizontal_compacto_claro.svg,
│               Horizontal_Color_fondo_azul.svg
├── isotipo/    Isotipo_Color_claro.svg
├── banners/
└── bravo/      (personaje/mascota BRAVO)
```

## Relacionado

- [[Componentes y patrones]]
- [[Accesibilidad y responsive]]
- [[Web pública]]
- [[Portal empresarial]]
