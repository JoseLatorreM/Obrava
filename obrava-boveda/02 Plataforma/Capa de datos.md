---
tags:
  - obrava
  - plataforma
  - datos
aliases:
  - Base de datos
  - Esquema
updated: 2026-12-01
---

# Capa de datos

La base se construye con migraciones incrementales. Hay **38 modelos** y **46 tablas** propias (además de las de Laravel). El dinero se guarda como **entero CLP**, los estados como `string` casteado a enum y los datos sensibles se cifran o se ocultan de la serialización.

> [!info] Fuente
> `database/migrations/*.php`, `database/settings/*.php`, `app/Models/*.php`.

## Grupos de tablas

### Identidad y plataforma

| Tabla | Contenido |
|---|---|
| `users` | Nombre, email, password, rol, tipo de cliente, RUT, razón social, giro, teléfono, empresa activa, cargo, 2FA y passkeys. |
| `password_reset_tokens` | Tokens de recuperación. |
| `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | Infraestructura Laravel. |
| `settings` | Configuración por grupo/llave en JSON (política comercial). |
| `passkeys` | Credenciales WebAuthn. |
| `ai_conversations` | Conversación BRAVO por usuario + empresa; título, último mensaje y metadata. |
| `ai_messages` | Mensajes user/assistant con metadata de modelo, latencia y tokens. |

### Catálogo

| Tabla | Claves |
|---|---|
| `api_sources` | `driver` (`mock`/`rest`), `credentials` **cifradas**, `settings` JSON. |
| `categories` | Jerárquicas (`parent_id`), slug único, destacada. |
| `brands` | Nombre y slug único. |
| `products` | `obrava_sku` único, `mpn`, `gtin`, unidad, empaque, norma, logística (peso/dimensiones), `content_hash`, `locked_fields`, precio oculto. |
| `product_images` / `product_attributes` | Galería y especificaciones. |
| `sync_runs` | Historial de sincronizaciones API. |

### Comercio

| Tabla | Claves |
|---|---|
| `addresses` | Libreta de direcciones del usuario. |
| `carts` / `cart_items` | Carrito por token y usuario. |
| `quotes` / `quote_items` | Cotización versionada; totales netos, snapshot de política e internos ocultos. |
| `orders` / `order_items` | Orden con estados de operación, pago y facturación; `sii_transport` guarda patente, transportista, chofer y destino de la guía 52. Incluye snapshot de despacho (zona, tarifa, beneficio, costo y aprobador). |
| `shipping_zones` | Zonas de despacho configurables: código, región, comunas, umbral neto, tarifa al cliente, costo logístico, cobertura y si requiere cotización manual. |
| `payments` | Transacciones Webpay (token, buy order, autorización, respuesta) y transferencias bancarias (pagador, fecha, referencia, comprobante privado, verificación y motivo de rechazo). |
| `pages` / `contact_messages` | Contenido institucional y formulario de contacto. |

### B2B

| Tabla | Claves |
|---|---|
| `companies` | RUT normalizado único, estado, direcciones, crédito, ejecutivo, verificación. |
| `departments` | Nombre único por empresa. |
| `memberships` | Rol, departamento, visibilidad de precios, visibilidad de facturas (`can_view_invoices`), cupo, invitación, revocación. |
| `suppliers` | Código único, estado comercial/técnico, driver, TTL, buffer, retiro, autorización de publicación, **empresa vinculada única**. |
| `supplier_offers` | Único por `(supplier_id, external_sku, location)`; costo oculto, stock, MOQ, TTL, logística de origen. |
| `product_equivalences` | Equivalencias aprobadas entre productos. |
| `price_rules` | Alcance, prioridad, margen, descuento, mínimos, vigencia, versión. |

### RFQ y documentos

| Tabla | Claves |
|---|---|
| `rfqs` | Folio, empresa, contacto, canal, entrega, estado, `idempotency_key` única, metadata. |
| `rfq_lines` | Texto original, cantidad, producto/oferta seleccionada, `match_status`, confianza, errores. |
| `rfq_attachments` | Archivo privado, MIME, tamaño, SHA-256, escaneo. |
| `quote_approvals` | Aceptación, bloqueo por revalidación y OC. |
| `shipments` | Código único, transportista, guía, ETA, POD privado. |
| `invoice_refs` | DTE: tipo, folio, montos, estado SII, TrackID, rutas privadas (tributaria, cedible, XML y sobre), TED, referencias. |

### Operación y control

| Tabla | Claves |
|---|---|
| `audit_events` | Append-only, sin `updated_at`; el modelo prohíbe editar y borrar. |
| `webhook_events` | Único por `(provider, event_id)`, hash del payload y estado. |
| `catalog_imports` | Preview y resultado de cargas masivas por empresa. |
| `sii_emitters` | Emisor, certificado cifrado, resolución, automatización. |
| `sii_cafs` | Rango de folios por ambiente, tipo y RUT; XML cifrado; `next_folio`. |

## Relaciones clave

```mermaid
erDiagram
    USERS ||--o{ MEMBERSHIPS : tiene
    COMPANIES ||--o{ MEMBERSHIPS : agrupa
    COMPANIES ||--o{ RFQS : solicita
    RFQS ||--o{ RFQ_LINES : contiene
    RFQS ||--o{ QUOTES : genera
    QUOTES ||--o{ QUOTE_ITEMS : contiene
    QUOTES ||--|| ORDERS : convierte
    ORDERS ||--o{ ORDER_ITEMS : contiene
    ORDERS ||--o{ PAYMENTS : paga
    ORDERS ||--o{ SHIPMENTS : despacha
    ORDERS ||--o{ INVOICE_REFS : factura
    SUPPLIERS ||--o{ SUPPLIER_OFFERS : ofrece
    PRODUCTS ||--o{ SUPPLIER_OFFERS : recibe
    PRODUCTS ||--o{ PRICE_RULES : tarifa
```

## Decisiones de esquema

- **Montos enteros:** evita errores de punto flotante en CLP. El IVA y los totales se calculan y redondean en servidor.
- **Estados como string + enum:** legibles en base y validados en PHP.
- **Unicidad como defensa:** RUT de empresa, folio+versión de cotización, OC por empresa, event_id de webhook, SKU de proveedor por ubicación.
- **Datos internos ocultos:** `Product.price`, `SupplierOffer.net_cost`, `Quote.internal_*`, `Order.internal_*`, rutas privadas y credenciales están en `$hidden`.
- **Cifrado en reposo:** credenciales de APIs, certificado `.pfx`, contraseña del certificado y XML de CAF.
- **Sin soft deletes:** las entidades se desactivan (`is_active`) o se revierten por estado; la auditoría conserva el historial.
- **Snapshot de política:** la cotización guarda `policy_version` y fecha, no la regla completa. Si se necesita reconstruir el cálculo exacto, hoy no alcanza.

## Migraciones

| Orden | Migración | Aporte |
|---|---|---|
| 1 | `0001_01_01_*` | Users, cache, jobs. |
| 2 | `2022_12_14_083707` | Tabla `settings`. |
| 3 | `2026_11_24_000001` | Campos de cliente en `users`. |
| 4 | `2026_11_24_000002` | Catálogo y sync. |
| 5 | `2026_11_24_000003` | Comercio, carrito, cotización, orden, pagos, páginas. |
| 6 | `2026_11_24_110830/31` | 2FA y passkeys. |
| 7 | `2026_11_26_000001` | Núcleo B2B P0 (21 tablas/alteraciones). |
| 8 | `2026_11_27_000001` | Venta de empresas y logística. |
| 9 | `2026_11_30_000001` | DTE SII y upgrade de facturas. |
| 10 | `2026_12_02_000001` | Copia cedible del PDF tributario. |
| 11 | `2026_12_02_000002` | Datos de transporte de la guía 52 en `orders.sii_transport`. |
| 12 | `2026_12_02_000003` | `memberships.can_view_invoices` y backfill para administrador/finanzas. |

Los settings se cargan con `database/settings/2026_11_26_000000_add_p0_commercial_settings.php` (Spatie) al ejecutar `php artisan migrate`.

## Relacionado

- [[Modelo de datos]]
- [[Arquitectura general]]
- [[Seguridad y permisos]]
