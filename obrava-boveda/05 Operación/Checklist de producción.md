---
tags:
  - obrava
  - operacion
  - produccion
aliases:
  - Checklist de producción
  - Go live
updated: 2026-12-01
---

# Checklist de producción

Lista de verificación antes de operar con clientes reales. Marcar solo con evidencia. La plataforma arranca en modo preview; cada casilla implica un cambio consciente.

> [!info] Fuente
> Configuración y código revisados en [[Despliegue y preview]], [[Seguridad y permisos]], [[SII y DTE con LibreDTE]], [[Variables de entorno]] y [[QA y pruebas]].

## Infraestructura

- [ ] Servidor con **PHP 8.5.x** (no 8.3 ni 8.6) y extensiones (`openssl`, `zip`, `dom`, `mbstring`, `xml`, `pdo`).
- [ ] `composer install --no-dev --optimize-autoloader`.
- [ ] `composer audit` sin avisos de seguridad.
- [ ] `npm ci` y `npm run build`.
- [ ] HTTPS con certificado válido y redirección desde HTTP.
- [ ] `APP_ENV=production` y `APP_DEBUG=false`.
- [ ] `APP_URL` con el dominio real.
- [ ] Worker de cola supervisado (Supervisor/systemd).
- [ ] Cron del scheduler cada minuto.
- [ ] `php artisan storage:link`.
- [ ] Cachés de config/rutas/vistas generadas.
- [ ] `/up` responde 200.

## Datos y respaldos

- [ ] Motor definitivo: **MySQL 8** en producción (local queda SQLite solo para desarrollo).
- [ ] `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT=3306`, `DB_DATABASE=obrava`, `DB_USERNAME`, `DB_PASSWORD` en el `.env` productivo.
- [ ] Base y usuario creados con permisos mínimos sobre `obrava`.
- [ ] Migraciones probadas antes en **staging MySQL**.
- [ ] `php artisan migrate --force` sin seed.
- [ ] Respaldos automáticos de BD.
- [ ] Respaldos de `storage/app/private` (DTE, adjuntos, certificados).
- [ ] Plan de restauración probado.
- [ ] Política de retención de documentos tributarios.
- [ ] Usuarios demo eliminados o deshabilitados.

## Seguridad

- [ ] `APP_KEY` única y resguardada.
- [ ] Contraseñas de staff robustas y gestor de secretos.
- [ ] 2FA obligatorio para admin/finanzas (hoy no es obligatorio).
- [ ] Roles del panel segmentados (hoy solo SII).
- [ ] Registro público de Fortify desactivado o redirigido.
- [ ] `COMPANY_REGISTRATION_ENABLED` según decisión comercial.
- [ ] `OBRAVA_NOINDEX=false` solo cuando el contenido esté listo.
- [ ] Webhooks: `OBRAVA_WEBHOOKS_ENABLED=true` **solo** con `OBRAVA_WEBHOOK_SECRET` fuerte.
- [ ] Revisar CSP y cabeceras (hoy no hay CSP).
- [ ] Antivirus/escaneo de adjuntos (hoy solo extensión/tamaño).
- [ ] Rotación de secretos y claves documentada.

## Comercial

- [ ] JSON **TEC02 oficial** cargado en `resources/data/parametros-motor` y validado (hoy es borrador derivado de la bóveda).
- [ ] `thresholds_base_approved=true` con ratificación de Dirección.
- [ ] Pedido mínimo, contribución, margen objetivo y descuentos validados contra el JSON.
- [ ] Zonas de despacho cargadas con tarifa y costo antes de cotizar.
- [ ] Reglas de precio cargadas y probadas por alcance.
- [ ] Política de crédito definida y cupos cargados.
- [ ] Región de lanzamiento confirmada.
- [ ] Ejecutivos asignados a empresas.
- [ ] Condiciones y plazos revisados por comercial/legal.

## Pagos

- [ ] `WEBPAY_ENABLED=true`.
- [ ] `WEBPAY_ENVIRONMENT=production`.
- [ ] `WEBPAY_COMMERCE_CODE` y `WEBPAY_API_KEY` productivos.
- [ ] Prueba de compra real con monto mínimo.
- [ ] Prueba de anulación y timeout.
- [ ] Conciliación de pagos y reembolsos definida (el gateway tiene refund, no está expuesto en UI).

## SII

- [ ] `SII_ENABLED=true`.
- [ ] `SII_ENVIRONMENT=produccion`.
- [ ] Emisor con RUT, razón social, giro, ACTECO y resolución correctos.
- [ ] Certificado `.pfx` vigente cargado y probado.
- [ ] CAF de producción cargados para 33 y 61 (y 39 si aplica).
- [ ] Folios suficientes y alerta de folios bajos.
- [ ] Certificación SII completada (set de pruebas, libros, simulación, intercambio, muestras, declaración).
- [ ] Envío de boletas 39 implementado por canal REST (hoy pendiente).
- [ ] Monitoreo de TrackID y rechazos.
- [ ] Respaldo de XML/PDF y TED.

## Correo

- [ ] SMTP/API de correo configurado.
- [ ] Dominio verificado (SPF/DKIM/DMARC).
- [ ] `MAIL_FROM_ADDRESS` del dominio.
- [ ] Prueba con `obrava:test-mail`.
- [ ] Prueba de invitación, cotización, orden y contacto.

## Contenido y marca

- [ ] Páginas institucionales, términos y políticas revisadas por legal.
- [ ] Datos de contacto, horario y dirección correctos.
- [ ] Categorías y productos demo reemplazados por catálogo real.
- [ ] Imágenes autorizadas (`has_authorized_image`).
- [ ] SEO: títulos, descripciones, sitemap y `robots.txt`.
- [ ] Favicon y logos en todos los tamaños.

## IA (MiniMax)

- [ ] Respaldo de base de datos antes de migrar.
- [ ] `php artisan migrate --force` aplicó `2026_12_02_000001_create_ai_tables` y `2026_12_02_000000_enable_bravo_ai`.
- [ ] `OBRAVA_AI_ENABLED=true`.
- [ ] `MINIMAX_API_KEY` válida, con saldo/cuota.
- [ ] `MINIMAX_MODEL` y `MINIMAX_BASE_URL` correctos.
- [ ] `site.ai_assistant_enabled=true` en Admin → Políticas y datos.
- [ ] `pdf_text_binary` o `pdftotext` operativo en el servidor.
- [ ] `php artisan obrava:test-ai` responde OK.
- [ ] `php artisan config:cache` ejecutado después de cargar variables.
- [ ] Rate limits revisados (20 chat/min, 30 búsqueda/min, 20 RFQ/min).
- [ ] Política de retención y borrado de conversaciones.
- [ ] Revisión de prompts y guardrails con negocio/legal.
- [ ] Monitoreo de tokens/costos y alertas de consumo.
- [ ] Prueba manual de RFQ con texto y PDF.
- [ ] Prueba manual de chat y búsqueda de catálogo.

Ver [[Migraciones 2026-12-02]].

## Operación

- [ ] Flujo RFQ → cotización → orden probado con una empresa real.
- [ ] Flujo de invitación y aprobación probado.
- [ ] Carga masiva de catálogo probada con una empresa real.
- [ ] Despachos y ETA definidos (P1).
- [ ] SLA de respuesta comercial acordado.
- [ ] Soporte y escalamiento definidos.

## Monitoreo

- [ ] Logs centralizados.
- [ ] Alertas de errores 500.
- [ ] Alertas de jobs fallidos.
- [ ] Alertas de certificado por vencer y folios bajos.
- [ ] Alertas de pagos rechazados o DTE rechazados.
- [ ] Métricas de uso mínimas (empresas, RFQ, cotizaciones, órdenes).

## Relacionado

- [[Despliegue y preview]]
- [[Seguridad y permisos]]
- [[SII y DTE con LibreDTE]]
- [[Hallazgos 2026-12-01]]
