---
tags:
  - obrava
  - referencia
  - estados
aliases:
  - Enums
  - Estados
updated: 2026-12-01
---

# Enums y estados

> [!info] Fuente
> `app/Enums/*.php`, `app/Models/*.php`, `app/Services/QuoteWorkflowService.php`, `app/Services/Rfq/RfqIntakeService.php`.

## Roles internos — `UserRole`

| Valor | Etiqueta |
|---|---|
| `admin` | Administrador OBRAVA |
| `comercial` | Comercial / Comprador |
| `supervisor` | Supervisor Comercial |
| `logistica` | Logística |
| `finanzas` | Finanzas |
| `ventas` | Comercial / Comprador |
| `catalogo` | Catálogo |
| `cliente` | Usuario Empresa / Cliente |

Métodos: `isStaff()`, `canViewRestrictedCosts()`, `canApproveOverrides()`.

## Roles de empresa — `CompanyMemberRole`

| Valor | Etiqueta | Permisos |
|---|---|---|
| `administrador_empresa` | Administrador empresa | RFQ, aprobar, administrar, catálogo |
| `solicitante` | Solicitante | RFQ, catálogo |
| `aprobador` | Aprobador | RFQ, aprobar, catálogo |
| `finanzas` | Finanzas | Solo lectura |
| `lector` | Lector | Solo lectura |

## Tipo de cliente — `CustomerType`

`persona`, `empresa`.

## Estado de empresa — `CompanyStatus`

`pendiente_verificacion` → `activa`; también `suspendida` y `rechazada`.

Solo `activa` habilita precios privados, crédito y publicación de catálogo.

## Método de entrega — `DeliveryMethod`

`retiro`, `despacho`.

## Estado de despacho — `ShippingStatus` (Rev 1.2)

| Valor | Significado |
|---|---|
| `no_aplica` | Retiro en bodega |
| `pendiente_despacho` | Faltan cobertura, tarifa o costo; no se confirma |
| `cotizado` | Despacho cobrado sin condición negociable |
| `negociable` | Sobre el umbral de zona; cargo se mantiene y requiere aprobación de Admin/Dirección |
| `beneficio_aprobado` | Beneficio parcial/total aprobado y contribución validada |
| `beneficio_rechazado` | Condición rechazada; requiere nueva aprobación |

`blocksConfirmation()` bloquea `pendiente_despacho`, `negociable` y `beneficio_rechazado`.

## Estado de stock de oferta — `OfferStockStatus`

`informado`, `disponible_cotizar`, `reservado`, `confirmado`, `desconocido`.

`desconocido` no es elegible para cotización automática.

## Estado de RFQ — `RfqStatus`

| Valor | Etiqueta | Color |
|---|---|---|
| `recibida` | Recibida | info |
| `procesando` | Procesando | info |
| `requiere_aclaracion` | Requiere aclaración | warning |
| `en_revision` | En revisión | warning |
| `cotizada` | Cotizada | success |
| `cerrada` | Cerrada | success |
| `cancelada` | Cancelada | danger |

Transiciones implementadas: `procesando` → `requiere_aclaracion` / `en_revision` → `cotizada`; el resto es operativo.

## Estado de cotización — `QuoteStatus`

| Valor | Etiqueta | Color |
|---|---|---|
| `borrador` | Borrador | warning |
| `nueva` | Nueva | warning |
| `en_revision` | En revisión | warning |
| `emitida` | Emitida | info |
| `enviada` | Emitida | info |
| `aceptada` | Aceptada | success |
| `rechazada` | Rechazada | danger |
| `vencida` | Vencida | danger |
| `sustituida` | Sustituida por nueva versión | danger |

Reglas: `isExpired()` por `valid_until`; `isAcceptable()` exige `emitida`/`enviada`/`nueva`, no vencida y sin orden. Al reemitir, las versiones activas pasan a `sustituida`.

## Estado de orden — `OrderStatus`

| Valor | Etiqueta | Grupo |
|---|---|---|
| `pendiente_validacion` | Pendiente de validación | inicial |
| `pendiente_pago` | Pendiente de pago | inicial |
| `confirmado` | Confirmado | comercial |
| `pagado` | Pagado | comercial |
| `compra_proveedor` | Orden a proveedor | operación |
| `en_preparacion` | En preparación | operación |
| `en_transito` | En tránsito | operación |
| `despachado` | En tránsito | operación |
| `listo_retiro` | Listo para retiro | operación |
| `entrega_parcial` | Entrega parcial | cierre |
| `entregado` | Entregado | cierre |
| `incidencia` | Con incidencia | excepción |
| `cancelado` | Cancelado | excepción |
| `rechazado` | Pago rechazado | excepción |

La orden también usa texto libre en `payment_status` (`pendiente`, `pagado`, `rechazado`, `credito_aprobado`) e `invoice_status` (`pendiente_emision`, `emitida`, `nota_credito`).

## Estados de membresía

`pendiente`, `activa`, `revocada`.

## Estados de pago

`initiated`, `approved`, `rejected`, `aborted`, `timeout`.

## Estados SII de `InvoiceRef`

`firmado_pendiente_envio`, `enviado_sii`, `aceptado_sii`, `aceptado_con_reparos`, `rechazado_sii`, `en_revision_sii`, `error_envio`, `anulado_nc`.

## Estados de sincronización

`running`, `completed`, `failed` (en `sync_runs`).

## Estados de importación de catálogo

`preview`, `imported`.

## Semáforo comercial

`verde` (0–2 días), `amarillo` (3 días), `rojo` (4+ días) desde la emisión de la cotización.

## Relacionado

- [[Ciclo RFQ → Cotización → Orden]]
- [[Reglas comerciales y pricing]]
- [[Modelo de datos]]
