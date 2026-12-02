---
tags:
  - obrava
  - diseno
  - componentes
aliases:
  - Componentes
  - Patrones UI
updated: 2026-12-01
---

# Componentes y patrones

La interfaz se compone con Blade, componentes anónimos, Livewire y clases utilitarias de Tailwind 4. No hay librería de componentes externa ni Design System empaquetado: los patrones viven en las vistas.

> [!info] Fuente
> `resources/views/components/*`, `resources/views/layouts/**`, `resources/views/livewire/**`, `resources/views/portal/**`, `resources/views/inicio/inicio.blade.php`.

## Componentes Blade

### Botón

```blade
<x-button variant="primary" size="md" href="{{ route('rfq.public.create') }}">
    Cotizar
</x-button>
```

| Variante | Estilo |
|---|---|
| `primary` | Fondo amarillo, texto azul |
| `secondary` | Fondo azul, texto blanco |
| `outline` | Borde azul 2 px |
| `ghost` | Sin fondo, hover niebla |

Tamaños: `sm`, `md`, `lg`. Soporta `href` (renderiza `<a>`) o `type` (renderiza `<button>`).

### Badge

```blade
<x-badge variant="success">Disponible</x-badge>
```

Variantes: `neutral`, `azul`, `amarillo`, `success`, `danger`.

### Tarjeta de producto

`x-product-card`:

- Imagen o placeholder con isotipo.
- Categoría y SKU mono.
- Nombre enlazado a la ficha.
- Si hay precio visible: precio neto, unidad, IVA y disponibilidad.
- Si no: "Precio B2B empresas verificadas" y CTA **Cotizar**.
- Acciones: agregar al carrito (Livewire) o cotizar, más "Ficha".

## Layouts

| Layout | Uso | Particularidad |
|---|---|---|
| `layouts.app` | Web pública | Navbar + footer + flash de estado/error + Livewire. |
| `layouts.portal` | Portal Empresa | Sidebar + topbar + banner de empresa pendiente + errores. |
| `layouts.admin` (Filament) | Admin | Tema propio. |
| Vistas de auth/registro | Formularios | Layout propio, sin navbar pública. |

## Componentes Livewire

| Componente | Patrón |
|---|---|
| `product-search-bar` | Input de búsqueda con sugerencias. |
| `cart-counter` | Contador reactivo en navbar. |
| `add-to-cart-button` | Agrega producto; deshabilita mientras procesa (`wire:loading.attr`). |
| `catalog-browser` | Filtros, orden y paginación. |
| `cart-manager` | Cantidades, eliminación y totales. |

## Patrones de página

### Cabecera de sección

- Etiqueta mono pequeña.
- Título display grande.
- Subtítulo en acero.
- CTA amarillo a la derecha.

### Tabla operativa

- Contenedor blanco con borde y `overflow-x-auto`.
- Cabecera `bg-[#F8FAFC]`, mayúsculas, 12 px, tracking amplio.
- Filas con hover.
- Códigos (folio, SKU, RUT) en mono.
- Estado como badge o texto en negrita.

### Formularios

- Grid responsive de 1–3 columnas.
- Labels visibles, `required`, `maxlength`, `autocomplete` cuando aplica.
- Errores de validación listados al inicio del portal y por campo en formularios públicos.
- Mensajes flash: verde (status) y rojo (error).

### Estados

| Estado | Implementación |
|---|---|
| Éxito | Banner verde o amarillo con `role="status"`. |
| Error | Banner rojo con `role="alert"`. |
| Vacío | Bloque centrado con título y explicación (tablas y listados). |
| Cargando | Botones deshabilitados con `wire:loading`; no hay skeletons. |
| Pendiente | Banner azul/amarillo de empresa en revisión. |
| Próximamente | Badge mono `P1`/`P2` + tarjeta explicativa. |

## Componentes de IA

### Chat BRAVO

- Burbuja de usuario a la derecha (amarillo) y de BRAVO a la izquierda (blanco con avatar).
- Historial con scroll automático y estado "BRAVO está analizando…".
- Chips de sugerencia para empezar.
- Botón "Limpiar conversación".
- Aviso de verificación humana y límites de seguridad.

### Búsqueda IA de catálogo

- Tarjeta con input en lenguaje natural, badge `IA` o `Búsqueda directa`.
- Estado de carga en el botón ("Buscando…").
- Resumen de interpretación y grilla de resultados con precio, stock y CTA a requerimiento.
- Estado vacío con enlace al Cotizador.

### Estado de IA

`AiStatus::enabled()` decide entre "IA activa" y "Modo determinístico". Se usa en Resumen, Cotizador y páginas de BRAVO. **El proveedor y el modelo no se muestran al cliente**; son datos internos de operación.

## Navegación

- Navbar pública: catálogo, cotizar, empresas, conócenos, contacto y CTA de cuenta.
- Sidebar del portal: 12 ítems (incluye configuración), con badges de etapa.
- Footer: categorías, plataforma B2B, contacto y legal.
- Breadcrumbs: no implementados de forma sistemática.

## Convenciones de contenido

- Español de Chile, tono directo y técnico.
- "Cotizar" en lugar de "comprar" cuando no hay precio público.
- "Requerimiento" para RFQ en la UI; "RFQ" se reserva para el backoffice.
- Montos con `number_format(..., 0, ',', '.')` y prefijo `$`.
- Fechas `d/m/Y`.

## Deuda de UI

> [!note] Oportunidades
> - No hay componentes para tabla, card, alerta ni formulario: se repiten clases en cada vista.
> - Faltan skeletons y spinners consistentes.
> - No hay breadcrumbs ni paginación unificada.
> - El portal usa colores hex directos en muchas vistas en vez de tokens.
> - No hay modo oscuro en el sitio público.

## Relacionado

- [[Sistema de diseño V4.2]]
- [[Accesibilidad y responsive]]
- [[Web pública]]
