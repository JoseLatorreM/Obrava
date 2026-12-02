---
tags:
  - obrava
  - integraciones
  - sii
  - dte
aliases:
  - SII
  - DTE
  - Facturación electrónica
updated: 2026-12-01
---

# SII y DTE con LibreDTE

Emisión propia de **Documentos Tributarios Electrónicos** chilenos usando LibreDTE: timbrado (TED), validación de esquema, firma XML-DSig, sobre EnvioDTE, envío a Maullín/Palena y consulta de estado.

> [!info] Fuente
> `config/sii.php`, `app/Services/Sii/SiiDteService.php`, `app/Models/SiiEmitter.php`, `app/Models/SiiCaf.php`, `app/Models/InvoiceRef.php`, `app/Filament/Pages/ManageSiiSettings.php`, `app/Filament/Resources/InvoiceRefResource.php`, `database/migrations/2026_11_30_000001_create_sii_dte_tables_and_upgrade_invoices.php`.

## Configuración

```dotenv
SII_ENABLED=false
SII_ENVIRONMENT=certificacion        # certificacion | produccion
SII_EMITTER_RUT=
SII_EMITTER_RAZON_SOCIAL=
SII_EMITTER_GIRO=
SII_EMITTER_ACTECO=466302
SII_EMITTER_DIRECCION=
SII_EMITTER_COMUNA=
SII_EMITTER_CIUDAD=
SII_RESOLUCION_FECHA=2026-01-01
SII_RESOLUCION_NUMERO=0
SII_AUTO_ISSUE_ON_PAYMENT=false
SII_AUTO_SEND_TO_SII=false
```

Con `SII_ENABLED=false`, el módulo de facturas del portal muestra un aviso y las descargas responden 404.

## Requisitos operativos

1. **Emisor** con RUT, razón social, giro, ACTECO, dirección, comuna y resolución.
2. **Certificado digital** `.pfx`/`.p12` del representante legal, vigente.
3. **Folios CAF** cargados por tipo de DTE y ambiente.
4. Ambiente correcto: **certificación** (Maullín) o **producción** (Palena).

El emisor se crea automáticamente desde `config('sii.*')` si no existe uno activo.

## Carga de certificado

`uploadCertificate()`:

- Abre el `.pfx` con la contraseña.
- Rechaza certificados vencidos o aún no vigentes.
- Extrae RUT titular, nombre del sujeto y fecha de vencimiento.
- Guarda el archivo en `storage/app/private/sii/certs` y la contraseña cifrada.
- Deja auditoría.

La página **Admin → Facturación SII → Emisor y Firma Digital** permite cargar o renovar el certificado y editar los datos legales y las automatizaciones.

## Carga de CAF

`registerCafXml()`:

- Parsea el XML oficial.
- Extrae RUT emisor, tipo de DTE, folio desde/hasta.
- Crea o actualiza el rango con `next_folio = folio_desde`.
- Guarda el XML cifrado.
- Deja auditoría.

Los folios se muestran en **Admin → Folios CAF SII** con rango, próximo folio, disponibles y vencimiento.

## Emisión de DTE

`issueFromOrder()`:

1. Evita duplicados: si ya existe un DTE 33/34/39 no anulado, lo devuelve.
2. Resuelve el tipo: **33** si hay empresa/RUT, **39** si es persona natural.
3. Exige certificado y folio CAF disponible.
4. **Asigna folio con bloqueo** (`lockForUpdate`) para evitar colisiones concurrentes.
5. Construye el payload: emisor, receptor, ítems, despacho y referencia 801 si hay OC.
6. **Timbra, valida XSD, firma, valida la firma y renderiza el PDF tributario** con PDF417.
7. Genera y valida el sobre EnvioDTE.
8. Guarda PDF, XML y sobre en disco privado.
9. Crea `InvoiceRef` con montos, receptor, estado `firmado_pendiente_envio` y TED.
10. Si `auto_send_to_sii` y no es boleta, transmite automáticamente.

Montos: para DTE 33 usa neto; para 39 usa bruto. El servicio detecta si los ítems están en neto o bruto comparando la suma con el subtotal.

### Tipos soportados por el servicio

| Tipo | Documento | Uso |
|---|---|---|
| 33 | Factura Electrónica Afecta | Empresas con RUT. |
| 39 | Boleta Electrónica | Personas naturales. |
| 61 | Nota de Crédito | Anulación o corrección. |

`SiiCaf` reconoce además 34, 52, 56 y 61 para folios, pero el flujo de emisión implementado es 33/39/61.

## Envío al SII

`sendToSii()`:

- Exige el sobre firmado.
- Rechaza DTE 39: **las boletas usan el canal REST de boletas**, no implementado en este servicio.
- Usa el ambiente del emisor y hasta 3 reintentos.
- Guarda `TrackID`, estado `enviado_sii` y fecha.
- Deja auditoría.

## Consulta de estado

`checkSiiStatus()` mapea la respuesta:

| Respuesta SII | Estado local |
|---|---|
| `EPR`, `DOK`, `ACEPTADO` | `aceptado_sii` |
| `RLV`, `REPARO` | `aceptado_con_reparos` |
| `RCH`, `DNK`, `RECHAZADO`, `RSC` | `rechazado_sii` |
| Otros | `en_revision_sii` |

## Nota de crédito (DTE 61)

`issueCreditNote()`:

- Códigos de referencia: **1** anula, **2** corrige texto, **3** corrige montos.
- Referencia el documento original (tipo, folio, fecha).
- Emite y firma igual que una factura.
- Si el código es 1, marca la factura original como `anulada` / `anulado_nc` y la orden como `nota_credito`.

## Dónde se opera

- **Admin → Documentos Emitidos (DTE):** PDF, XML, enviar al SII, consultar TrackID y emitir nota de crédito.
- **Portal → Facturas:** descarga de PDF/XML por la empresa dueña, con auditoría.
- La emisión automática se dispara al aprobar el pago si está configurada.

## Pruebas

`tests/Feature/SiiAndWebpayIntegrationTest.php` emite un DTE 33 XSD-válido, firmado, desde una orden pagada con Webpay, y luego una nota de crédito 61. Requiere extender el núcleo de LibreDTE. No se ejecutó en esta documentación.

## Riesgos y pendientes

> [!warning] Antes de certificar
> - **Boletas 39:** falta el envío por el canal REST de boletas; hoy solo se timbran/firman y quedan pendientes de envío.
> - **Certificación SII:** no hay evidencia en el repositorio de sets de prueba, libros de compras/ventas ni declaración de cumplimiento.
> - **Reintentos:** el envío tiene 3 reintentos, pero no hay cola ni job programado para reintentar sobres fallidos.
> - **Monitoreo:** no hay alerta por folios bajos, certificado por vencer o DTE rechazado.
> - **Resolución:** el número de resolución debe ser > 0 en producción; el default es 0.
> - **Ambiente:** pasar a producción exige cambiar emisor, certificado, CAF y credenciales; no es automático.

> [!todo] Próxima sesión
> La continuación de SII está planificada en [[Continuación SII 2026-12-03]].

## Relacionado

- [[Ciclo RFQ → Cotización → Orden]]
- [[Webpay Transbank]]
- [[ADR-004 DTE propio con LibreDTE]]
- [[Checklist de producción]]
