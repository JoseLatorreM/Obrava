---
tags:
  - obrava
  - hallazgos
  - riesgos
aliases:
  - Hallazgos
  - Riesgos abiertos
updated: 2026-12-01
---

# Hallazgos 2026-12-01

Riesgos, brechas y deudas detectadas al documentar el código. No se corrigió nada: esta nota es el registro para priorizar.

> [!info] Fuente
> Revisión estática de rutas, controladores, servicios, modelos, migraciones, vistas, configuración y tests. No se ejecutaron pruebas.

> [!note] Actualización 2026-12-02
> Se integró **MiniMax** para RFQ, chat BRAVO y búsqueda de catálogo. Esto **no resuelve** los bloqueantes de operación: sigue faltando PHP/Composer operativos, `vendor`, `node_modules`, pruebas ejecutadas y certificación SII. La IA agrega riesgos propios: costo por tokens, latencia síncrona, retención de conversaciones y dependencia de `pdftotext`. Ver [[IA y BRAVO]].

## Bloqueantes para operar

| # | Hallazgo | Impacto | Evidencia |
|---|---|---|---|
| 1 | **`.env.example` no incluye todas las variables propias** (Webpay, SII, flags generales). El `.env` local ya existe con MiniMax, pero no se versiona. | Un entorno nuevo no arranca con Webpay/SII/webhooks correctamente. | `.env.example`, `config/obrava.php`, `config/sii.php`, `config/transbank.php` |
| 2 | **Dependencias no versionadas** (`vendor`, `node_modules`). En este equipo ya están instaladas y los assets compilados; un entorno nuevo debe instalarlas. | Sin `composer install`/`npm ci` no arranca. | Raíz del repo |
| 3 | **PHP 8.5 obligatorio.** El lock exige `~8.5.0`; PHP 8.3 falla por derafu/libredte y PHP 8.6 por `mpdf`. | Un PHP distinto bloquea `composer install`. | `composer.json`, `composer.lock` |
| 4 | **Boletas 39 sin envío al SII.** | No se completa el ciclo de boletas. | `SiiDteService::sendToSii()` rechaza 39 |
| 5 | **Sin certificación SII documentada.** | No hay evidencia de sets, libros ni declaración. | Repositorio |
| 6 | **Registro público de Fortify** crea usuarios sin empresa ni membresía. | Un usuario "empresa" queda sin portal. | `CreateNewUser`, `config/fortify.php` |
| 7 | **Webhooks con secreto vacío por defecto.** | Si se habilitan sin configurar, la firma es falsificable. | `config/obrava.php`, `WebhookIngestionService` |
| 8 | **Sin 2FA obligatorio** para staff ni aprobadores. | Riesgo de cuenta comprometida. | `config/fortify.php`, `UserRole` |

## Seguridad

- Permisos del panel **solo segmentados en SII**; el resto queda abierto a cualquier staff.
- No hay **CSP** ni política de seguridad de contenido.
- No hay bloqueo de cuenta por intentos fallidos (solo rate limit).
- Adjuntos sin antivirus real: se valida extensión, tamaño y macros, no contenido.
- No hay rotación de secretos ni doble secreto para webhooks.
- Las descargas privadas dependen de rutas y visibilidad de precios; no hay URLs firmadas.
- No hay política de retención ni borrado de documentos privados.

## Arquitectura y calidad

- `PortalController` 624 líneas, `CompanyCatalogImportService` 1.031, `SiiDteService` 763, `QuoteWorkflowService` 410: muy por encima del límite orientativo.
- Validación en controladores, sin FormRequests.
- `SiiDteService` mezcla demasiadas responsabilidades.
- Duplicación parcial entre el pipeline de proveedores y la carga de empresas.
- `Product` y `OrderItem` mezclan precios netos y brutos según el flujo; el DTE intenta detectarlo por diferencia. Es frágil.
- El snapshot de cotización guarda solo `policy_version`, no la regla aplicada.
- No hay repositorios ni contratos para la mayoría de servicios.
- La app no usa `APP_LOCALE=es`; la UI está en español pero Laravel arranca en `en`.
- Dependencia `@fontsource/montserrat` sin uso.
- `README.md` sigue siendo el genérico de Laravel.

## Operación

- Sin **Docker, CI/CD ni script de release**.
- Sin **monitoreo de errores**, métricas ni alertas.
- Sin **backups automatizados** ni plan de restauración.
- Sin alertas de folios bajos, certificado por vencer o DTE rechazado.
- Sin cola supervisada ni scheduler documentado fuera de esta bóveda.
- SQLite por defecto: no recomendable para concurrencia real.
- El seeder crea cuentas con contraseña `password`; no debe correr en producción.
- No hay entorno de staging definido.

## Producto

- **P1 (despachos):** tracking multi-bulto y POD automático pendientes.
- **P2 (presupuestos y reportes):** solo placeholders.
- No hay flujo de devoluciones, reembolsos ni notas de débito en UI.
- El gateway tiene `refundTransaction()` pero no está expuesto.
- No hay notificaciones al cliente cuando cambia el estado de la orden.
- No hay portal de proveedores externo ni seguimiento público.
- **IA:** MiniMax implementado para RFQ, chat y catálogo; sin streaming, tool calling, embeddings, monitoreo de costos ni pruebas automatizadas.

## Documentación

- No existía `AGENTS.md` ni `docs/` de SDLC.
- El manual de marca y los documentos de negocio están en `.gitignore`.
- No había bóveda de conocimiento; se creó esta.
- `.gitignore` ignora `AGENTS.md`; si se quiere versionar, hay que quitar esa regla.

## Accesibilidad y UX

- Sin skip link.
- Contraste dudoso en textos blancos con opacidad sobre azul.
- Menú móvil sin gestión de foco ni `aria-expanded`.
- Sin `aria-live` en Livewire.
- Sin pruebas automatizadas de accesibilidad.
- Sin skeletons de carga.
- Sin breadcrumbs.

## Pruebas

- Sin pruebas de navegador (Dusk/Playwright).
- Sin pruebas de carga/concurrencia.
- Sin pruebas de accesibilidad.
- Sin pruebas de entrega real de correo.
- Sin pruebas de roles del panel (porque no hay restricción).
- El test SII depende de un fixture de `vendor`.

## Prioridad sugerida

1. Completar `.env.example` y documentar el arranque (el bloque IA ya está; faltan Webpay/SII y flags generales).
2. Decidir el destino del registro público de Fortify.
3. Cerrar permisos del panel por rol.
4. Implementar envío de boletas 39 y certificación SII.
5. Endurecer seguridad (2FA staff, CSP, secreto de webhooks, antivirus).
6. Separar archivos gigantes y mover validación a FormRequests.
7. Agregar CI, monitoreo, backups y alertas.
8. Resolver P1/P2 o retirarlos de la navegación hasta que existan.
9. **IA:** ejecutar `obrava:test-ai`, probar RFQ/chat/catálogo, definir retención y monitoreo de tokens.

## Relacionado

- [[Checklist de producción]]
- [[Seguridad y permisos]]
- [[QA y pruebas]]
- [[2026-12-01 Creación de la base]]
