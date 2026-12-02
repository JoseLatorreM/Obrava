---
tags:
  - obrava
  - bitacora
  - ia
aliases:
  - Integración MiniMax 2026-12-02
updated: 2026-12-02
---

# 2026-12-02 · Integración de IA con MiniMax

## Qué se hizo

Se conectó **MiniMax** (`MiniMax-M3.1-Flash`, API OpenAI-compatible) para las tres capacidades de IA de la plataforma:

1. **Interpretación de RFQ** desde texto libre y PDF.
2. **Chat BRAVO** por usuario y empresa.
3. **Búsqueda de catálogo en lenguaje natural**.

## Arquitectura

- `ChatCompletion` como contrato y `MinimaxChatCompletion` como cliente HTTP.
- `MinimaxRfqLineInterpreter` convierte texto/PDF en líneas estructuradas.
- `MinimaxCatalogIntentInterpreter` convierte una consulta en filtros.
- `AiCatalogSearchService` consulta productos reales.
- `BravoChatService` arma contexto de empresa, historial y guardrails.
- `AiStatus` centraliza el estado (config + flag de negocio).
- `AiJson` y `SearchTerms` como soporte.
- `PdfTextExtractor` usa `pdftotext` (poppler), sin agregar dependencias PHP.

## Persistencia

Migraciones listas para producción:

- `database/migrations/2026_12_02_000001_create_ai_tables.php`:
  - `ai_conversations` (usuario + empresa).
  - `ai_messages` (rol, contenido, metadata de modelo/tokens/latencia).
- `database/settings/2026_12_02_000000_enable_bravo_ai.php`:
  - Activa `site.ai_assistant_enabled` en bases existentes y nuevas.

La migración original `2026_11_26_000000_add_p0_commercial_settings.php` **se dejó intacta** (con `false`) para no modificar una migración posiblemente ya aplicada. El paso a paso de deploy está en [[Migraciones 2026-12-02]].

## Interfaz

- Nueva sección **BRAVO IA** en el sidebar del portal.
- Ruta `GET /mi-empresa/bravo`.
- Componente Livewire `BravoChat` con historial, sugerencias, limpiar y estados de carga/error.
- Botón **“Preparar cotización”**: extrae líneas de la conversación y precarga el Cotizador.
- Componente Livewire `AiCatalogSearch` embebido en `/mi-empresa/catalogo`.
- Etiquetas de estado actualizadas en Resumen y Cotizador.

## Configuración

- `.env` local con `OBRAVA_AI_ENABLED=true`, `MINIMAX_API_KEY`, modelo, endpoint, esfuerzo y timeout.
- `.env.example` con el bloque IA y clave vacía.
- `config/obrava.php` con el bloque `ai` y `attachments.pdf_text_binary`.
- `site.ai_assistant_enabled` por defecto en `true`.
- Comando `php artisan obrava:test-ai` para probar conexión.

## Guardrails

- La IA no fija precios, stock, ofertas ni márgenes.
- El RFQ pasa por catálogo, comparador y pricing después de la IA.
- El chat solo recibe contexto de la empresa activa.
- Precios y totales solo si el usuario puede verlos.
- Rate limits: 20 chat/min, 30 búsqueda/min, 20 RFQ/min.
- Fallback determinístico si MiniMax falla.
- Auditoría `rfq.ai_interpreted` / `rfq.ai_failed`.

## Dependencias y entorno

- `composer install` fallaba con PHP 8.3.37: el lock exige PHP 8.5 (`derafu/*`, `libredte-lib-core`) y `mpdf` no soporta 8.6.
- Se instaló **PHP 8.5.13** con Homebrew, se enlazó y se actualizó `composer.json` a `~8.5.0`.
- `composer install` completó correctamente.
- `composer update "filament/*" "symfony/*"` dejó **0 avisos de seguridad** (`composer audit`).
- `npm install` y `npm run build` completaron; `public/build` generado.
- `php artisan storage:link` ejecutado.
- `php artisan migrate --seed --force` aplicó todas las migraciones, incluidas las de IA (**SQLite local**; MySQL de producción queda pendiente de verificar).
- `site.ai_assistant_enabled` verificado en `true`; tablas `ai_conversations` y `ai_messages` existen.

## Verificación

- Se ejecutaron `composer install`, `composer update` de Filament/Symfony, `npm install`, `npm run build`, `storage:link` y `migrate --seed`.
- **No se ejecutaron tests automatizados ni la llamada real a MiniMax** por la regla del proyecto; para eso queda `php artisan obrava:test-ai`.
- Se validó sintaxis PHP con `php-parser` (npm) y balance de directivas Blade.
- `composer audit` quedó sin avisos.
- No se modificó el esquema existente: las migraciones de IA son aditivas.

## Pendientes

- PHP 8.5.13 y Composer 2.11.3 ya instalados y enlazados; `composer install` completado.
- Ejecutar `php artisan migrate --force` en producción (ver [[Migraciones 2026-12-02]]).
- Ejecutar `php artisan obrava:test-ai` con la clave real.
- Probar RFQ con texto y PDF, chat y búsqueda.
- Definir retención de conversaciones y monitoreo de tokens/costos.
- Agregar tests automatizados de IA (hoy no existen).

## Relacionado

- [[IA y BRAVO]]
- [[Hallazgos 2026-12-01]]
- [[Checklist de producción]]
- [[QA y pruebas]]
