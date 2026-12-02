---
tags:
  - obrava
  - plataforma
  - arquitectura
aliases:
  - Arquitectura
updated: 2026-12-01
---

# Arquitectura general

Monolito **Laravel** organizado por capas: rutas → middleware → controladores → servicios → modelos Eloquent. No hay capa de repositorios ni API separada; el frontend es Blade + Livewire + Tailwind, y el backoffice es Filament.

> [!info] Fuente
> `bootstrap/app.php`, `routes/web.php`, `routes/admin.php`, `app/Http/Controllers`, `app/Services`, `app/Models`, `app/Jobs`, `routes/console.php`.

## Capas

```mermaid
flowchart TD
    R[Rutas web / admin] --> M[Middleware de sesión, seguridad y membresía]
    M --> C[Controladores HTTP]
    C --> S[Servicios de dominio]
    S --> E[Modelos Eloquent]
    E --> DB[(Base de datos)]
    C --> V[Vistas Blade / Livewire]
    S --> X[Integraciones: Webpay, SII, HTTP]
    S --> A[AuditLogger]
    J[Jobs] --> S
    SCH[Scheduler] --> J
```

| Capa | Responsabilidad | Ejemplos |
|---|---|---|
| Rutas | Entrada pública, portal y admin | `routes/web.php`, `routes/admin.php` |
| Middleware | Sesión, CSRF, cabeceras, membresía, staff | `SecurityHeadersMiddleware`, `EnsureActiveCompanyMembership`, `EnsureUserIsStaff` |
| Controladores | Validación HTTP, autorización, orquestación | `PortalController`, `CheckoutController`, `CompanyRegistrationController` |
| Servicios | Reglas de negocio reutilizables | `PricingEngine`, `QuoteWorkflowService`, `RfqIntakeService`, `SiiDteService` |
| Modelos | Persistencia, relaciones, casts, reglas de instancia | `Company`, `Product`, `Quote`, `Order` |
| Vistas | Presentación | Blade, componentes, Livewire |
| Jobs | Trabajo asíncrono | `SyncApiCatalogJob`, `SyncApiStockJob` |
| Scheduler | Tareas periódicas | sync catálogo diario, stock cada 15 min |

## Servicios de dominio

| Servicio | Responsabilidad |
|---|---|
| `PricingEngine` | Reglas de precio, margen, descuento, contribución y flete. |
| `OfferComparator` | Selección de la mejor oferta por costo puesto en operación y plazo. |
| `QuoteWorkflowService` | Emisión versionada de cotizaciones, override y conversión a orden con revalidación. |
| `QuoteService` | Cotización simple desde carrito y PDF. |
| `RfqIntakeService` | Ingesta de RFQ, parseo, homologación y estados. |
| `SpreadsheetAttachmentParser` | Lectura segura de XLSX/CSV/PDF adjuntos. |
| `SupplierImportPipeline` | Pipeline idempotente de importación de ofertas y maestros. |
| `CompanyCatalogImportService` | Plantillas, preview, commit y ficha individual del portal. |
| `ProductSyncService` | Sincronización de catálogo/stock desde APIs externas. |
| `SiiDteService` | Emisión, firma, envío y consulta de DTE. |
| `WebpayPlusGateway` | Pasarela Transbank detrás de `PaymentGateway`. |
| `ShippingPolicyService` | Zonas, umbrales, tarifa y estado de despacho Rev 1.2. |
| `ShippingApprovalService` | Aprobación y simulación de beneficios de despacho. |
| `WebhookIngestionService` | Firma HMAC, antirreplay e idempotencia. |
| `AuditLogger` | Registro append-only de eventos. |
| `CartService` | Carrito de sesión/usuario y totales. |
| `MinimaxChatCompletion` | Cliente MiniMax OpenAI-compatible. |
| `MinimaxRfqLineInterpreter` | Texto/PDF → líneas de RFQ. |
| `MinimaxCatalogIntentInterpreter` | Consulta → filtros de catálogo. |
| `AiCatalogSearchService` | Búsqueda SQL asistida. |
| `BravoChatService` | Chat BRAVO con contexto de empresa. |
| `PdfTextExtractor` | PDF → texto con `pdftotext`. |

## Inyección de dependencias

- `PaymentGateway` está bindeado a `WebpayPlusGateway` en `AppServiceProvider`.
- El resto de servicios se resuelve por autowiring de Laravel.
- `SiteSettings` se obtiene con `app(SiteSettings::class)` y guarda su estado en la tabla `settings`.
- Los servicios reciben sus dependencias por constructor, lo que permite sustituirlos en tests.

## Flujos principales

1. **Compra B2B:** portal → RFQ → cotización → aprobación → orden → pago → DTE.
2. **Compra pública:** catálogo → carrito → cotización o checkout → orden → pago.
3. **Venta de empresas:** portal → Mis productos → importación → ofertas → publicación.
4. **Abastecimiento de catálogo:** API de proveedor → sincronización → ofertas → maestro publicado.
5. **IA:** texto/PDF → MiniMax → líneas validadas; chat BRAVO con contexto; consulta natural → filtros SQL.
6. **Administración:** Filament → recursos y acciones → auditoría.

## Asincronía y tareas

- Cola por base de datos (`QUEUE_CONNECTION=database`).
- `obrava:sync-catalog` diario a las 03:00; `obrava:sync-stock` cada 15 minutos.
- Los jobs reintentan 3 veces y tienen timeout de 300 s (catálogo) y 120 s (stock).
- Un worker de cola y el scheduler son obligatorios en producción; no hay Docker ni CI en el repositorio.

## Correo

Cuatro mailables: cotización creada, orden confirmada, invitación de empresa y mensaje de contacto. El remitente y las copias a ventas salen de `SiteSettings`. Existe `obrava:test-mail {email}` para validar SMTP.

## Observaciones de diseño

> [!warning] Deuda estructural
> - `PortalController` (624 líneas) y `CompanyCatalogImportService` (1.031 líneas) superan ampliamente el límite orientativo de ~300 líneas por archivo.
> - La validación vive en los controladores; no se usan FormRequests.
> - `SiiDteService` (763 líneas) mezcla orquestación, payload, firma, folios y persistencia.
> - `QuoteWorkflowService` (410 líneas) concentra emisión y aprobación; conviene separar ambos casos de uso.
> - No hay una capa de repositorios que aísle Eloquent de los servicios.

## Relacionado

- [[Stack y dependencias]]
- [[Capa de datos]]
- [[Mapa de archivos]]
- [[Seguridad y permisos]]
