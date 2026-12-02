---
tags:
  - obrava
  - diseno
  - accesibilidad
aliases:
  - Accesibilidad
  - Responsive
updated: 2026-12-01
---

# Accesibilidad y responsive

El sitio está construido **mobile-first** con Tailwind y usa HTML semántico en los layouts principales. Hay buenas bases (foco visible, etiquetas, navegación por teclado), pero no se ha ejecutado una auditoría formal.

> [!info] Fuente
> `resources/views/layouts/app.blade.php`, `resources/views/layouts/portal.blade.php`, `resources/views/layouts/partials/*`, `resources/views/components/*`, `resources/css/app.css`.

## Lo que ya está

### Semántica

- `header`, `nav`, `main`, `footer`, `aside`, `section`, `article`.
- `html lang="es"` en el sitio público y `es-CL` en el portal.
- Títulos jerárquicos `h1`/`h2`/`h3` por página.
- Tablas con `thead`, `th` y `tbody`.

### Teclado y foco

- Regla global `:focus-visible` con outline de 3 px y offset.
- Botones y enlaces son elementos nativos.
- El menú móvil se abre/cierra con botón real (no solo hover).
- Selector de empresa con `label` accesible.

### Etiquetas

- `aria-label` en logos, botones de menú, navegación principal y menú del portal.
- `sr-only` en el buscador del portal y el selector de empresa.
- `alt` descriptivo en logos y en imágenes de producto.
- Placeholder de imagen con texto ("Imagen técnica pendiente").

### Estados

- Mensajes con `role="status"` y `role="alert"`.
- Estados de disponibilidad con texto, no solo color.
- Errores de formulario listados con texto.

## Responsive

| Breakpoint | Comportamiento |
|---|---|
| `< 768px` | Menú hamburguesa, buscador bajo el logo, grids de 1 columna |
| `768px+` | Buscador en navbar, menús completos |
| `1024px+` | Sidebar del portal fija, grids de 2–4 columnas |
| `1280px+` | Contenedor `max-w-7xl` centrado |

Patrones:

- Sidebar del portal se desliza desde la izquierda con overlay.
- Tablas usan scroll horizontal en pantallas pequeñas.
- El portal oculta el buscador de topbar en móvil y lo deja en catálogo.
- Botones y campos tienen tamaños táctiles razonables (≥ 40 px).

## Riesgos detectados

> [!warning] Sin auditoría formal
> 1. **No hay "saltar al contenido"** (skip link) en los layouts.
> 2. Textos `text-white/55` y `text-white/70` sobre azul pueden no alcanzar contraste AA en cuerpos pequeños.
> 3. El menú móvil no gestiona foco ni `aria-expanded`.
> 4. El overlay del sidebar no tiene `aria-hidden` ni cierre con Escape.
> 5. No hay `aria-live` en actualizaciones Livewire (carrito, búsqueda, chat BRAVO).
> 6. Los formularios no siempre asocian error a campo con `aria-describedby`/`aria-invalid`.
> 7. No hay pruebas automáticas de accesibilidad (axe, Lighthouse) ni revisión con lector de pantalla.
> 8. El modo oscuro no está implementado en el sitio público; el admin sí lo soporta.

## Recomendaciones

1. Agregar skip link y `main#contenido`.
2. Revisar contraste con herramienta y subir opacidades mínimas a 70–80 %.
3. Gestionar foco del menú móvil y cerrar con Escape.
4. Incorporar `aria-expanded`, `aria-controls` y `aria-hidden`.
5. Envolver regiones Livewire en `aria-live="polite"`.
6. Estandarizar el markup de campos con errores.
7. Ejecutar Lighthouse/axe en inicio, catálogo, producto, portal y checkout.

## Relacionado

- [[Sistema de diseño V4.2]]
- [[Componentes y patrones]]
- [[QA y pruebas]]
