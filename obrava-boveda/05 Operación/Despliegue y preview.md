---
tags:
  - obrava
  - operacion
  - despliegue
aliases:
  - Despliegue
  - Preview
  - Producción
updated: 2026-12-01
---

# Despliegue y preview

La aplicación arranca en **modo preview seguro**: sin indexación, sin registro abierto, sin pagos y sin SII. Publicar requiere cambiar flags de forma consciente. El repositorio **no incluye Docker, CI/CD ni configuración de servidor**.

> [!info] Fuente
> `config/obrava.php`, `config/transbank.php`, `config/sii.php`, `bootstrap/app.php`, `routes/web.php`, `.gitignore`, `composer.json`.

## Modo preview (default)

| Control | Efecto |
|---|---|
| `OBRAVA_NOINDEX=true` | Meta y cabecera `noindex`, `robots.txt` con `Disallow`. |
| `COMPANY_REGISTRATION_ENABLED=false` | Registro B2B cerrado; CTA a contacto. |
| `OBRAVA_WEBHOOKS_ENABLED=false` | Endpoint de webhooks inexistente (404). |
| `WEBPAY_ENABLED=false` | Checkout y pago del portal deshabilitados (404). |
| `SII_ENABLED=false` | Facturas del portal en aviso; recursos SII ocultos. |
| `public_prices_enabled=false` | Sin precios públicos; CTA cotizar. |
| `direct_checkout_enabled=false` | Checkout redirige a cotización. |

Este modo es apto para demos comerciales y staging, no para operar ventas reales.

## Checklist de despliegue

```bash
# 1. Código y dependencias
git pull --ff-only
composer install --no-dev --optimize-autoloader
npm ci
npm run build

# 2. Entorno
# APP_ENV=production, APP_DEBUG=false, APP_URL=https://...
php artisan key:generate --force   # solo si no existe

# 3. Base de datos
php artisan migrate --force

# 4. Storage
php artisan storage:link

# 5. Cachés
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan settings:clear-cache   # si SETTINGS_CACHE_ENABLED=true

# 6. Procesos
php artisan queue:work --daemon
php artisan schedule:work   # o cron: * * * * * php artisan schedule:run
```

No ejecutar `php artisan migrate:fresh` ni el seeder en producción.

## Servicios que deben estar corriendo

| Servicio | Necesidad |
|---|---|
| PHP-FPM / servidor web | HTTP. |
| Worker de cola | Sincronizaciones de catálogo/stock. |
| Scheduler | `obrava:sync-catalog` diario y `obrava:sync-stock` cada 15 min. |
| Base de datos | Persistencia. |
| Almacenamiento privado | DTE, adjuntos, certificados. |
| Salida SMTP | Correos transaccionales. |
| `pdftotext` | Interpretación de PDF con IA (opcional; si falta, PDF va a revisión). |

Sin worker, los jobs quedan en la tabla `jobs`. Sin scheduler, no hay sincronización automática.

> [!note] Migraciones de IA
> El despliegue de la IA usa dos migraciones aditivas: `2026_12_02_000001_create_ai_tables.php` y `2026_12_02_000000_enable_bravo_ai.php`. El paso a paso, verificación y rollback están en [[Migraciones 2026-12-02]].

## Health check

- `GET /up` responde el health check de Laravel.
- No hay endpoint de métricas ni de versión.

## Dominio, HTTPS y passkeys

- `APP_URL` debe ser el dominio público **con HTTPS**.
- Las passkeys usan `parse_url(config('app.url'), PHP_URL_HOST)` como relying party; si el dominio cambia, las passkeys existentes dejan de funcionar.
- Los enlaces de invitación y recuperación se generan con `APP_URL`.

## Correo

- Configurar SMTP real y verificar con `php artisan obrava:test-mail`.
- Sin dominio verificado, los correos pueden caer en spam.
- El remitente debe coincidir con el dominio para evitar rechazos.

## SII y pagos

- Pasar a producción exige credenciales productivas de Transbank, certificado vigente, CAF de producción y `SII_ENVIRONMENT=produccion`.
- No hay interruptor de "modo certificación" separado del ambiente del emisor: el emisor guarda su ambiente y los CAF se separan por ambiente.
- Los documentos emitidos en certificación no sirven en producción.

## Respaldos

- Respaldar base de datos, `storage/app/private` (DTE, adjuntos, certificados) y `.env`.
- Los archivos `.pfx`, `.p12`, `.pem`, `.key` y `.sql` están en `.gitignore`; nunca deben subirse al repositorio.
- Definir retención de documentos tributarios según normativa.

## Observaciones

> [!warning] Sin automatización de despliegue
> - No hay Dockerfile, pipeline CI, script de release ni migraciones automáticas.
> - No hay monitoreo de errores (Sentry y similares) ni alertas.
> - No hay backups automatizados ni plan de restauración documentado.
> - No hay configuración de cacheo HTTP/CDN ni de compresión.
> - El modo mantenimiento y las ventanas de deploy quedan a criterio del operador.

## Relacionado

- [[Checklist de producción]]
- [[Variables de entorno]]
- [[Puesta en marcha local]]
- [[QA y pruebas]]
