---
tags:
  - obrava
  - producto
  - despacho
  - politica
aliases:
  - Política de despacho Rev 1.2
  - TEC 01 Rev 1.2
updated: 2026-12-02
---

# Política de despacho · Rev 1.2

**Documento:** OBRAVA.CL / Soluciones Industriales · REV 1.2 · 02.12.2026
**Autor:** TEC 01 · José y Tomás · actualización técnica
**Estado:** vigente. Sustituye **únicamente** las reglas de despacho de las revisiones 1.0 y 1.1, incluidas gratuidad automática, convenios sin mínimo y umbrales de $50.000 / $100.000. Las restantes reglas de rentabilidad flexible siguen vigentes.

## Regla

**Despacho cobrado por defecto.** El umbral no libera el cargo: solo marca la condición como **NEGOCIABLE** y el cargo se mantiene hasta aprobación de Dirección.

| Zona / condición | Umbral neto CLP | Acción |
|---|---:|---|
| RM estándar | > $99.990 | Negociable |
| RM extendida (ej. Tiltil) | > $149.990 | Negociable |
| Resto / servicio especial | Cotización | Cobrar según tarifa |

- Base: **mercadería elegible neta después de descuentos**, sin IVA ni despacho.
- Comparación **estricta (`>`)**.
- Umbrales **editables** por administración.
- Cobertura y costo deben validarse.
- **Tiltil es referencia de zona extendida**, no confirmación de servicio.

## Regla de backend y aceptación

1. Validar cobertura, restricciones y costo. Si faltan datos: **`PENDIENTE_DESPACHO`**.
2. Cotizar despacho **cobrado por defecto**.
3. Si `V` supera el umbral de zona, marcar **`NEGOCIABLE`**; mantener el cargo hasta aprobación de Dirección.
4. Simular descuento de despacho **parcial o total** y recalcular contribución.
5. Si no cumple **$10.000 por pedido** o las autorizaciones de margen vigentes, **no confirmar**.
6. Guardar **versión, zona, tarifa, beneficio, costo, aprobador y snapshot**. Los cambios invalidan la aprobación pendiente.

## Convenios

- No permitir que reglas heredadas de gratuidad automática o de umbral `$0` omitan el nuevo control.
- Acuerdos futuros requieren **aprobación expresa, vigencia y respeto de compromisos ya aceptados**.

## Configuración

- **Administrador configurable; no hardcodear.**
- Referencias del documento: **JSON Rev 1.2** y **casos de despacho adicionales CSV** (aún no incorporados al repositorio).
- Control documental: revisión incremental; conservar versiones anteriores.
- Este documento **no modifica código productivo ni tarifas reales** por sí mismo.

## Implementación (2026-12-02)

- `shipping_zones` con RM estándar, RM extendida y resto/servicio especial; umbrales, tarifa, costo, cobertura, comunas y `requires_quote` editables en **Admin → Reglas Comerciales → Zonas de despacho**.
- `ShippingPolicyService`: resuelve zona por región/comuna, calcula `V` neto, exige tarifa y costo, y asigna `PENDIENTE_DESPACHO`, `COTIZADO` o `NEGOCIABLE`. El cargo siempre se mantiene.
- `ShippingApprovalService`: simulación de beneficio, aprobación/rechazo por Admin, recálculo de contribución y bloqueo bajo $10.000.
- Campos de snapshot en `quotes` y `orders`: zona, tarifa, beneficio, costo logístico, aprobador y `shipping_snapshot`.
- Acciones de Filament en cotizaciones: **Resolver despacho pendiente**, **Simular beneficio**, **Aprobar despacho** y **Rechazar despacho**.
- `Quote::isAcceptable()` y `approveAndCreateOrder()` bloquean la confirmación mientras el despacho esté pendiente, negociable o rechazado.
- Cotizaciones y órdenes anteriores se migran como `Legacy Rev 1.1` para respetar compromisos ya aceptados.

> [!warning] Antes de cotizar
> Las zonas se crean con tarifa y costo vacíos. Mientras no se configuren, toda cotización de despacho queda `PENDIENTE_DESPACHO`. Completar primero **Zonas de despacho**.

## Puesta en marcha

```bash
php artisan migrate --force
php artisan settings:clear-cache   # si SETTINGS_CACHE_ENABLED=true
```

Migraciones nuevas:

- `database/migrations/2026_12_03_000003_create_shipping_zones_table.php`
- `database/migrations/2026_12_03_000004_add_shipping_policy_fields.php`
- `database/settings/2026_12_03_000002_update_shipping_policy_settings.php`

Después: cargar tarifa y costo reales en cada zona y, si corresponde, agregar Tiltil a **RM extendida**. Las cotizaciones y órdenes antiguas quedan como `Legacy Rev 1.1`.

## Brecha contra la implementación actual (2026-12-02)

| Tema | Hoy | Rev 1.2 |
|---|---|---|
| Cargo de despacho | `shipping_cost` queda en $0 salvo edición manual; el motor no recibe tarifa | Cobrado por defecto según zona/tarifa |
| Umbral | Un solo `free_shipping_threshold` (default $99.999) y operador `>`/`>=` | Dos umbrales por zona (RM estándar $99.990 / extendida $149.990), comparación estricta |
| Efecto del umbral | `free_shipping_candidate` y `free_shipping_applied` | Solo `NEGOCIABLE`; el cargo se mantiene |
| Zonas | Solo `launch_region` (RM por región) | RM estándar, RM extendida y resto/servicio especial |
| Comuna de entrega | No existe campo estructurado; solo región y dirección libre | Necesaria para distinguir RM extendida |
| Datos faltantes | No hay estado | `PENDIENTE_DESPACHO` |
| Descuento de despacho | No existe simulación ni aprobación | Beneficio parcial/total, recálculo de contribución y aprobador |
| Snapshot | `price_rule_snapshot` sin zona/tarifa/beneficio | Snapshot completo por versión |
| Contribución mínima | $5.000 y 8 % | $10.000 por pedido (más autorizaciones de margen) |
| Convenios | No hay modelo | Aprobación expresa, vigencia y no omisión del control |
| Mensajes al cliente | “Candidato a despacho gratis” | Debe reflejar despacho cobrado y condición negociable |

## Archivos afectados (estimación)

- `app/Services/PricingEngine.php`
- `app/Services/QuoteWorkflowService.php`
- `app/Settings/SiteSettings.php` y `app/Filament/Pages/ManageSiteSettings.php`
- `app/Models/Quote.php`, `app/Models/Order.php`, `app/Models/Rfq.php`
- `app/Http/Controllers/PortalController.php` y validación del cotizador
- `resources/views/portal/cotizador/cotizador.blade.php`
- `resources/views/portal/catalogo/catalogo.blade.php`
- `resources/views/portal/cotizaciones/detalle.blade.php`
- `resources/views/cotizacion/pdf.blade.php`
- Nuevas migraciones de zonas, campos de despacho y snapshot
- Posible `app/Services/Shipping/ShippingPolicyService.php` y administración de zonas
- Tests de aceptación de despacho

## Pendiente de definir antes de implementar

1. JSON Rev 1.2 y CSV de casos de despacho.
2. Listado de comunas de RM extendida (¿solo Tiltil o más?).
3. Fuente de tarifas reales por zona y si dependen de peso/cubicaje.
4. Rol exacto que aprueba `NEGOCIABLE` (¿solo Admin/Dirección o también Supervisor?).
5. Si el mínimo de contribución pasa de $5.000 a $10.000 o coexisten ambos.
6. Si los convenios se implementan en esta fase o después.
7. Tratamiento de cotizaciones y órdenes ya aceptadas (mantener reglas anteriores).

## Relacionado

- [[Reglas comerciales y pricing]]
- [[Ciclo RFQ → Cotización → Orden]]
- [[Capa de datos]]
- [[Portal empresarial]]
