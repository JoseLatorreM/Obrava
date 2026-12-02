---
tags:
  - obrava
  - referencia
  - archivos
aliases:
  - Mapa de archivos
  - Estructura
updated: 2026-12-01
---

# Mapa de archivos

Estructura del repositorio y para qué sirve cada bloque. Los archivos marcados con ★ concentran la lógica de negocio.

## Raíz

| Ruta | Uso |
|---|---|
| `app/` | Código de la aplicación. |
| `bootstrap/app.php` | Configuración de rutas, middleware y excepciones. |
| `config/` | Configuración (incluye `obrava.php`, `sii.php`, `transbank.php`). |
| `database/` | Migraciones, settings, seeders y factories. |
| `public/` | Assets, `index.php`, imágenes de marca. |
| `resources/` | Vistas Blade, CSS y JS. |
| `routes/` | `web.php`, `admin.php`, `console.php`. |
| `storage/` | Logs, caché, archivos privados y públicos. |
| `tests/` | Feature y unitarios. |
| `composer.json` / `package.json` | Dependencias y scripts. |
| `.env.example` | Plantilla de entorno (incompleta). |
| `README.md` | Genérico de Laravel, sin información del proyecto. |

## `app/`

```
app/
├── Actions/Fortify/        Crear usuario, reset, perfil y password
├── Console/Commands/       obrava:test-mail, obrava:test-ai
├── Enums/                  Estados y roles
├── Filament/
│   ├── Pages/              ManageSiteSettings, ManageSiiSettings
│   ├── Resources/          16 recursos del admin
│   └── Widgets/            ObravaStatsWidget
├── Http/
│   ├── Controllers/        Web, portal, checkout, RFQ, registro, BRAVO
│   ├── Controllers/Admin/  Login/logout del panel
│   └── Middleware/         Seguridad, membresía, staff, admin
├── Jobs/                   SyncApiCatalogJob, SyncApiStockJob
├── Livewire/               Buscador, carrito, catálogo, BRAVO, búsqueda IA
├── Mail/                   Cotización, orden, invitación, contacto
├── Models/                 Modelos Eloquent (incluye AiConversation/AiMessage)
├── Notifications/          Reset de contraseña
├── Providers/              AppServiceProvider, Fortify, Filament
├── Rules/                  ValidRut
├── Services/
│   ├── Ai/                 Cliente MiniMax, RFQ, catálogo y chat
│   ├── ...                 Dominio (pricing, RFQ, cotización, SII, pagos)
├── Settings/               SiteSettings
└── Support/                Rut, Units, AiStatus, AiJson, SearchTerms
```

### Servicios clave

| Archivo | Líneas | Rol |
|---|---:|---|
| `Services/PricingEngine.php` | 231 | ★ Precio, margen, contribución. |
| `Services/Commercial/CommercialParameters.php` | ~185 | ★ Carga y valida el JSON TEC02; fallback a `SiteSettings`. |
| `Services/Commercial/Data/CommercialPolicy.php` | ~250 | DTO inmutable de parámetros publicados. |
| `Services/OfferComparator.php` | 111 | Selección de oferta. |
| `Services/QuoteWorkflowService.php` | 410 | ★ Emisión y aprobación. |
| `Services/QuoteService.php` | 136 | Cotización desde carrito. |
| `Services/Rfq/RfqIntakeService.php` | 390 | ★ Ingesta de RFQ. |
| `Services/Rfq/SpreadsheetAttachmentParser.php` | 315 | Parseo de adjuntos. |
| `Services/SupplierImportPipeline.php` | 350 | ★ Pipeline de importación. |
| `Services/Catalog/CompanyCatalogImportService.php` | 1.031 | ★ Carga de catálogo de empresas. |
| `Services/ProductSync/ProductSyncService.php` | 297 | Sincronización API. |
| `Services/Sii/SiiDteService.php` | 763 | ★ DTE SII. |
| `Services/Payment/WebpayPlusGateway.php` | 133 | Pasarela. |
| `Services/Payment/BankTransferService.php` | ~225 | ★ Transferencia: comprobante, verificación y rechazo. |
| `Services/Payment/BankTransferNotifier.php` | ~100 | Correo interno y campana del panel. |
| `Services/Payment/PaymentApprovalService.php` | ~106 | Cierre común de pagos aprobados. |
| `Services/Shipping/ShippingPolicyService.php` | ~240 | ★ Motor de despacho Rev 1.2. |
| `Services/Shipping/ShippingApprovalService.php` | ~320 | ★ Simulación y aprobación de despacho. |
| `Filament/Resources/ShippingZoneResource.php` | ~150 | Administración de zonas y tarifas. |
| `Http/Controllers/PortalBankTransferController.php` | ~134 | Portal de pago por transferencia. |
| `Services/WebhookIngestionService.php` | 76 | Firma y idempotencia. |
| `Services/AuditLogger.php` | 39 | Auditoría. |
| `Services/CartService.php` | 191 | Carrito. |
| `Services/Ai/MinimaxChatCompletion.php` | 129 | Cliente MiniMax. |
| `Services/Ai/Rfq/MinimaxRfqLineInterpreter.php` | 139 | RFQ → líneas. |
| `Services/Ai/Catalog/AiCatalogSearchService.php` | 100 | Búsqueda IA. |
| `Services/Ai/Chat/BravoChatService.php` | 260 | Chat BRAVO. |
| `Services/Rfq/PdfTextExtractor.php` | 44 | PDF → texto. |

## Controladores

| Archivo | Líneas | Rol |
|---|---:|---|
| `Http/Controllers/PortalController.php` | 624 | Portal Empresa. |
| `Http/Controllers/CheckoutController.php` | 320 | Checkout y retorno Webpay. |
| `Http/Controllers/PortalCatalogUploadController.php` | 267 | Mis productos. |
| `Http/Controllers/PortalBravoController.php` | 22 | Página del chat BRAVO. |
| `Http/Controllers/CompanyRegistrationController.php` | 205 | Alta e invitaciones. |
| `Http/Controllers/QuoteController.php` | 122 | Cotización pública. |
| `Http/Controllers/PublicRfqController.php` | 118 | RFQ público y webhook. |
| `Http/Controllers/InstitutionalController.php` | 97 | Contenido, contacto y sitemap. |
| `Http/Controllers/AccountController.php` | 84 | Mi cuenta. |
| `Http/Controllers/CatalogController.php` | 50 | Catálogo público. |
| `Http/Controllers/HomeController.php` | 42 | Inicio. |

## `database/`

| Ruta | Uso |
|---|---|
| `migrations/` | 13 migraciones; núcleo B2B en `2026_11_26`, IA en `2026_12_02`. |
| `settings/` | Settings de política comercial y contacto. |
| `seeders/DatabaseSeeder.php` | Datos demo completos. |
| `factories/` | Solo `UserFactory`. |

## `resources/`

| Ruta | Uso |
|---|---|
| `views/layouts/` | `app`, `portal` y parciales. |
| `views/components/` | Botón, badge, tarjeta de producto. |
| `views/livewire/` | Buscador, carrito, catálogo, BRAVO y búsqueda IA. |
| `views/portal/` | 12 carpetas de secciones. |
| `data/parametros-motor/` | JSON TEC02 versionado (reglas comerciales publicadas). |
| `views/inicio/`, `catalogo/`, `producto/`, etc. | Web pública. |
| `views/emails/` | Plantillas de correo. |
| `views/filament/` | Vista de settings SII. |
| `css/app.css` | Tokens y componentes. |
| `css/filament/admin/theme.css` | Tema del admin. |
| `js/app.js` | Vacío (comentario). |

## `tests/`

| Archivo | Cobertura |
|---|---|
| `Feature/AcceptanceP0Test.php` | AC01–AC07 y correos. |
| `Feature/CommerceFlowTest.php` | Flujo comercial y admin. |
| `Feature/CompanyCatalogUploadTest.php` | Catálogo de empresas. |
| `Feature/ProductSyncTest.php` | Conectores y sync. |
| `Feature/ProductionPreviewHardeningTest.php` | Modo preview. |
| `Feature/SiiAndWebpayIntegrationTest.php` | DTE 33/61 y Webpay. |
| `Unit/RutTest.php` | RUT. |

## Archivos ignorados relevantes

`.gitignore` excluye `AGENTS.md`, `MANUAL_DE_MARCA.md`, `Obrava Tecnicatura Final para implementar/`, `database/*.sqlite`, `storage/app/sii/`, `storage/app/private/*` y certificados. Esos documentos **no están en el repositorio**.

## Relacionado

- [[Arquitectura general]]
- [[Rutas y endpoints]]
- [[Capa de datos]]
