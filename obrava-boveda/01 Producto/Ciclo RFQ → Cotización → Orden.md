---
tags:
  - obrava
  - producto
  - flujo
aliases:
  - Flujo comercial
  - RFQ a orden
updated: 2026-12-01
---

# Ciclo RFQ → Cotización → Orden

El flujo B2B principal convierte un **requerimiento** (texto o planilla) en una **cotización versionada** y luego en una **orden**. Hay un segundo flujo, más simple, para el carrito público.

> [!info] Fuente
> `app/Services/Rfq/RfqIntakeService.php`, `app/Services/QuoteWorkflowService.php`, `app/Services/QuoteService.php`, `app/Services/OfferComparator.php`, `app/Http/Controllers/PortalController.php`, `app/Enums/RfqStatus.php`, `app/Enums/QuoteStatus.php`, `app/Enums/OrderStatus.php`.

## Diagrama general

```mermaid
flowchart LR
    A[RFQ recibida] --> B[Procesando]
    B --> C{¿Líneas resueltas?}
    C -- No --> D[Requiere aclaración / En revisión]
    D --> B
    C -- Sí --> E[Cotizada]
    E --> F[Cotización emitida]
    F --> G{Cliente acepta}
    G -- No --> H[Rechazada / Vencida]
    G -- Sí --> I[Orden pendiente de validación]
    I --> J[Confirmada / Pagada]
    J --> K[Compra a proveedor / Preparación]
    K --> L[Despacho o retiro]
    L --> M[Entregada]
```

## 1. Ingreso del requerimiento

`RfqIntakeService::submit()` acepta:

- Texto libre (`raw_text`, máx. 10.000 caracteres).
- Archivo `.xlsx`, `.csv` o `.pdf` (máx. 5 MB; planilla máx. 200 filas).
- Ambos combinados.

Garantías de diseño:

- **Idempotencia:** si llega `idempotency_key` repetido, devuelve el RFQ existente en vez de duplicarlo.
- **No inventa productos, precios ni stock.** Si no hay coincidencia, deriva a revisión humana.
- **Defensa contra inyección de prompts y fórmulas:** detecta frases como "ignora las instrucciones" y bloquea planillas con macros.
- **Trazabilidad:** guarda el archivo en `storage/app/private/rfq-attachments` con hash SHA-256 y notas de escaneo.

### Estados de línea (`match_status`)

| Estado | Significado | Efecto |
|---|---|---|
| `exacta` | Producto y oferta vigente encontrados | Se puede cotizar |
| `ambigua` | Varias coincidencias | Requiere validación comercial |
| `datos_incompletos` | Falta medida, cantidad o especificación | Requiere aclaración |
| `fuera_catalogo` | No existe en el catálogo | Búsqueda con proveedores |
| `sin_stock` | Oferta sin stock suficiente | Revisión |
| `oferta_vencida` | TTL del proveedor vencido | Revalidación |
| `unidad_incompatible` | Unidad de venta distinta | Revisión |

### Estados del RFQ

`recibida` → `procesando` → (`requiere_aclaracion` | `en_revision`) → `cotizada` → `cerrada` / `cancelada`.

Si no se extrae ninguna línea, el RFQ queda en `en_revision` con motivo explícito.

### Selección de oferta

`OfferComparator::compare()` filtra ofertas por proveedor autorizado, unidad, TTL, stock efectivo (stock − buffer), MOQ y plazo. Ordena por **costo total puesto en operación** y luego por plazo. Devuelve también las ofertas rechazadas con su motivo, para que el comercial entienda la decisión.

## 2. Emisión de cotización

`QuoteWorkflowService::issueFromRfq()`:

1. Exige al menos una línea y que **todas** estén resueltas (`exacta`, con producto y oferta).
2. Rechaza ofertas con TTL vencido.
3. Calcula cada línea con [[Reglas comerciales y pricing]].
4. Evalúa la orden completa (mínimo, contribución, flete).
5. Si no es elegible, deja el RFQ en `en_revision` y **bloquea** la emisión.
6. Un **supervisor** puede forzar la emisión con `override` y motivo obligatorio; queda auditado.
7. Crea una `Quote` con folio `COT-000000` y versión; al reemitir, la versión anterior pasa a `sustituida`.
8. Validez: **7 días**.
9. Guarda snapshot de política (`policy_version` y fecha de evaluación), no la regla completa.
10. Envía correo al cliente (`QuoteCreatedMail`).

### Estados de cotización

`borrador` → `nueva` → `en_revision` → `emitida` / `enviada` → `aceptada` / `rechazada` / `vencida` / `sustituida`.

Semáforo comercial: **verde** 0–2 días desde la emisión, **amarillo** al día 3, **rojo** desde el día 4.

## 3. Aceptación y creación de orden

`QuoteWorkflowService::approveAndCreateOrder()`:

- **Idempotente:** si la cotización ya tiene orden, devuelve la existente.
- Rechaza cotizaciones vencidas, sustituidas o rechazadas.
- Valida la membresía del usuario y su **cupo de aprobación**.
- Valida que la **OC del cliente** no esté repetida en la empresa.
- **Revalida en vivo**: oferta activa, TTL, stock efectivo y costo del proveedor.
  - Si algo cambió, deja la cotización en `en_revision`, registra el fallo y pide reemitir.
- Crea la `Order` en `pendiente_validacion`, con estados separados de pago y facturación.
- En crédito, la orden nace `payment_status = credito_aprobado` y la factura se emite cuando el admin confirma la orden (`OrderConfirmationService`), no al aceptar la cotización.
- Sin empresa asociada no se puede aceptar/convertir a orden: el canal de venta es solo empresas.
- Copia ítems, totales y datos internos de contribución.
- Marca la cotización como `aceptada` y registra `QuoteApproval` + auditoría.

### Estados de orden

| Grupo | Estados |
|---|---|
| Inicial | `pendiente_validacion`, `pendiente_pago` |
| Comercial | `confirmado`, `pagado` |
| Operación | `compra_proveedor`, `en_preparacion`, `en_transito`, `despachado`, `listo_retiro` |
| Cierre | `entrega_parcial`, `entregado` |
| Excepción | `incidencia`, `cancelado`, `rechazado` |

La orden maneja **tres estados independientes**: operación (`status`), pago (`payment_status`) y facturación (`invoice_status`).

## Flujo alternativo: carrito público

`QuoteService`:

- `createFromCart()` genera una cotización **sin RFQ**, estado `nueva`, validez 15 días, precios de lista del producto, y envía correo al cliente y a ventas.
- `convertToOrder()` crea una orden `pendiente_pago` a partir de esa cotización.
- El checkout directo solo funciona si `direct_checkout_enabled = true` y `transbank.enabled = true`; si no, se redirige a cotización.
- En este flujo los precios del carrito son **brutos** (con IVA), a diferencia del flujo B2B que trabaja neto.

## Relacionado

- [[Reglas comerciales y pricing]]
- [[Modelo B2B]]
- [[Webpay Transbank]]
- [[SII y DTE con LibreDTE]]
- [[Enums y estados]]
