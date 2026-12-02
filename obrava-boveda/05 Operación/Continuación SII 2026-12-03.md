---
tags:
  - obrava
  - operacion
  - sii
  - pendientes
aliases:
  - Continuación SII
  - Sesión SII 2026-12-03
updated: 2026-12-02
---

# Continuación SII · certificación de facturas

> [!success] Estado al 2026-12-02
> La certificación de **facturas 33/61/56 y guías 52** está aprobada hasta **muestras impresas**. Solo falta que el SII revise las muestras (1–3 días hábiles) y se declare el cumplimiento.

## Etapas completadas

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

## Cómo retomar

El runner vive fuera del repositorio, en `/tmp/sii-lookup/obrava-cert.mjs`. El estado persistente está en `storage/app/private/sii/certificacion/state/`.

```bash
cd /tmp/sii-lookup
export DATADIR=/tmp/sii-lookup/.data
export SII_FCH_RESOL=2026-12-02
```

Consultar el estado de las muestras (no vuelve a subir nada):

```bash
node obrava-cert.mjs muestras-estado
```

Cuando el portal deje de decir `POR REVISAR`, declarar el cumplimiento:

```bash
node obrava-cert.mjs cerrar
```

Si el SII responde que aún está en `DOCUMENTOS IMPRESOS`, no es un error: todavía no terminó la revisión manual.

### Respaldo del runner

Dejé una copia durable (no versionada) en `storage/app/private/sii/certificacion/backup/`:

- `obrava-cert.mjs`
- `package.json` (fija `@devlas/dte-sii@2.29.1`)
- `data/` (CAFs, sesión y debug del SII)

Si `/tmp/sii-lookup` ya no existe, se reconstruye con:

```bash
mkdir -p /tmp/sii-lookup && cd /tmp/sii-lookup
cp /Users/thomaslanderos/Desktop/Obrava/storage/app/private/sii/certificacion/backup/package.json .
npm install
cp /Users/thomaslanderos/Desktop/Obrava/storage/app/private/sii/certificacion/backup/obrava-cert.mjs .
cp -R /Users/thomaslanderos/Desktop/Obrava/storage/app/private/sii/certificacion/backup/data .data
```

El estado de la certificación (TrackIDs, folios, sesión) vive igualmente en `storage/app/private/sii/certificacion/state/`.

## Reglas que evitaron los rechazos

1. **No ejecutar `cafs` como etapa separada.** Deja los CAF en disco; al arrancar `basico` la librería los anula por falta de cupo y luego reutiliza el CAF anulado, produciendo `Folio DTE Anulado`. Cada etapa debe pedir y usar sus CAF en el mismo proceso.
2. **La simulación usa solo `setBasico` + `setGuiaDespacho`.** Incluir factura exenta (34) y factura de compra (46) exige 4 folios 56 y el SII autoriza 3. El giro solo usa 33, 61, 56 y 52.
3. **Carátula de certificación:** `FchResol = 2026-12-02` (fecha de postulación) y `NroResol = 0`. `2026-11-25` produce `RCT`.
4. **Dirección aceptada:** `AV NUEVA PROVIDENCIA 1945 OF 807`.

## Datos del emisor

- RUT: `78.565.593-1` — OBRAVA SPA.
- Dirección: `AV NUEVA PROVIDENCIA 1945 OF 807`, PROVIDENCIA, SANTIAGO.
- Certificado: Víctor Nicolás Silva Mansilla, RUT `18.558.982-K`, vence `2027-11-25`.
- Ambiente: `certificacion` (Maullín).
- En la base local: `resolucion_fecha = 2026-12-02`, `resolucion_numero = 0`, `environment = certificacion`.

## Pendientes después de la certificación

1. **Declaración de Cumplimiento** cuando el SII apruebe las muestras.
2. **Producción:** cargar CAF reales, cambiar `environment` a `produccion`, usar la resolución real de la empresa y `SII_ENABLED=true`.
3. **Boletas 39:** no se certificaron. La postulación tiene un set de boletas pendiente, pero el plazo de 24 h no empezó porque no se descargó CAF 39. El canal de venta es solo empresas; dejar boletas fuera salvo decisión contraria.
4. Los sets opcionales de **factura exenta (34)** y **factura de compra (46)** quedaron sin certificar; el portal no los exigió para avanzar.

## Archivos y notas clave

- `/tmp/sii-lookup/obrava-cert.mjs` — runner de certificación por etapas (fuera del repo).
- `storage/app/private/sii/certificacion/state/` — estado, TrackIDs, folios usados y anulados.
- `storage/app/private/sii/certificacion/run/` — XML, PDFs, muestras y rastro HTTP.
- `storage/app/private/sii/certificacion/certificado.pfx` y `.cert-password`.
- [[2026-12-02 Certificación SII facturas]] — bitácora detallada.
- [[SII y DTE con LibreDTE]]
- [[Checklist de producción]]

## Reglas para la sesión

- **No** hacer `migrate:fresh` ni borrar datos.
- **No** emitir documentos reales sin certificación y respaldo.
- **No** commitear `.pfx`, `.p12`, CAF ni contraseñas.
- Probar primero en **certificación** (Maullín) y con CAF de prueba.
- Documentar en esta misma nota o en la bitácora lo que se avance.

## Relacionado

- [[2026-12-02 Certificación SII facturas]]
- [[SII y DTE con LibreDTE]]
- [[Checklist de producción]]
- [[2026-12-02 Integración MiniMax]]
