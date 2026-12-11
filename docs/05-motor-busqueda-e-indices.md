# Motor de búsqueda e índices · 2026-12-11

Resumen versionado de la sesión que reemplazó la búsqueda literal por un motor con tokenización, ranking, índice compuesto y backfill de descripción corta. La memoria extendida vive en `obrava-boveda/99 Bitácora/2026-12-11 Motor de búsqueda, índices y deploy.md` (carpeta local, ignorada por git).

## Problema

BRAVO y el catálogo no encontraban productos que sí existían:

- La IA devolvía frases (`guantes nitrilo`) y el SQL buscaba la frase contigua.
- La barra del catálogo no manejaba plural/singular (`cascos` devolvía 1; `casco` 65).
- El OR sin ranking llenaba el top 5/8 con productos irrelevantes.
- `short_description` estaba vacío en 10.606 de 10.614 productos.
- El RFQ buscaba la descripción completa como frase.
- La IA recibía 12 categorías aleatorias de 403 y las aplicaba como filtro duro.

## Motor

- `app/Services/Catalog/CatalogSearchService.php`: tokeniza, exige todas las palabras, relaja a OR, resuelve marcas/categorías una vez, busca también en atributos públicos y ordena por relevancia.
- `app/Services/Catalog/CatalogRelevanceScorer.php`: SKU exacto > nombre > marca/categoría > descripción corta > atributos públicos > descripción limpia.
- `app/Support/SearchText.php`: stopwords, plural/singular (stems de al menos 4 letras), género, acentos, sinónimos, SKU, códigos numéricos (`2785-20` y `278520`), fracciones (`3/8`) y limpieza de HTML/CSS.
- `app/Services/Catalog/Data/SearchOptions.php`: límite, score mínimo, filtros suaves y modo estricto.
- Se aplicó en BRAVO portal/público/WhatsApp, buscador IA, catálogo público, catálogo del portal, barra del navbar y RFQ/cotización.
- La IA devuelve palabras sueltas; si devuelve frases, se separan. Categoría, marca y unidad son solo ranking.
- BRAVO recupera el tema del mensaje anterior en seguimientos.

## Base de datos

- 10.614 productos activos, 403 categorías, 140 marcas, 13.253 ofertas.
- Medición antes:
  - Listado del catálogo: 33,8 ms con filesort.
  - Búsqueda `guante` con `EXISTS` por fila: 122 ms.
  - Fallback por `description` longtext: 261–339 ms.
  - SKU exacto: 0,0003 ms.
- Optimización:
  - Marcas/categorías se resuelven una vez y se aplican con `whereIn` sobre `brand_id`/`category_id`.
  - Búsqueda `guante`: 122 → 48 ms.
- Migración `database/migrations/2026_12_11_000001_add_catalog_listing_index_to_products.php`:
  ```sql
  CREATE INDEX products_catalog_listing_idx
    ON products (is_active, is_featured DESC, name);
  ```
  - Listado del catálogo: 33,8 → 0,038 ms con covering index.
- Backfill `obrava:backfill-short-description`:
  - Dry-run: 5.996 productos.
  - Ejecución: 5.996 actualizados.
  - `short_description` no vacío: 8 → 6.004.
  - El fallback a `description` queda solo para productos sin `short_description`.

## P1-06 · Códigos y atributos (2026-12-11)

- `SearchText::tokenGroups` reconoce códigos puramente numéricos con separador (`2785-20`, `10-24`) como SKU, además de los códigos con letras (`C0113`).
- Las variantes de un código incluyen la forma original, compacta (`278520`) y con espacio (`2785 20`), para tolerar cómo lo guardó cada proveedor.
- `CatalogSearchService` busca también en `product_attributes` con `is_public = true`; los datos internos siguen fuera del buscador.
- `CatalogRelevanceScorer` puntúa atributos por debajo de nombre y descripción corta.
- Criterio: buscar `C0113` encuentra la abrazadera, buscar `2785-20` encuentra el esmeril y una búsqueda vacía no rompe el catálogo.

## Polling

- No hay `wire:poll` en portal, chat público ni WhatsApp.
- Solo Filament `SupplierImportBatchResource` hace `poll('5s')` con la página de admin abierta.
- Worker de cola: `queue:work --sleep=3` con cola `database`; tabla `jobs` vacía.
- Scheduler: `sync-stock` cada 15 min y `sync-catalog` diario, pero `api_sources = 0`; inbox y campañas cada 5 min.
- Sesiones, caché y cola están en MySQL; volumen bajo.
- Debounce de buscadores en vivo: 500 ms.

## Deploy

- Commits:
  - `c36bb8a` — motor, índice y backfill.
  - `f1c0ca7` — stems plurales de al menos 4 letras.
- Deploy con `BRANCH=Dev`; migración, cachés, SEO y health check OK.
- Se detectó un error preexistente de SQLite en `queue`/`scheduler` por configuración cacheada vieja. Tras `config:cache` y restart, ambos cargan MySQL y el scheduler ejecuta `send-campaigns`/`sync-inbox` sin errores.

## Verificación

- `Busco arnes` → `ARNES COBRA 3000`.
- `guantes de nitrilo` → `GUANTE NITRILO AZUL` primero.
- `protección auditiva` → `PROT.AUDITIVO OREJERA/CINTILLO`.
- `cascos` → cascos reales.
- `match("Guantes de nitrilo talla M")` → `GUANTE NITRILO AZUL`.
- Se corrigió el falso positivo `arn` de `arnes`, que coincidía con `HUSKVARNA`.

## Operación

```bash
# Verificar conexión de los workers
docker compose exec -T scheduler sh -lc 'HOME=/tmp php artisan tinker --execute="echo config(\"database.default\");"'
docker compose exec -T queue sh -lc 'HOME=/tmp php artisan tinker --execute="echo config(\"database.default\");"'

# Backfill después de importaciones masivas
docker compose exec -T php php artisan obrava:backfill-short-description --dry-run
docker compose exec -T php php artisan obrava:backfill-short-description
```

## Pendientes

- Evaluar FULLTEXT sobre `name`, `short_description` y `description` si se necesita buscar más allá de los primeros 500 caracteres.
- Sanear HTML/CSS en los importadores, no solo al buscar.
- Registrar consultas con 0 resultados para calibrar sinónimos y pesos.
- Ejecutar el backfill después de cada importación masiva.
- Bajar o condicionar el `poll('5s')` de Filament.
- Mover sesiones/caché/cola a Redis si crece la concurrencia.

## Referencias

- `obrava-boveda/03 Integraciones/IA y BRAVO.md`
- `obrava-boveda/05 Operación/Despliegue en VPS.md`
- `obrava-boveda/99 Bitácora/2026-12-11 Motor de búsqueda, índices y deploy.md`
