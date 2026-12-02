---
tags:
  - obrava
  - producto
  - glosario
aliases:
  - Glosario
  - Términos
updated: 2026-12-01
---

# Glosario

> [!info] Fuente
> Modelos, enums y servicios en `app/`. Los términos comerciales marcados "por confirmar" no están definidos explícitamente en el repositorio.

## Comercial

| Término | Definición |
|---|---|
| **RFQ** | *Request for Quotation*. Requerimiento de cotización, con folio `RFQ-000000`. |
| **Cotización / Quote** | Documento versionado con folio `COT-000000` y validez. Una nueva emisión sustituye la anterior. |
| **Orden / Order** | Compra comprometida, folio `OBR-000000`. Nace al aceptar una cotización o al pagar el carrito. |
| **OC cliente** | Orden de compra del cliente, única por empresa. Se referencia en el DTE 33 (código 801). |
| **Oferta** | Precio y stock de un proveedor para un producto (`SupplierOffer`). Tiene TTL, MOQ y costo de retiro. |
| **TTL** | Vigencia de una oferta de proveedor. Si vence, no se puede cotizar sin revalidar. |
| **MOQ** | Cantidad mínima de pedido de una oferta. |
| **Stock efectivo** | Stock informado menos el buffer del proveedor. |
| **Costo puesto en operación** | Costo neto × cantidad + costo de retiro. Base para comparar ofertas. |
| **Margen** | Porcentaje sobre el **precio de venta**. Fórmula `P = C / (1 - m)`. |
| **Markup** | Porcentaje sobre el **costo**. OBRAVA no lo usa para fijar precios. |
| **Contribución** | Ingreso neto menos costo de mercadería y costos variables. Se exige monto y porcentaje mínimos. |
| **Precio neto** | Precio sin IVA. El flujo B2B trabaja en neto. |
| **Precio bruto** | Precio con IVA. Lo usa el carrito público. |
| **Precios privados** | Precios B2B visibles solo para empresas verificadas con membresía habilitada. |
| **Override** | Emisión forzada de una cotización pese a bloqueos, autorizada a supervisor con motivo. |
| **Etapa P0/P1/P2** | Roadmap interno: P0 núcleo, P1 logística/facturación avanzada, P2 presupuestos/reportes. |

## Catálogo

| Término | Definición |
|---|---|
| **Producto maestro** | Ficha canónica del catálogo (`Product`), con SKU OBRAVA. |
| **SKU OBRAVA** | Código `OBR-000000`, generado automáticamente si no se indica. |
| **MPN** | *Manufacturer Part Number*, código del fabricante. |
| **GTIN / EAN** | Código de barras internacional. |
| **Homologación** | Unir ofertas equivalentes a un mismo producto maestro por GTIN, marca + MPN o vínculo existente. |
| **Factor de empaque** | Unidades contenidas en la unidad de venta (ej. caja de 50). |
| **Peso volumétrico** | `largo × ancho × alto / 4000` en kg; se usa el mayor entre peso real y volumétrico. |
| **Proveedor autorizado** | Proveedor activo y habilitado para publicar ofertas. |
| **Snapshot** | Copia congelada de datos (precio, política) al emitir un documento. |

## Empresa y accesos

| Término | Definición |
|---|---|
| **Empresa** | Comprador B2B identificado por RUT (`Company`). |
| **Membresía** | Vínculo usuario-empresa con rol, departamento, precios y cupo de aprobación. |
| **Departamento** | Área o centro de costo dentro de la empresa. |
| **Cupo de aprobación** | Monto máximo que un miembro puede aprobar. `null` = sin límite. |
| **Empresa activa** | Empresa seleccionada por un usuario con varias membresías. |
| **Staff** | Usuario interno de OBRAVA (cualquier rol distinto de cliente). |

## Tributario y pagos (Chile)

| Término | Definición |
|---|---|
| **DTE** | Documento Tributario Electrónico del SII. |
| **DTE 33** | Factura Electrónica Afecta. |
| **DTE 39** | Boleta Electrónica. |
| **DTE 61** | Nota de Crédito Electrónica. |
| **CAF** | Código de Autorización de Folios que entrega el SII. |
| **Folio** | Número correlativo autorizado por el SII. |
| **TED** | Timbre Electrónico del DTE. |
| **EnvioDTE** | Sobre XML firmado que contiene uno o más DTE. |
| **TrackID** | Identificador que devuelve el SII al recibir un envío. |
| **Maullín / Palena** | Ambientes de certificación y producción del SII. |
| **Webpay Plus** | Pasarela de pago de Transbank. |
| **POD** | *Proof of Delivery*, comprobante de entrega. |
| **RM** | Región Metropolitana, región de lanzamiento. |

## Relacionado

- [[Modelo de datos]]
- [[Enums y estados]]
- [[Reglas comerciales y pricing]]
