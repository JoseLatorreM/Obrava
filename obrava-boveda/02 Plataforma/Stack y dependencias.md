---
tags:
  - obrava
  - plataforma
  - stack
aliases:
  - Stack
  - Dependencias
updated: 2026-12-01
---

# Stack y dependencias

> [!info] Fuente
> `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `vite.config.js`, `config/*.php`.

## Backend

| Componente | Versión | Uso |
|---|---|---|
| PHP | `~8.5.0` (8.5.13 local) | Runtime. **8.6 no es compatible con mpdf 8.3.1.** |
| Laravel Framework | `^13.17` (13.45.0 en lock) | Framework base |
| Filament | `^5.12` (5.12.4 en lock) | Panel administrativo |
| Filament Settings Plugin | `^5.12` | Páginas de configuración |
| Laravel Fortify | `^1.43` | Autenticación, 2FA, passkeys, reset |
| Laravel Scout | `^11.11` | Búsqueda (driver `collection`) |
| Laravel Tinker | `^3.0` | Consola |
| Spatie Laravel Settings | `^3.10` | Política comercial en BD |
| Spatie Laravel Sitemap | `^8.2` | `sitemap.xml` |
| Spatie Laravel Sluggable | `^6.0` | Slugs de producto |
| Barryvdh DomPDF | `^3.1` | PDF de cotizaciones |
| Transbank SDK | `^5.1` | Webpay Plus |
| LibreDTE API Client | `^2.0` | Cliente SII |
| LibreDTE Lib Core | `v26.11.0` | Firma, TED, XSD, PDF tributario |

## Frontend

| Componente | Versión | Uso |
|---|---|---|
| Tailwind CSS | `^4.0` | Estilos |
| Vite | `^8.0` | Build |
| Laravel Vite Plugin | `^3.1` | Integración |
| `@fontsource/montserrat` | `^5.3` | **Sin uso detectado** |
| Livewire | Incluido en Laravel/Filament | Componentes interactivos |

La tipografía real se carga desde Bunny Fonts y Google Fonts en los layouts (`Inter`, `Roboto Condensed`, `IBM Plex Mono`). `@fontsource/montserrat` no se referencia en CSS ni en vistas: es una dependencia candidata a eliminar.

## Desarrollo y calidad

| Herramienta | Versión | Uso |
|---|---|---|
| PHPUnit | `^12.5.12` | Tests |
| Laravel Pint | `^1.27` | Formato |
| Laravel Pail | `^1.2.5` | Logs en vivo |
| Laravel Boost | `^2.10` | Contexto para agentes |
| Laravel Pao | `^1.0.6` | Utilidades de desarrollo |
| Mockery | `^1.6` | Mocks |
| Collision | `^8.6` | Errores en consola |
| Faker | `^1.23` | Datos de prueba |

## Scripts disponibles

```bash
# Instalación completa (composer + .env + key + migrate + npm + build)
composer setup

# Desarrollo (delega en artisan dev)
composer dev

# Tests (limpia config y corre artisan test)
composer test

# Build y dev de assets
npm run build
npm run dev

# Comandos propios
php artisan obrava:sync-catalog
php artisan obrava:sync-stock
php artisan obrava:test-mail correo@dominio.cl

# Migraciones y seed
php artisan migrate --seed
```

## Requisitos de PHP

- Extensiones usadas por LibreDTE/PDF/ZIP: `openssl`, `zip`, `dom`, `mbstring`, `xml`, `soap` (según el flujo SII), `pdo_sqlite` o el driver de la BD elegida.
- El `AppServiceProvider` busca `openssl.cnf` en Windows; en macOS/Linux se usa el del sistema.
- En este equipo **PHP 8.5.13** y **Composer 2.11.3** están operativos y enlazados. Si `php -v` muestra otra versión, ejecutar `brew link --overwrite --force php@8.5`.

> [!warning] PHP 8.5 obligatorio
> El `composer.lock` está resuelto para **PHP 8.5** (`~8.5.0`): `libredte/libredte-lib-core v26.11.0` y los paquetes `derafu/*` exigen `^8.5`, y `mpdf/mpdf 8.3.1` no soporta 8.6. Con PHP 8.3 o 8.6, `composer install` falla aunque `composer.json` lo permita. `composer audit` quedó sin avisos tras actualizar Filament a 5.12.4 y Symfony a 8.2.

## Base de datos

- **Local:** SQLite (`DB_CONNECTION=sqlite`, `database/database.sqlite`), ya creado y migrado para desarrollo.
- **Producción:** MySQL 8 (`DB_CONNECTION=mysql`, base `obrava`, `utf8mb4_unicode_ci`).
- Configuración lista para MySQL/MariaDB y PostgreSQL.
- Dinero en enteros CLP; fechas y JSON nativos.
- Las migraciones de IA usan JSON y FKs InnoDB; requieren MySQL 5.7+ (recomendado 8).

## Relacionado

- [[Puesta en marcha local]]
- [[Variables de entorno]]
- [[Arquitectura general]]
- [[ADR-001 Laravel + Filament]]
