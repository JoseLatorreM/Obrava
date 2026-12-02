---
tags:
  - obrava
  - adr
  - pricing
aliases:
  - ADR-003
updated: 2026-12-01
---

# ADR-003 · Precio por margen real

**Estado:** aceptada
**Fecha:** 2026-11 (P0)

## Contexto

El negocio necesita garantizar rentabilidad por operación, no solo un porcentaje sobre el costo. Usar markup (`costo × (1 + m)`) produce márgenes reales distintos a los esperados y complica la conversación comercial.

## Decisión

Calcular el precio con:

```
P = C / (1 - m)
```

- `m` es el margen objetivo sobre el **precio de venta**.
- Se limita a 0–95 % para evitar infinitos y precios absurdos.
- El descuento se aplica después y antes de validar mínimos.
- Se calcula el **margen realizado** por línea y la **contribución** de la orden.
- Se bloquea la emisión si hay líneas bajo costo o contribución insuficiente.

La regla se resuelve por alcance, prioridad y versión ([[Reglas comerciales y pricing]]).

## Consecuencias

**Positivas**

- El margen objetivo se cumple sobre el precio final.
- Los descuentos no destruyen la contribución sin que el sistema lo advierta.
- Permite reglas por empresa, producto, categoría o proveedor.
- Los costos y márgenes internos quedan ocultos.

**Negativas**

- Comunicar margen vs markup requiere formación comercial.
- Los redondeos a peso pueden desviar décimas del margen.
- Depende de costos de proveedor actualizados y vigentes (TTL).
- El snapshot guarda la versión de política, no la regla completa; reproducir un cálculo histórico exige la regla vigente en esa fecha.

## Reglas asociadas

- El descuento se aplica antes de validar mínimo y contribución: un descuento puede volver no elegible una orden.
- El flete gratis no aplica si la contribución es insuficiente.
- Una línea bajo costo bloquea la emisión automática; solo un supervisor puede forzarla con motivo.

## Alternativas descartadas

- **Markup fijo:** no garantiza margen.
- **Precio manual por producto:** no escala y pierde trazabilidad.
- **Margen sobre costo:** mismo problema que markup.

## Referencias

- `app/Services/PricingEngine.php`
- `app/Models/PriceRule.php`
- `tests/Feature/AcceptanceP0Test.php` (AC03, AC04)
- [[Reglas comerciales y pricing]]
