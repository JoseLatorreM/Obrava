---
tags:
  - obrava
  - adr
  - sii
aliases:
  - ADR-004
updated: 2026-12-01
---

# ADR-004 · DTE propio con LibreDTE

**Estado:** aceptada
**Fecha:** 2026-11

## Contexto

OBRAVA debe emitir facturas y boletas chilenas sin depender de un proveedor cerrado por documento. Se necesita control del folio, del certificado, del XML firmado y del PDF tributario, además de trazabilidad completa.

## Decisión

Implementar la emisión con **LibreDTE Lib Core** dentro del backend:

- Certificado `.pfx` y CAF propios, cifrados en disco privado.
- Timbrado, validación XSD, firma XML-DSig y PDF con PDF417.
- Asignación de folio con bloqueo transaccional.
- Envío a Maullín (certificación) o Palena (producción).
- Persistencia de PDF, XML, sobre, TED y TrackID.
- Nota de crédito 61 con referencia al documento original.

## Consecuencias

**Positivas**

- Control total del documento y del folio.
- Sin costo por documento de un intermediario.
- Trazabilidad y auditoría propias.
- Los XML/PDF quedan disponibles para la empresa.

**Negativas**

- Complejidad técnica y regulatoria alta.
- Hay que certificar ante el SII y mantener CAF/certificados.
- Las boletas requieren un canal REST adicional que **hoy no está implementado**.
- Un error de firma o folio puede dejar documentos inválidos.
- Requiere respaldos estrictos de documentos y certificados.

## Estado actual

- Emisión 33/39/61, firma y PDF: implementado.
- Envío de facturas y notas: implementado.
- Envío de boletas 39: **pendiente** (el servicio rechaza el envío por este canal).
- Certificación formal: no hay evidencia en el repositorio.
- Alertas de folios/certificado: no implementadas.

## Alternativas descartadas

- **Proveedor de facturación electrónica:** menos complejidad, pero costo por documento y dependencia.
- **Solo integrar el portal del SII manualmente:** no escala y rompe la trazabilidad.
- **OpenFactura/otro SaaS:** misma dependencia que la opción anterior.

## Referencias

- `app/Services/Sii/SiiDteService.php`
- `app/Models/SiiEmitter.php`, `app/Models/SiiCaf.php`
- `tests/Feature/SiiAndWebpayIntegrationTest.php`
- [[SII y DTE con LibreDTE]]
