---
tags:
  - obrava
  - operacion
  - setup
aliases:
  - Puesta en marcha
  - Instalación local
updated: 2026-12-01
---

# Puesta en marcha local

Procedimiento para levantar OBRAVA en un equipo nuevo. El repositorio **no versiona** `.env`, `vendor/`, `node_modules/` ni base de datos. En este equipo ya existe un `.env` local con `APP_KEY` y MiniMax, y una base SQLite vacía; faltan las dependencias. Además, el `php` de Homebrew está roto y `composer` no está instalado.

> [!info] Fuente
> `composer.json` (scripts `setup` y `dev`), `.env.example`, `package.json`, `database/migrations`, `database/seeders/DatabaseSeeder.php`, `README.md`.

## Requisitos

- PHP 8.5 con `openssl`, `zip`, `dom`, `mbstring`, `xml`, `pdo_sqlite` (o MySQL/PostgreSQL). **No usar 8.3 ni 8.6**: el lock exige 8.5 y `mpdf` no soporta 8.6.
- Composer.
- Node 20+ y npm.
- SQLite (default) o un servidor MySQL/PostgreSQL.
- Opcional: LibreOffice o similar para abrir plantillas XLSX.
- **Poppler** (`pdftotext`) para interpretar PDF con IA; sin él, el PDF queda en revisión.

> [!note] Decisión de entorno
> **Local:** SQLite, sin instalar MySQL. **Producción:** MySQL 8. Las migraciones se prueban en SQLite local y deben validarse en staging MySQL antes del deploy.

En macOS con Homebrew:

```bash
export PATH="/opt/homebrew/bin:$PATH"
brew install php@8.5 composer
brew link --overwrite --force php@8.5
php -v   # debe mostrar 8.5.x
composer --version
```

> [!note] Estado del equipo
> PHP 8.5.13 quedó instalado y enlazado; `composer` ya está operativo. Si en otro proyecto necesitas 8.3, cambia con `brew link --overwrite --force php@8.3` y vuelve con `brew link --overwrite --force php@8.5`.

## Instalación paso a paso

```bash
# 1. Dependencias PHP
composer install

# 2. Entorno
cp .env.example .env
php artisan key:generate

# 3. Base de datos SQLite
touch database/database.sqlite

# 4. Variables propias de OBRAVA (ver nota)
#    Agregar OBRAVA_*, WEBPAY_* y SII_* al .env

# 5. Migraciones y datos demo
php artisan migrate --seed

# 6. Assets
npm install
npm run build

# 7. Servir
php artisan serve
# http://127.0.0.1:8000
```

> [!note] En este equipo
> El `.env` ya existe con `APP_KEY` y MiniMax, así que **no lo sobrescribas**. Solo faltan `composer install`, `npm install` y migrar.

Alternativa resumida:

```bash
composer setup
```

Ese script hace `composer install`, copia `.env` si falta, genera key, migra con `--force`, corre `npm install --ignore-scripts` y `npm run build`.

## Después de instalar

- Enlazar storage público para imágenes: `php artisan storage:link`.
- Levantar cola: `php artisan queue:work`.
- Levantar scheduler: `php artisan schedule:work` (o cron en producción).
- Verificar correo: `php artisan obrava:test-mail tu@correo.cl`.
- Verificar IA: `php artisan obrava:test-ai`.
- Verificar `/up` (health check de Laravel).

## Cuentas demo (solo con `--seed`)

| Correo | Contraseña | Rol | Acceso |
|---|---|---|---|
| `admin@obrava.cl` | `password` | Admin | `/admin/login` |
| `comercial@obrava.cl` | `password` | Comercial | `/admin/login` |
| `cliente@obrava.cl` | `password` | Cliente / Administrador empresa | `/mi-empresa` |
| `bodega@demo.cl` | `password` | Cliente / Solicitante sin precios | `/mi-empresa` |

El seeder crea:

- Empresa **Constructora Demo SpA** (RUT 76.123.456-0) activa, con departamentos Compras, Bodega y Finanzas.
- 6 categorías oficiales V4.2.
- 2 proveedores fixture autorizados y 1 prospecto bloqueado.
- 7 productos demo con ofertas (EPP, herramientas, fijaciones, consumibles, materiales, maquinaria) y una segunda oferta para comparar precios.
- Regla global de margen 20 %.
- Páginas institucionales publicadas.

> [!danger] No usar el seeder en producción
> Crea cuentas con contraseña `password`, empresa y proveedores ficticios. En producción se debe migrar sin `--seed` o con un seeder específico.

## Flags recomendados en local

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

OBRAVA_NOINDEX=true
COMPANY_REGISTRATION_ENABLED=true
OBRAVA_WEBHOOKS_ENABLED=false
OBRAVA_WEBHOOK_SECRET=

OBRAVA_AI_ENABLED=true
OBRAVA_AI_PROVIDER=minimax
MINIMAX_API_KEY=...
MINIMAX_BASE_URL=https://api.minimax.io/v1
MINIMAX_MODEL=MiniMax-M3.1-Flash
MINIMAX_REASONING_EFFORT=low
PDFTOTEXT_BINARY=pdftotext

WEBPAY_ENABLED=false
SII_ENABLED=false

MAIL_MAILER=log
```

Para probar registro B2B, activar `COMPANY_REGISTRATION_ENABLED=true`. Para probar pagos o SII, usar sandbox/certificación y cargar credenciales. Para IA, cargar `MINIMAX_API_KEY` y ejecutar `php artisan obrava:test-ai`.

## Problemas esperados

| Síntoma | Causa / solución |
|---|---|
| `php: command not found` | Agregar `/opt/homebrew/bin` al `PATH`. |
| `composer install` falla por PHP 8.3/8.6 | Usar PHP 8.5: `brew link --overwrite --force php@8.5`. |
| `composer install` falla por `mpdf` | Estás en PHP 8.6; cambiar a 8.5. |
| `composer install` falla por `derafu/libredte` | Estás en PHP 8.3; cambiar a 8.5. |
| `composer: command not found` | `brew install composer`. |
| `database/database.sqlite` no existe | `touch database/database.sqlite` o configurar otra BD. |
| No aparecen imágenes de producto | `php artisan storage:link` y `has_authorized_image`. |
| Los settings no existen | Verificar que se ejecutó la migración de Spatie en `database/settings`. |
| Los correos no llegan | `MAIL_MAILER=log` los escribe en `storage/logs/laravel.log`. |
| Webpay/SII dan 404 | Sus flags están apagados. |
| `pdftotext: command not found` | Instalar poppler (`brew install poppler` / `apt install poppler-utils`) o configurar `PDFTOTEXT_BINARY` con la ruta absoluta. |
| La IA no responde | Revisar `OBRAVA_AI_ENABLED`, `MINIMAX_API_KEY`, saldo y `php artisan obrava:test-ai`. |

## Relacionado

- [[Variables de entorno]]
- [[Despliegue y preview]]
- [[Stack y dependencias]]
- [[QA y pruebas]]
