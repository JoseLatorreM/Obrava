---
tags:
  - obrava
  - plataforma
  - catalogo
aliases:
  - Catálogo
  - Sincronización
  - Importación
updated: 2026-12-01
---

# Catálogo y sincronización

El catálogo separa **producto maestro** (ficha canónica) de **oferta de proveedor** (precio, stock y condiciones). Un producto puede tener varias ofertas y el sistema elige la mejor. Hay tres entradas: APIs externas, planillas de empresas y ficha manual.

> [!info] Fuente
> `app/Services/ProductSync/*`, `app/Services/SupplierImportPipeline.php`, `app/Services/Catalog/CompanyCatalogImportService.php`, `app/Services/OfferComparator.php`, `app/Models/Product.php`, `app/Models/SupplierOffer.php`, `app/Filament/Resources/ProductResource.php`.

## Modelo

```mermaid
flowchart LR
    API[API proveedor] --> SYNC[ProductSyncService]
    XLS[Planilla empresa] --> CAT[CompanyCatalogImportService]
    MAN[Ficha manual] --> CAT
    CAT --> PIPE[SupplierImportPipeline]
    SYNC --> PIPE
    PIPE --> M[Producto maestro]
    PIPE --> O[Oferta proveedor]
    O --> CMP[OfferComparator]
    CMP --> PUB[Precio y stock publicados]
```

| Entidad | Contenido |
|---|---|
| `Product` | SKU OBRAVA (`OBR-000000`), SKU, MPN, GTIN, nombre, categoría, marca, unidad, empaque, norma, logística, precio y stock publicados. |
| `SupplierOffer` | SKU externo, nombre, costo neto, moneda, stock, estado, MOQ, plazo, TTL, retiro, logística de origen, hash de importación. |
| `Supplier` | Proveedor con TTL, buffer de stock, costo de retiro y autorización de publicación. |

## Reglas de publicación

- El **precio del maestro** se recalcula con la mejor oferta vigente (`refreshMasterPublishedSnapshot`).
- El **stock publicado** es el stock efectivo de la mejor oferta (stock − buffer).
- Una oferta solo compite si el proveedor está activo y **autorizado para publicación**.
- Se rechazan ofertas vencidas, con unidad distinta, bajo MOQ, sin stock o marcadas `needs_review`.
- La imagen solo se publica si `has_authorized_image = true`; si no, la ficha muestra un placeholder.
- Los campos bloqueados (`locked_fields`) no se sobrescriben en la sincronización.
- `content_hash` evita reescribir productos sin cambios.

## Sincronización por API

`ProductSyncService`:

- `syncCatalog()` recorre categorías y productos paginados (máx. 200 páginas), crea/actualiza maestros y **desactiva** los que desaparecen de la fuente.
- `syncStockAndPrices()` actualiza precio y stock de los productos ya vinculados.
- Cada ejecución crea un `SyncRun` con estadísticas, estado y mensaje.
- Los errores no destruyen el catálogo: el run queda fallido y el catálogo anterior se mantiene.

Conectores:

| Driver | Uso |
|---|---|
| `mock` | Catálogo de prueba local. |
| `rest` | API JSON genérica con mapeo configurable (`product_map`, rutas, paginación, auth). |

Configuración de `rest`: `base_url`, autenticación (`none`, `bearer`, `api_key`, `basic`), endpoints, rutas de ítems, mapeo de campos, `price_includes_tax`, `tax_rate` y `margin_percent`.

## Pipeline de importación

`SupplierImportPipeline::importBatch()` aplica 5 etapas idempotentes:

1. **Obtener** las filas.
2. **Validar** SKU, nombre y costo > 0.
3. **Normalizar** unidad, logística y hash.
4. **Homologar** por GTIN, marca + MPN o vínculo existente.
5. **Publicar** maestro y oferta.

Garantías:

- Reimportar el mismo lote **no duplica** productos ni ofertas.
- Una **unidad incompatible** no se fusiona en silencio: queda en revisión.
- Un lote vacío o fallido no inventa stock ni borra el catálogo.
- Solo un **snapshot completo** desactiva ofertas ausentes.
- El TTL de la oferta se renueva en cada importación.

## Carga desde el portal (empresas)

`CompanyCatalogImportService`:

- Plantillas CSV y XLSX generadas sin dependencias externas (ZipArchive + XML OOXML).
- CSV con BOM y `;` para Excel Chile.
- XLSX con hoja `Productos` y hoja `Instrucciones`.
- Preview fila por fila con errores, peso volumétrico y modo de publicación.
- Commit idempotente; si la empresa no está activa, todo queda en revisión.
- Ficha individual con validación estricta de logística.

### Validaciones de la planilla

- Extensiones permitidas: `.xlsx`, `.csv`; bloquea `.xlsm`, `.xlsb`, `.exe`, `.bat`, `.js`.
- Tamaño máximo 8 MB; máximo 1.000 filas.
- Columnas obligatorias: SKU, nombre y costo neto.
- Unidades permitidas: `unidad`, `par`, `caja`, `pack`, `saco`, `rollo`, `metro`, `litro`, `kg`, `balde`, `juego`.
- Detecta fórmulas e inyección de prompts en celdas.
- Calcula peso volumétrico `largo × ancho × alto / 4000`.

## Seguridad de archivos

- Los adjuntos de RFQ se guardan en `storage/app/private/rfq-attachments` con hash SHA-256.
- Los archivos de catálogo no se conservan: se procesan y se guarda el preview en JSON.
- Los certificados y CAF se guardan cifrados en `storage/app/private/sii`.

## Observaciones

> [!warning] Puntos a revisar
> - `CompanyCatalogImportService` tiene 1.031 líneas y genera OOXML a mano; conviene evaluar PHPSpreadsheet y dividir el servicio.
> - La plantilla XLSX no aplica estilos, validaciones de datos ni anchos de columna.
> - El catálogo de empresa y el pipeline de proveedores comparten lógica pero son servicios distintos; hay duplicación parcial.
> - No hay sincronización incremental de imágenes ni descarga de imágenes remotas: solo se referencian URLs.

## Relacionado

- [[Reglas comerciales y pricing]]
- [[Portal empresarial]]
- [[Capa de datos]]
- [[Panel administrativo]]
