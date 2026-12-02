---
tags:
  - obrava
  - plataforma
  - portal
aliases:
  - Portal Empresa
  - Mi empresa
updated: 2026-12-01
---

# Portal empresarial

Área privada de la empresa compradora en `/mi-empresa`. Usa el layout `layouts.portal`: sidebar azul fija con 11 secciones oficiales, topbar con buscador y CTA de cotización, y banner de estado cuando la empresa aún no está verificada.

> [!info] Fuente
> `routes/web.php`, `app/Http/Controllers/PortalController.php`, `PortalCatalogUploadController.php`, `resources/views/portal/**`, `resources/views/layouts/portal.blade.php`, `resources/views/layouts/partials/portal-sidebar.blade.php`.

## Contexto de sesión

- Todo el portal exige `auth` + `EnsureActiveCompanyMembership`.
- El middleware inyecta `activeCompany` y `activeMembership` en el request.
- Si el usuario tiene varias empresas, el selector del sidebar cambia `active_company_id` validando la membresía.
- El sidebar muestra empresa, RUT, estado (Verificada / En revisión), usuario, rol y departamento.
- Los precios se muestran solo si `canViewPrivatePrices()`.
- Todo acceso a registros de otra empresa responde **404** (anti-IDOR).

## Secciones

| Sección | Ruta | Estado | Qué hace |
|---|---|---|---|
| **Resumen** | `/mi-empresa` | Implementado | Compras del mes, cotizaciones, órdenes en tránsito/pendientes y últimos RFQ. |
| **BRAVO IA** | `/bravo` | Implementado | Chat con MiniMax sobre catálogo, órdenes y requerimientos de la empresa. |
| **Catálogo** | `/catalogo` | Implementado | Búsqueda por nombre/SKU/MPN, filtro por categoría, precios privados y canasta de requerimiento. Incluye búsqueda en lenguaje natural con IA. |
| **Mis productos** | `/mis-productos` | Implementado | Venta de la empresa: carga masiva, plantillas, preview, ficha individual y estadísticas. |
| **Cotizador** | `/cotizador` | Implementado | Texto o planilla; prellena con la canasta; elige departamento y entrega. |
| **Cotizaciones** | `/cotizaciones` | Implementado | Listado, detalle, PDF y aceptación con OC. |
| **Órdenes** | `/ordenes` | Implementado | Listado, pago por transferencia con comprobante y Webpay cuando está activo. |
| **Despachos** | `/despachos` | **P1** | Tabla de envíos con ETA; tracking/POD automático pendiente. |
| **Facturas** | `/facturas` | Implementado con flag | DTE emitidos; PDF/XML solo con `SII_ENABLED=true`. |
| **Presupuestos** | `/presupuestos` | **P2** | Placeholder de control presupuestario por obra/departamento. |
| **Reportes** | `/reportes` | **P2** | Placeholder de analítica y exportaciones. |
| **Mi ejecutivo** | `/mi-ejecutivo` | Implementado | Contacto del ejecutivo asignado o mesa de abastecimiento. |
| **Configuración** | `/configuracion` | Implementado | Datos de empresa, departamentos, invitaciones y revocación. |

## Resumen

Métricas calculadas en servidor por empresa:

- Compras del mes (suma de `subtotal`, excluyendo canceladas y rechazadas).
- Cantidad total de cotizaciones.
- Órdenes en preparación/tránsito/despachadas.
- Órdenes pendientes de validación/pago/confirmadas.
- Últimos 8 RFQ con sus cotizaciones.

## Catálogo y canasta

- La canasta de requerimiento vive en **sesión**, por empresa: `b2b_basket_{company_id}`.
- Agregar exige rol con `canCreateRfq()` (administrador, solicitante o aprobador).
- Si el usuario no ve precios, la línea se guarda con `unit_net = 0`; nunca se filtra el costo.
- El cotizador arma el texto inicial con las líneas de la canasta (`cantidad unidad SKU nombre`).
- Vaciar la canasta es una acción explícita.
- **Búsqueda IA:** el bloque superior permite escribir en lenguaje natural; MiniMax extrae palabras, categoría, unidad y marca, y luego se consulta el catálogo real. Si la IA falla, se usan palabras clave deterministas. Rate limit 30/min.

## BRAVO (chat IA)

- Ruta `/mi-empresa/bravo`, componente Livewire `BravoChat`.
- Conversación persistida por usuario + empresa (`ai_conversations`, `ai_messages`).
- Contexto: empresa, rol, visibilidad de precios, conteos de RFQ/cotizaciones/órdenes, últimas órdenes y hasta 5 productos del catálogo.
- Rate limit 20 mensajes/min; máximo 2.000 caracteres por mensaje.
- No crea RFQ ni órdenes: guía al Cotizador.
- Botón **“Preparar cotización”**: convierte la conversación en un listado editable y precarga el Cotizador.
- Ver [[IA y BRAVO]].

## Mis productos (vender en OBRAVA)

- Requiere rol con `canManageCatalog()`.
- `Company::ensureSupplierProfile()` garantiza el proveedor vinculado.
- Estadísticas: total de ofertas, publicadas y en revisión.
- **Plantillas:** CSV (UTF-8 con BOM, separador `;`) y XLSX nativo con dos hojas (`Productos` e `Instrucciones`).
- **Carga:** `.xlsx` o `.csv`, máximo 8 MB y 1.000 filas; rechaza macros y ejecutables.
- **Preview:** valida fila por fila, calcula peso volumétrico y muestra válidas/observadas antes de confirmar.
- **Commit:** idempotente; publica o deja en revisión según la autorización del proveedor.
- **Ficha individual:** alta/edición con ficha logística obligatoria (peso y dimensiones).
- Anti-IDOR: una empresa no puede editar ofertas de otra.
- Si la empresa está pendiente, los productos quedan en revisión y se promueven al verificarse.

Columnas oficiales de la plantilla:

```
sku_empresa, nombre_producto, categoria, marca, modelo_mpn, gtin_ean,
unidad_venta, factor_empaque, costo_neto_clp, stock_disponible,
pedido_minimo_moq, dias_preparacion, peso_kg, largo_cm, ancho_cm, alto_cm,
es_fragil, carga_peligrosa, apilable, requiere_pallet_grua,
comuna_retiro, direccion_retiro, norma_tecnica, descripcion_corta
```

## Cotizaciones

- Listado paginado (15) y detalle con ítems e historial de aprobaciones.
- El PDF exige visibilidad de precios y registra auditoría de descarga.
- Aceptar exige membresía con cupo suficiente; la OC es opcional pero única por empresa.
- La aceptación revalida stock, TTL y costo antes de crear la orden.
- Si la revalidación falla, no se crea la orden y se pide una nueva versión.

## Órdenes y pagos

- Listado paginado con cotización y departamento.
- Pago por transferencia bancaria para órdenes pendientes: comprobante obligatorio, estado `verificando_transferencia` y confirmación manual del admin. Ver [[Pagos y transferencia]].
- Pago Webpay disponible si `WEBPAY_ENABLED=true`; exige visibilidad de precios. Mientras está apagado se muestra como *"Próximamente"*.
- Si ya está pagada, redirige con aviso.
- El retorno de Webpay distingue si el pago vino del portal (`webpay_origin_portal`) para volver a `/ordenes`.

## Facturas

- La lista y las descargas requieren `can_view_invoices` en la membresía; es independiente de `can_view_prices`.
- `can_view_prices` sigue controlando montos de catálogo, cotizaciones y órdenes; `can_view_invoices` controla la lista y descarga de PDF/XML.
- Cada descarga valida empresa, permiso de facturas y existencia del archivo; queda auditada.
- La representación impresa incluye timbre PDF417 (la genera LibreDTE).
- La empresa pendiente de verificación puede descargar sus facturas si tiene el permiso; lo que no puede es comprar/pagar.

## Configuración de empresa

Solo el **Administrador empresa** puede:

- Actualizar giro, teléfono y direcciones (con auditoría `company.updated`).
- Crear departamentos (sin duplicar por nombre).
- Invitar miembros con rol, departamento, visibilidad de precios y cupo; el correo lleva un enlace válido 7 días.
- Revocar accesos; no puede revocar su propia membresía.

> [!warning] Correo en invitaciones
> El enlace de aceptación se incluye también en el mensaje flash de la respuesta. Si el correo falla, el administrador puede copiarlo. No se reintenta automáticamente.

## Relacionado

- [[Modelo B2B]]
- [[Roles y accesos]]
- [[Catálogo y sincronización]]
- [[Ciclo RFQ → Cotización → Orden]]
