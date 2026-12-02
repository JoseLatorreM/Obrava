---
tags:
  - obrava
  - operacion
  - migraciones
  - ia
aliases:
  - Migraciones IA
  - Deploy IA
updated: 2026-12-02
---

# Migraciones 2026-12-02 · IA MiniMax

Migraciones aditivas para desplegar la integración de IA. **No modifican tablas existentes** ni hacen backfill de datos.

> [!info] Archivos
> - `database/migrations/2026_12_02_000001_create_ai_tables.php`
> - `database/settings/2026_12_02_000000_enable_bravo_ai.php`

## Qué hace cada una

### 1. Tablas de conversación

Crea:

| Tabla | Contenido |
|---|---|
| `ai_conversations` | Conversación por usuario + empresa, título, último mensaje y metadata. |
| `ai_messages` | Mensajes `user`/`assistant`, contenido y metadata (modelo, latencia, tokens). |

- FKs a `users` y `companies` con `cascadeOnDelete`.
- Índices por usuario/empresa y por conversación/mensaje.
- `down()` elimina `ai_messages` y `ai_conversations`.

### 2. Activación del flag de negocio

`site.ai_assistant_enabled` se fuerza a `true` en la base existente. Si la llave no existe (instalación nueva), se crea.

> [!warning] Migración anterior intacta
> `2026_11_26_000000_add_p0_commercial_settings.php` se dejó como estaba (`false`) para no modificar una migración potencialmente ya aplicada. La activación va en la migración nueva.

> [!warning] Verificación local vs. producción
> Las migraciones se aplicaron y verificaron en **SQLite local**. Producción/MySQL **no se ha probado todavía** desde este equipo. Las migraciones son compatibles con MySQL 5.7+ (JSON, FKs InnoDB, `utf8mb4`), pero conviene ejecutarlas primero en staging MySQL y con respaldo.

## Antes de desplegar

- [ ] **Respaldo de base de datos** (obligatorio).
- [ ] Servidor con **PHP 8.5.x** (no 8.3 ni 8.6: el lock exige 8.5 y `mpdf` no soporta 8.6).
- [ ] `composer install --no-dev --optimize-autoloader` y `composer audit` limpio.
- [ ] Variables de entorno cargadas en producción:
  - `OBRAVA_AI_ENABLED=true`
  - `MINIMAX_API_KEY=...`
  - `MINIMAX_BASE_URL=https://api.minimax.io/v1`
  - `MINIMAX_MODEL=MiniMax-M3.1-Flash`
  - `MINIMAX_REASONING_EFFORT=low`
  - `MINIMAX_MAX_TOKENS=8192`
  - `PDFTOTEXT_BINARY=pdftotext` (o ruta absoluta)
- [ ] `pdftotext` instalado en el servidor (`poppler-utils`).
- [ ] Código desplegado y dependencias instaladas.
- [ ] Assets compilados.
- [ ] Ventana de mantenimiento o tráfico bajo (las migraciones son rápidas, pero el deploy corta).

## Comandos de despliegue

```bash
# 1. Código y dependencias
git pull --ff-only
composer install --no-dev --optimize-autoloader
npm ci
npm run build

# 2. Migraciones
php artisan migrate --force

# 3. Cachés de producción
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan settings:clear-cache   # si SETTINGS_CACHE_ENABLED=true

# 4. Verificación
php artisan obrava:test-ai
php artisan migrate:status
```

> [!warning] Orden en producción
> Poner la app en mantenimiento, desplegar código, ejecutar `migrate --force` y recién después quitar mantenimiento. Si el código nuevo corre antes de crear `ai_conversations`/`ai_messages`, el chat fallará al abrirse.

> [!note] Sin worker nuevo
> La IA es síncrona; no requiere un worker adicional. El worker y scheduler existentes siguen siendo necesarios para catálogo y stock.

## Verificación posterior

- [ ] `php artisan migrate --force` terminó sin errores.
- [ ] `php artisan obrava:test-ai` reporta tablas IA `OK` y flag de negocio `activo`.
- [ ] Existen `ai_conversations` y `ai_messages`.
- [ ] `php artisan obrava:test-ai` responde OK en la llamada a MiniMax.
- [ ] `/mi-empresa/bravo` carga y responde.
- [ ] `/mi-empresa/catalogo` muestra la búsqueda IA.
- [ ] Un RFQ con texto genera líneas interpretadas; revisar `rfqs.metadata.ai`.
- [ ] Un RFQ con PDF genera líneas si `pdftotext` está operativo.
- [ ] El evento `rfq.ai_interpreted` o `rfq.ai_failed` aparece en auditoría.

## Rollback

```bash
# Respaldo previo obligatorio: el rollback borra conversaciones
php artisan migrate:rollback --step=1
```

- La migración de settings vuelve el flag a `false`.
- La migración de tablas elimina `ai_messages` y `ai_conversations` (pérdida de historial de chat).
- Si el rollback abarca ambas rutas (`database/migrations` y `database/settings`), revisar el batch con `php artisan migrate:status`.

## Operación posterior

- El flag `site.ai_assistant_enabled` se puede apagar desde **Admin → Configuración → Políticas y datos** sin deploy.
- Si se rota `MINIMAX_API_KEY`, actualizar `.env`/secreto de producción y ejecutar `php artisan config:cache`.
- Si MiniMax falla, el sistema cae a modo determinístico; no bloquea RFQ, catálogo ni chat (el chat muestra error amable).
- Monitorear tokens y costos: hoy no hay panel; usar los `metadata` de `ai_messages` y los logs del proveedor.

## Relacionado

- [[IA y BRAVO]]
- [[Despliegue y preview]]
- [[Checklist de producción]]
- [[Variables de entorno]]
