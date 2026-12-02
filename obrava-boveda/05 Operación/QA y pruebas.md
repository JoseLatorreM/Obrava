---
tags:
  - obrava
  - operacion
  - testing
aliases:
  - QA
  - Pruebas
  - Tests
updated: 2026-12-01
---

# QA y pruebas

Hay **13 archivos de test** (10 de feature y 2 unitarios relevantes) que cubren los criterios de aceptación P0, el flujo comercial, la carga de catálogo, la sincronización, el endurecimiento de preview y la integración SII/Webpay. **No se ejecutaron al documentar esta bóveda.**

> [!info] Fuente
> `tests/Feature/*`, `tests/Unit/*`, `phpunit.xml`, `composer.json`, `database/seeders/DatabaseSeeder.php`.

## Cómo ejecutar

```bash
export PATH="/opt/homebrew/bin:$PATH"

# Suite completa (limpia config)
composer test

# O directo
php artisan test

# Un archivo
php artisan test tests/Feature/AcceptanceP0Test.php

# Con filtro
php artisan test --filter=ac03

# Prueba manual de IA (no es test automatizado)
php artisan obrava:test-ai
```

Requisitos:

- `vendor/` instalado y `.env.testing`/variables de test.
- SQLite en memoria o base de test (`phpunit.xml`).
- `zip`, `openssl` y `dom` para los tests de SII.
- El test SII usa el fixture `vendor/derafu/certificate/tests/fixtures/san-id.key.pem`; sin `vendor` no corre.

## Cobertura por archivo

| Archivo | Qué valida |
|---|---|
| `AcceptanceP0Test` | AC01 privacidad de registro y anti-IDOR; AC02 idempotencia de importación, homologación y TTL; AC03 fórmula de pricing y fuga de costo cero; AC04 umbrales, flete RM y crédito; AC05 RFQ XLSX/CSV, macros e inyección; AC06 cotización versionada, PDF privado, aprobación idempotente y revalidación; AC07 webhook firmado, membresía revocada y auditoría inmutable; correos V4.2. |
| `CommerceFlowTest` | Páginas públicas con identidad de marca, cotización + PDF + conversión a orden, retorno Webpay aprobado y control de acceso al admin. |
| `CompanyCatalogUploadTest` | Plantillas oficiales, preview e importación XLSX con logística; alta individual, anti-IDOR y promoción al activar empresa. |
| `ProductSyncTest` | Conector mock, conector REST genérico, mapeo, campos bloqueados y despublicación de ausentes. |
| `ProductionPreviewHardeningTest` | Cabeceras de seguridad, `noindex`, registro cerrado, Webpay/SII/webhooks ocultos en preview. |
| `SiiAndWebpayIntegrationTest` | Pago Webpay con SDK, DTE 33 XSD-válido y firmado, nota de crédito 61, anulación de Webpay. |
| `RutTest` | Validación y formato de RUT chileno. |
| `ExampleTest` | Smoke test de Laravel. |

## Criterios de aceptación P0

| Código | Criterio |
|---|---|
| AC01 | Registro por RUT sin filtrar datos de empresas existentes; anti-IDOR. |
| AC02 | Importación idempotente, homologación por GTIN/MPN, unidades incompatibles, TTL. |
| AC03 | Precio por margen real, contribución y cero fuga de costos. |
| AC04 | Umbrales comerciales, flete RM y política de crédito. |
| AC05 | Ingesta de RFQ desde planillas, bloqueo de macros e inyección. |
| AC06 | Cotización versionada, PDF privado, aprobación idempotente y revalidación. |
| AC07 | Webhook firmado e idempotente, membresía revocada, auditoría inmutable. |

## Brechas de prueba

> [!warning] Lo que no está cubierto
> - **IA:** no hay tests automatizados para MiniMax, chat BRAVO ni búsqueda de catálogo. Solo existe `obrava:test-ai` como prueba manual de conexión.
> - **Navegador real**: no hay Dusk, Playwright ni Cypress; el flujo UI no se prueba de punta a punta.
> - **Accesibilidad**: sin axe/Lighthouse ni pruebas de teclado.
> - **Carga y concurrencia**: sin pruebas de folios simultáneos, stock o pagos duplicados a escala.
> - **SII productivo**: solo certificación y fixtures; no hay pruebas contra Maullín/Palena reales.
> - **Boletas 39**: el envío REST no existe, por lo que no hay prueba de ciclo completo.
> - **Correo real**: se usa `Mail::fake()`; no hay prueba de entrega SMTP.
> - **Webhooks de terceros**: solo el caso `rfq.inbound`.
> - **RUT**: un caso unitario; faltan bordes (K, números cortos, ceros).
> - **Roles del panel**: no se prueba que logística/catálogo no accedan a recursos sensibles, porque hoy no hay restricción.
> - **Regresión visual**: no hay snapshots ni comparación de diseño.

## Datos de prueba

- El seeder es la base de casi todos los tests.
- Empresa activa, dos membresías (con y sin precios), dos proveedores con oferta para el mismo producto.
- Productos con distintas unidades y logística.
- CAF y certificado generados en el test de SII.

## Recomendaciones

1. Agregar pruebas de navegador para registro, RFQ, cotización y pago.
2. Probar concurrencia de folios y pagos.
3. Añadir pruebas de accesibilidad automatizadas.
4. Probar roles del panel cuando se implementen restricciones.
5. Definir un set de datos anonimizado para staging.
6. Ejecutar la suite en CI antes de cada despliegue.

## Relacionado

- [[Puesta en marcha local]]
- [[Checklist de producción]]
- [[Ciclo RFQ → Cotización → Orden]]
- [[Hallazgos 2026-12-01]]
