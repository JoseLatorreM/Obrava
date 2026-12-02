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

La página **Admin → Facturación SII → Emisor, Certificado y CAF** permite cargar o renovar el certificado, editar los datos legales y las automatizaciones, y solicitar folios CAF directamente al SII.

## Carga de CAF

`registerCafXml()`:

- Parsea el XML oficial.
- Extrae RUT emisor, tipo de DTE, folio desde/hasta.
- Crea o actualiza el rango con `next_folio = folio_desde`.
- Guarda el XML cifrado.
- Deja auditoría.

Los folios se muestran en **Admin → Folios CAF SII** con rango, próximo folio, disponibles y vencimiento.

### Solicitud directa de folios al SII

Desde **Admin → Facturación SII → Emisor, Certificado y CAF** se puede pedir un CAF nuevo directamente al portal del SII usando el certificado ya cargado, sin intermediarios ni Node.

- **Regla:** solo se permite solicitar cuando el tipo de documento tiene **1 o 0 folios disponibles**. Con 2 o más, la interfaz y `SiiCafRequestService` bloquean la operación para evitar que el SII racione folios o bloquee el timbraje.
- **Implementación:** `SiiCafRequestService` coordina la regla y el registro; `SiiCafSolicitor` replica el formulario del portal y `SiiPortalHttpClient` hace el transporte HTTPS con mTLS. Viven en `app/Services/Sii/Caf/`.
- **Flujo:** sesión con certificado → selección de tipo → confirmación de folio inicial → descarga del XML → `registerCafXml()` → `AuditEvent`.
- **Sesión:** la cookie del SII se reutiliza hasta 90 minutos en `storage/app/private/sii/sessions`. Si la sesión expira o el SII limita las sesiones, se limpia y se informa.
- **Diagnóstico:** el HTML de cada paso se guarda en `storage/app/private/sii/caf-requests/` (no versionado).
- **Tipos habilitados:** 33, 34, 52, 56 y 61.
- **Variables:** `SII_CAF_MAX_FOLIOS`, `SII_CAF_DEFAULT_FOLIOS`, `SII_CAF_REQUEST_TIMEOUT`, `SII_CAF_CONNECT_TIMEOUT`, `SII_CAF_MAX_EXECUTION_SECONDS`.
- Si el SII responde “rango ya autorizado”, se intenta recuperar el XML automáticamente; si no se puede, el mensaje indica descargarlo desde el portal y subirlo.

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
> - **Boletas 39:** el canal REST está implementado; falta probarlo contra `pangal` con un CAF de certificación.
> - **Certificación SII:** en curso (2026-12-02): sets básico y guías conformes, libros aprobados, simulación aprobada e intercambio confirmado. Muestras impresas en revisión manual; falta la Declaración de Cumplimiento.
> - **Reintentos:** el envío tiene 3 reintentos, pero no hay cola ni job programado para reintentar sobres fallidos.
> - **Monitoreo:** no hay alerta automática por folios bajos, certificado por vencer o DTE rechazado (solo señales visuales en el admin).
> - **Resolución:** el número de resolución debe ser > 0 en producción; el default es 0.
> - **Ambiente:** pasar a producción exige cambiar emisor, certificado, CAF y credenciales; no es automático.
> - **Descuentos:** el descuento global de cotización se emite como monto (`$`), no como porcentaje.

> [!todo] Próxima sesión
> La continuación de SII está planificada en [[Continuación SII 2026-12-03]].

## Actualización 2026-12-02 · emisión y datos (bloques A y B)

Se separó `SiiDteService` en piezas con una responsabilidad cada una:

| Servicio | Responsabilidad |
|---|---|
| `SiiEmitterService` | Datos legales, certificado y resolución por ambiente. |
| `SiiCafService` | Carga de CAF con validación y asignación de folios. |
| `SiiDteBuilder` | Payload nativo del SII para 33, 39 y 61. |
| `SiiDteSigner` | Timbre, firma, sobre y PDF tributario/cedible. |
| `SiiInvoicePersister` | Archivos privados y registro de `InvoiceRef`. |
| `SiiDteSender` | SOAP para DTE distintos de boletas. |
| `SiiBoletaHttp` | Transporte HTTP del API REST de boletas. |
| `SiiBoletaAuthService` | Semilla, firma del token y sesión de boletas. |
| `SiiBoletaService` | Envío y consulta de boletas (pangal/rahue). |
| `SiiStatusService` | Consulta y traducción del estado SII. |

Cambios de comportamiento:

- **Boletas 39/41** ya se envían por REST: semilla, token firmado (XML-DSig RSA-SHA1) y multipart a `pangal` (certificación) o `rahue` (producción). El estado se consulta en `apicert`/`api`.
- **Carátula**: en certificación se fuerza `NroResol = 0`; en producción se exige número mayor a 0. `RutReceptor` del sobre es siempre `60803000-K`.
- **Montos**: ya no se adivina neto/bruto por diferencias. `Order::pricesIncludeTax()` usa el origen (`quote_id`): cotización = neto, carrito = bruto. Se envían `Totales` explícitos y `MntBruto` solo cuando corresponde.
- **Descuentos**: se emite `DscRcgGlobal` con el descuento neto de la cotización.
- **Receptor**: para facturas se envía giro, dirección, comuna y ciudad; para boletas, dirección y comuna del emisor cuando no hay datos del cliente.
- **Estado**: `EPR` ya no significa “aceptado” por sí solo. Se usa `resume`/`resumen` (`accepted`, `rejected`, `repairs`) para decidir aceptado, con reparos o rechazado.
- **CAF**: se valida RUT del emisor, ambiente por `IDK` (300 = certificación), vencimiento a 6 meses y que el rango no tenga folios emitidos.
- **Certificado**: límite de 5 MB, contraseña obligatoria y alerta visual si vence en menos de 30 días.
- **PDF**: se genera copia cedible para 33/34/52 y se expone en Admin → Documentos Emitidos.
- **Emisor**: ya no se inventa un RUT (`76123456-0`). Si faltan datos, la emisión se bloquea con un mensaje claro.
- **Migración**: `2026_12_02_000001_add_cedible_pdf_to_invoice_refs.php` agrega `private_cedible_pdf_path`.

Pendiente de los siguientes bloques: jobs de envío/reintento y monitoreo (C), y CLI de certificación (D). El descuento global se emite como monto (`$`), no como porcentaje.

## Actualización 2026-12-02 · certificación SII en curso (33/61/56/52)

Se ejecutó la certificación real en Maullín con el emisor `78.565.593-1` y el certificado de Víctor Silva (`18.558.982-K`). El runner por etapas vive fuera del repositorio (`/tmp/sii-lookup/obrava-cert.mjs`) y el estado en `storage/app/private/sii/certificacion/state/`.

| Etapa | TrackID / revisión | Estado |
|---|---|---|
| Set básico (33×4, 61×3, 56×1) | `0265080916` | REVISADO CONFORME |
| Set guía de despacho (52×3) | `0265081184` | REVISADO CONFORME |
| Libro ventas / compras / guías | `0265081282` / `0265081280` / `0265081284` | Aprobados (LOK) |
| Simulación (33×4, 61×3, 56×1, 52×3) | `0265082022` | Aprobada (11/11) |
| Intercambio | 3 XML | Confirmado; avanzó a DOCUMENTOS IMPRESOS |
| Muestras impresas | Revisión `281834` (34 PDFs) | POR REVISAR (manual, 1-3 días) |

Datos ajustados en el emisor:

- `resolucion_fecha = 2026-12-02` (fecha de postulación) y `resolucion_numero = 0`. Con `2026-11-25` el SII rechazaba la carátula con `RCT`.
- `direccion_origen = AV NUEVA PROVIDENCIA 1945 OF 807`, la que el SII aceptó.
- Los sets opcionales de factura exenta (34) y factura de compra (46) quedaron sin certificar; el giro solo usa 33/61/56/52.

Pendiente:

- Esperar la revisión manual de muestras y ejecutar la Declaración de Cumplimiento (`pe_avance7`). El SII la bloquea hasta aprobar las muestras.
- Antes de emitir en producción: cargar CAF de producción, cambiar `environment` a `produccion` y usar la resolución real de la empresa.

## Guía de despacho (DTE 52)

La guía se emite **antes de la factura**, desde la orden, y la factura 33 la
referencia con `TpoDocRef = 52`.

- **Emisión:** `SiiDteService::issueGuide()`; payload en `SiiGuideBuilder`.
- **Datos de transporte:** `SiiGuideTransport` valida y normaliza
  `TipoDespacho`, `IndTraslado`, patente, RUT del transportista, RUT y nombre
  del chofer, fecha/hora de salida y destino.
- **Persistencia:** `orders.sii_transport` (JSON) guarda los datos usados y
  `orders.invoice_status = guia_emitida`.
- **Requisitos:** CAF 52; si el despacho es por cuenta del emisor
  (`TipoDespacho` 2 o 3) se exigen patente y chofer. El destino se prellena
  desde `shipping_address` y se puede corregir en el formulario.
- **Factura:** `SiiDteReferences` agrega la referencia a la guía vigente y a
  la OC 801.
- **NC 61:** puede referenciar una guía 52 para anularla o corregir su texto.
- **Portal:** la guía aparece junto a los demás DTE con su PDF (tributario y
  cedible) y XML.

Pendiente: guías parciales por orden (hoy es una guía por orden) y catálogo de
transportistas/vehículos (hoy los datos se ingresan por guía).

## Relacionado

- [[Ciclo RFQ → Cotización → Orden]]
- [[Webpay Transbank]]
- [[ADR-004 DTE propio con LibreDTE]]
- [[Checklist de producción]]
