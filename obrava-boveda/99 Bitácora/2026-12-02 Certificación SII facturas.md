---
tags:
  - obrava
  - bitacora
  - sii
  - certificacion
aliases:
  - Certificación SII 2026-12-02
updated: 2026-12-02
---

# 2026-12-02 · Certificación SII de facturas y guías

## Resultado

La certificación de **facturas 33, notas de crédito 61, notas de débito 56 y guías de despacho 52** quedó aprobada hasta la etapa de **muestras impresas**. El SII solo debe revisar las muestras (1–3 días hábiles) para habilitar la Declaración de Cumplimiento.

| Etapa | TrackID / revisión | Estado |
|---|---|---|
| Set básico (33×4, 61×3, 56×1) | `0265080916` | 8/8 aceptados — REVISADO CONFORME |
| Set guía de despacho (52×3) | `0265081184` | 3/3 aceptados — REVISADO CONFORME |
| Libro de ventas | `0265081282` | Aprobado (LOK) |
| Libro de compras | `0265081280` | Aprobado (LOK) |
| Libro de guías | `0265081284` | Aprobado (LOK) |
| Simulación (33×4, 61×3, 56×1, 52×3) | `0265082022` | 11/11 aceptados — aprobada |
| Intercambio | 3 XML | Confirmado; avanzó a DOCUMENTOS IMPRESOS |
| Muestras impresas | Revisión `281834` (34 PDFs) | POR REVISAR |

## Datos del emisor

- RUT: `78.565.593-1` — OBRAVA SPA.
- Giro: `OTRAS ACTIVIDADES DE VENTA AL POR MENOR EN COMERCIOS NO ESPECIALIZADOS`.
- ACTECO: `471990`.
- Dirección: `AV NUEVA PROVIDENCIA 1945 OF 807`, PROVIDENCIA, SANTIAGO.
- Certificado: Víctor Nicolás Silva Mansilla, RUT `18.558.982-K`, vence `2027-11-25`.
- Ambiente: certificación (Maullín).
- Carátula aceptada: `FchResol = 2026-12-02`, `NroResol = 0`.

## Causas de los rechazos y cómo se corrigieron

### `RCT — Rechazado por Error en Carátula`

Se usaba `FchResol = 2026-11-25`. La fecha correcta en certificación es la **fecha de postulación**: `2026-12-02`. También se alineó la dirección a `AV NUEVA PROVIDENCIA 1945 OF 807`.

### `Folio DTE Anulado` en el set básico

Se ejecutó la etapa `cafs` como proceso separado y después `basico`. Al arrancar `basico`, la librería volvió a pedir CAF; el SII vio 4 folios 33 sin usar, la librería los anuló y luego **reutilizó ese mismo CAF ya anulado**. Todos los documentos cayeron con “Folio DTE Anulado”.

**Regla:** ejecutar cada etapa (`basico`, `guia`, `simulacion`) en un solo proceso. No ejecutar `cafs` antes: esa etapa deja los CAF en disco y el siguiente proceso los anula por falta de cupo.

### Simulación rechazada por folios 56 insuficientes

La simulación incluía los sets opcionales de factura exenta (34) y factura de compra (46), y pedía 4 folios 56. El SII autoriza máximo 3 en esa etapa.

**Regla:** la simulación de OBRAVA usa solo `setBasico` + `setGuiaDespacho` (33, 61, 56, 52). No incluir 34 ni 46: el giro no los usa y el portal no los exigió.

## Estado de la base local

El emisor activo quedó así:

```text
environment       = certificacion
rut_emisor        = 78565593-1
resolucion_fecha  = 2026-12-02
resolucion_numero = 0
direccion_origen  = AV NUEVA PROVIDENCIA 1945 OF 807
```

## Pendiente

1. Esperar la revisión manual de muestras.
2. Ejecutar la Declaración de Cumplimiento (`pe_avance7`).
3. Pasar a producción: CAF reales, `environment = produccion`, resolución real de la empresa.
4. Boletas 39: no se certificaron. La postulación tiene un set de boletas pendiente, pero el plazo de 24 h no empezó porque no se descargó CAF 39. El negocio es solo empresas; dejar boletas fuera salvo decisión contraria.

## Relacionado

- [[Continuación SII 2026-12-03]]
- [[SII y DTE con LibreDTE]]
- [[Checklist de producción]]
