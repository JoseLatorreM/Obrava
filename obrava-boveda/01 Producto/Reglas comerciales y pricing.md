---
tags:
  - obrava
  - producto
  - pricing
aliases:
  - Pricing
  - Motor de precios
  - Reglas de precio
updated: 2026-12-01
---

# Reglas comerciales y pricing

Toda la política comercial es **parametrizable en base de datos** (Spatie Settings, grupo `site`). No hay umbrales fijos en el código: los defaults se cargan por migración y se editan en el admin.

> [!info] Fuente
> `app/Services/PricingEngine.php`, `app/Models/PriceRule.php`, `app/Settings/SiteSettings.php`, `database/settings/2026_11_26_000000_add_p0_commercial_settings.php`, `app/Filament/Pages/ManageSiteSettings.php`.

## Fórmula de precio

```
P = C / (1 - m)
```

- `C` = costo neto del proveedor (`supplier_offers.net_cost`).
- `m` = margen objetivo en fracción (se limita a 0–95 %).
- **Nunca** se usa markup (`C × (1 + m)`); confundirlos distorsiona el margen real.
- Luego se aplica el descuento: `precio_neto = round(P × (1 - d))`, con `d` limitado a 0–90 %.
- El descuento se aplica **antes** de validar mínimo de compra y contribución.
- Los montos se guardan como enteros CLP; se redondea a peso.

Ejemplo: costo $10.000, margen 20 %, descuento 10 % → P = 12.500 → precio final 11.250.

## Precedencia de reglas

`PricingEngine::resolveRule()` elige la regla activa, vigente y con `min_qty <= cantidad`, ordenando por:

1. **Alcance** (`scopeRank`, menor gana):
   - `company_product` = 10
   - `product` = 20
   - `category_supplier` = 30
   - `category` = 40
   - `supplier` = 50
   - `global` = 100
2. **Prioridad** (menor número gana).
3. **Versión** (mayor gana).

Ventana de vigencia: `valid_from` / `valid_until`. Una regla inactiva o fuera de ventana no participa.

## Cálculo de una línea

`calculateLine()` devuelve: costo unitario, margen objetivo, descuento, precio neto antes y después de descuento, total neto de línea, costo de línea, margen realizado, regla aplicada y versión de política.

Si no hay regla aplicable, usa `default_target_margin_percent` (20 % por defecto).

## Evaluación de la orden

`evaluateOrder()` calcula:

| Concepto | Fórmula |
|---|---|
| Productos netos | Suma de líneas netas |
| Costo mercadería | Suma de costos netos |
| Ingreso neto | Productos + flete cobrado |
| IVA | `round(ingreso neto × IVA %)` |
| Total bruto | Ingreso neto + IVA |
| Contribución neta | Ingreso neto − costo mercadería − costos variables |
| Contribución % | Contribución / ingreso neto × 100 |
| Margen bruto % | (productos − costo) / productos × 100 |

Costos variables considerados: retiro por proveedor, flete absorbido, comisión de pago y otros.

### Bloqueos comerciales

La orden **no** es elegible para emisión automática si:

- No alcanza el **pedido mínimo** sobre la base configurada (`net` o `gross`).
- Alguna línea queda **bajo costo**.
- No alcanza la **contribución mínima** en monto o porcentaje.
- La contribución es negativa o cero.

Cada bloqueo se devuelve como texto en `blocking_reasons` y se registra en el RFQ como excepción.

### Flete gratis

Se ofrece cuando la región de entrega coincide con `launch_region` (RM por defecto) **y** el monto supera el umbral. El operador es configurable (`>` por defecto; también `>=`). Si no se cumple la contribución mínima, el flete gratis se desactiva.

## Defaults vigentes

| Parámetro | Default | Nota |
|---|---:|---|
| IVA | 19 % | `site.tax_rate` |
| Precios públicos | Desactivado | El flujo es cotización B2B |
| Checkout directo | Desactivado | Se redirige a cotización |
| Pedido mínimo | $50.000 | Base neta por defecto |
| Base de umbrales | `net` | Sin ratificar (`thresholds_base_approved = false`) |
| Flete gratis RM | > $99.999 | Región de lanzamiento RM |
| Margen objetivo base | 20 % | Si no hay regla |
| Contribución mínima | $5.000 y 8 % | Ambos deben cumplirse |
| Versión de política | 1 | Se guarda como snapshot |

> [!warning] Base de umbrales sin ratificar
> `thresholds_base_approved` existe y arranca en `false`. La migración indica que la base neta/bruta de los umbrales está **sujeta a validación de Dirección**. No cambiar la base sin ratificación comercial.

## Crédito

`Company::hasApprovedCredit($monto)` exige **todo** lo siguiente:

- Empresa en estado `activa`.
- `credit_enabled`.
- `credit_cash_approved`.
- `credit_tax_file_reviewed`.
- `credit_limit > 0` y `monto <= credit_limit`.

Si se cumple, la cotización usa "Crédito comercial N días"; si no, "Contado / transferencia o pago verificado".

## Reglas por proveedor y catálogo

- La comparación de ofertas usa **costo total puesto en operación**: `costo neto × cantidad + costo de retiro`, y desempata por plazo.
- Solo participan proveedores activos y autorizados para publicación.
- Se rechazan ofertas con TTL vencido, unidad incompatible, MOQ no alcanzado, stock insuficiente o marcadas para revisión.
- `refreshMasterPublishedSnapshot()` recalcula precio y stock del producto maestro con la mejor oferta vigente.

## Dónde se administra

- **Admin → Configuración → Políticas y datos** (`ManageSiteSettings`): precio público, checkout, mínimos, margen, contribución, flete, región, IVA y aviso de despacho. Cada guardado deja un evento de auditoría.
- **Admin → Reglas Comerciales → Reglas de precio** (`PriceRuleResource`): alcance, prioridad, margen, descuento, cantidades y vigencia.

## Relacionado

- [[Ciclo RFQ → Cotización → Orden]]
- [[Catálogo y sincronización]]
- [[ADR-003 Precio por margen real]]
- [[ADR-002 Configuración comercial en BD]]
