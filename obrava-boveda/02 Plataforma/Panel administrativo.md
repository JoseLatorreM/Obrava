---
tags:
  - obrava
  - plataforma
  - admin
aliases:
  - Panel administrativo
  - Admin
  - Filament
updated: 2026-12-01
---

# Panel administrativo

Backoffice en **Filament 5** bajo `/admin`, con login propio y navegación agrupada por operación. Está pensado para el equipo de OBRAVA: verificación de empresas, catálogo, pricing, RFQ, cotizaciones, órdenes, SII, integraciones y auditoría.

> [!info] Fuente
> `app/Providers/Filament/AdminPanelProvider.php`, `app/Filament/**`, `routes/admin.php`, `app/Http/Controllers/Admin/AdminAuthController.php`.

## Acceso

- Login propio en `/admin/login` (throttle 5/min).
- Solo usuarios **staff**; un cliente recibe **404**.
- Los atajos `/panel` y `/administracion` redirigen al admin solo a staff.
- El panel usa el guard `web` y el middleware `AdminAuthenticate` (extiende el de Filament).
- Marca: logo horizontal, azul `#0B1F3B`, amarillo `#F4C542`, tipografía Inter.

## Navegación

| Grupo | Recursos / páginas |
|---|---|
| **Operaciones** | Requerimientos (RFQ), Cotizaciones, Órdenes |
| **Facturación SII** | Documentos emitidos (DTE), Folios CAF, Emisor y Firma Digital |
| **Empresas** | Empresas B2B |
| **Catálogo** | Productos maestros, Categorías, Proveedores, Ofertas de proveedor |
| **Reglas Comerciales** | Reglas de precio, Zonas de despacho |
| **Integraciones API** | Fuentes API, Historial de sincronizaciones |
| **Contenido** | Páginas institucionales, Mensajes de contacto |
| **Configuración** | Usuarios y clientes, Bitácora de auditoría, Políticas y datos |

Dashboard con widget de métricas: empresas activas/pendientes, RFQ abiertos, cotizaciones vigentes y órdenes en curso.

## Acciones destacadas

### Empresas

- **Verificar y activar:** cambia a `activa`, registra verificador, promueve ofertas pendientes del proveedor vinculado y deja auditoría.
- Edición de datos, contacto, direcciones y crédito. Los campos de crédito se deshabilitan si el usuario no puede gestionarlos.

### Catálogo e integraciones

- **Fuentes API → Probar:** ejecuta `testConnection()` del conector.
- **Fuentes API → Sincronizar catálogo:** corre `ProductSyncService` y muestra resultado.
- **Ofertas de proveedor:** costo neto, stock, MOQ, TTL, logística y revisión.
- **Productos maestros:** SKU OBRAVA, MPN/GTIN, categoría, marca, logística, publicación.

### RFQ y cotizaciones

- Edición de cabecera, estado, región y observaciones.
- Homologación de líneas: texto, cantidad, producto y oferta seleccionada.
- Cotizaciones: folio, versión, estado, vigencia, datos del cliente e ítems.

### Órdenes

- Estados independientes de operación, pago y facturación.
- OC cliente, empresa/cliente, totales y coordinador.

### SII

- **Documentos DTE:** descargar PDF/XML, enviar al SII, consultar TrackID y emitir Nota de Crédito (61) con código y motivo.
- **Folios CAF:** solo lectura; muestra ambiente, tipo, rango, próximo folio, disponibles y vencimiento.
- **Emisor y Firma Digital:** datos legales, ambiente, automatizaciones y carga de certificado `.pfx`/`.p12` con contraseña.
- Estos recursos solo son visibles con `SII_ENABLED=true` y roles **admin, finanzas o supervisor**.

## Configuración

### Políticas y datos (`ManageSiteSettings`)

Edita precio público, checkout directo, pedido mínimo, base de umbrales, flete gratis, región, margen, contribución, IVA, contacto y aviso de despacho. También activa o desactiva **BRAVO con IA** (`ai_assistant_enabled`). Cada guardado registra `settings.commercial_policy_updated`.

### Usuarios y clientes

Crea usuarios con rol interno, tipo de cliente, RUT, razón social, giro, teléfono y contraseña.

## Auditoría

- Recurso de solo lectura, sin crear/editar/borrar.
- Muestra fecha, evento, empresa, actor, motivo e IP.
- El modelo `AuditEvent` lanza excepción si se intenta actualizar o eliminar.

## Observaciones

> [!warning] Control de acceso desparejo
> Solo los recursos SII limitan por rol. Cualquier staff puede ver empresas, usuarios, reglas, auditoría, configuración y contenido. Para separar funciones (logística, catálogo, finanzas) hay que agregar `canAccess()`/`canView()` por recurso.

> [!note] Sin edición de settings SII por API
> La configuración SII se guarda directo desde la página; no hay endpoint ni comando para automatizarla.

## Relacionado

- [[Portal empresarial]]
- [[Roles y accesos]]
- [[SII y DTE con LibreDTE]]
- [[Catálogo y sincronización]]
