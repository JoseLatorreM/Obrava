---
tags:
  - obrava
  - referencia
  - rutas
aliases:
  - Rutas
  - Endpoints
updated: 2026-12-01
---

# Rutas y endpoints

Todas las rutas web están en `routes/web.php` y `routes/admin.php`. Las de autenticación las registra Fortify.

> [!info] Fuente
> `routes/web.php`, `routes/admin.php`, `config/fortify.php`, `bootstrap/app.php`.

## Públicas

| Método | URI | Nombre | Notas |
|---|---|---|---|
| GET | `/` | `inicio` | Inicio. |
| GET | `/productos` | `catalogo` | Catálogo. |
| GET | `/categoria/{slug}` | `categoria.show` | Categoría activa. |
| GET | `/producto/{slug}` | `producto.show` | Ficha activa. |
| GET | `/empresas` | `empresas.info` | OBRAVA Empresas. |
| GET | `/solicitar-cotizacion` | `rfq.public.create` | Formulario RFQ. |
| POST | `/solicitar-cotizacion` | `rfq.public.store` | Throttle 10/min. |
| GET | `/solicitud-recibida` | `rfq.recibida` | Confirmación por folio. |
| GET | `/cotizacion-publica/{token}` | `cotizacion.publica.show` | Cotización referencial de BRAVO, ligada a sesión. |
| GET | `/cotizacion-publica/{token}/pdf` | `cotizacion.publica.pdf` | PDF referencial con precios netos de referencia. |
| POST | `/cotizacion-publica/{token}/requerimiento` | `cotizacion.publica.rfq` | Precarga el formulario público. |
| GET | `/registro-empresa` | `empresa.registro` | Solo si el flag está activo. |
| POST | `/registro-empresa` | `empresa.registro.store` | Throttle 6/min. |
| GET | `/invitacion/{token}` | `empresa.invitacion.show` | Enlace válido 7 días. |
| POST | `/invitacion/{token}` | `empresa.invitacion.accept` | Throttle 10/min. |
| GET | `/carrito` | `carrito.index` | Carrito. |
| GET | `/cotizar` | `cotizacion.create` | Cotización desde carrito. |
| POST | `/cotizar` | `cotizacion.store` | Crea cotización. |
| GET | `/cotizacion/{quote}` | `cotizacion.show` | Acceso por dueño/sesión. |
| GET | `/cotizacion/{quote}/pdf` | `cotizacion.pdf` | PDF. |
| GET | `/checkout` | `checkout.index` | Solo con checkout directo. |
| POST | `/checkout` | `checkout.store` | Solo con Webpay activo. |
| GET/POST | `/checkout/webpay/retorno` | `checkout.webpay.return` | Retorno Transbank. |
| GET | `/pedido/{order}/confirmacion` | `checkout.confirmacion` | Acceso por dueño/sesión. |
| GET | `/comprobantes/{payment}` | `payments.receipt` | Staff o empresa dueña de la orden. |
| POST | `/webhooks/{provider}` | `webhooks.ingest` | Sin CSRF; HMAC; flag. |
| GET | `/conocenos` | `conocenos` | Página CMS. |
| GET | `/contacto` | `contacto` | Contacto. |
| POST | `/contacto` | `contacto.store` | Throttle 8/min. |
| GET | `/terminos-y-condiciones` | `legal.terminos` | Página CMS. |
| GET | `/politicas` | `legal.politicas` | Página CMS. |
| GET | `/sitemap.xml` | `sitemap` | Categorías y productos. |
| GET | `/robots.txt` | `robots` | Según preview. |
| GET | `/up` | — | Health check Laravel. |

## Mi cuenta

| Método | URI | Nombre |
|---|---|---|
| GET | `/mi-cuenta` | `cuenta.index` |
| PUT | `/mi-cuenta/perfil` | `cuenta.perfil.update` |
| POST | `/mi-cuenta/direcciones` | `cuenta.direcciones.store` |
| DELETE | `/mi-cuenta/direcciones/{address}` | `cuenta.direcciones.destroy` |

## Portal Empresa

Requieren `auth` + `EnsureActiveCompanyMembership`.

| Método | URI | Nombre |
|---|---|---|
| POST | `/mi-empresa/cambiar-empresa` | `portal.switch-company` |
| GET | `/mi-empresa` | `portal.resumen` |
| GET | `/mi-empresa/bravo` | `portal.bravo` |
| GET | `/mi-empresa/catalogo` | `portal.catalogo` |
| POST | `/mi-empresa/catalogo/agregar` | `portal.catalogo.add` |
| POST | `/mi-empresa/catalogo/vaciar` | `portal.catalogo.clear` |
| GET | `/mi-empresa/mis-productos` | `portal.mis-productos.index` |
| GET | `/mi-empresa/mis-productos/plantilla-xlsx` | `portal.mis-productos.template.xlsx` |
| GET | `/mi-empresa/mis-productos/plantilla-csv` | `portal.mis-productos.template.csv` |
| POST | `/mi-empresa/mis-productos/importar` | `portal.mis-productos.upload` |
| GET | `/mi-empresa/mis-productos/importaciones/{import}` | `portal.mis-productos.preview` |
| POST | `/mi-empresa/mis-productos/importaciones/{import}/confirmar` | `portal.mis-productos.commit` |
| GET/POST | `/mi-empresa/mis-productos/nuevo` | `portal.mis-productos.create/store` |
| GET/PUT | `/mi-empresa/mis-productos/{offer}/editar` | `portal.mis-productos.edit/update` |
| GET | `/mi-empresa/cotizador` | `portal.cotizador` |
| GET | `/mi-empresa/cotizador/plantilla` | `portal.cotizador.template` |
| POST | `/mi-empresa/cotizador` | `portal.rfq.store` |
| GET | `/mi-empresa/requerimientos/{rfq}` | `portal.rfq.show` |
| GET | `/mi-empresa/cotizaciones` | `portal.cotizaciones` |
| GET | `/mi-empresa/cotizaciones/{quote}` | `portal.cotizaciones.show` |
| GET | `/mi-empresa/cotizaciones/{quote}/pdf` | `portal.cotizaciones.pdf` |
| POST | `/mi-empresa/cotizaciones/{quote}/aprobar` | `portal.cotizaciones.approve` |
| GET | `/mi-empresa/ordenes` | `portal.ordenes` |
| POST | `/mi-empresa/ordenes/{order}/pagar-webpay` | `portal.ordenes.webpay` |
| GET | `/mi-empresa/ordenes/{order}/transferencia` | `portal.ordenes.transferencia` |
| POST | `/mi-empresa/ordenes/{order}/transferencia` | `portal.ordenes.transferencia.store` |
| GET | `/mi-empresa/despachos` | `portal.despachos` |
| GET | `/mi-empresa/facturas` | `portal.facturas` |
| GET | `/mi-empresa/facturas/{invoice}/pdf` | `portal.facturas.pdf` |
| GET | `/mi-empresa/facturas/{invoice}/xml` | `portal.facturas.xml` |
| GET | `/mi-empresa/presupuestos` | `portal.presupuestos` |
| GET | `/mi-empresa/reportes` | `portal.reportes` |
| GET | `/mi-empresa/mi-ejecutivo` | `portal.ejecutivo` |
| GET | `/mi-empresa/configuracion` | `portal.configuracion` |
| PUT | `/mi-empresa/configuracion/empresa` | `portal.configuracion.company` |
| POST | `/mi-empresa/configuracion/departamentos` | `portal.configuracion.departments` |
| POST | `/mi-empresa/configuracion/invitar` | `portal.configuracion.invite` |
| DELETE | `/mi-empresa/configuracion/miembros/{member}` | `portal.configuracion.revoke` |

## Admin

| Método | URI | Nombre | Notas |
|---|---|---|---|
| GET | `/admin/login` | `admin.login` | Login propio. |
| POST | `/admin/login` | `admin.login.store` | Throttle 5/min. |
| POST | `/admin/logout` | `filament.admin.auth.logout` | Logout. |
| GET | `/panel`, `/administracion` | `admin.shortcut` | Solo staff. |
| GET | `/admin` | Filament | Panel. |
| GET | `/admin/cotizaciones/{quote}/pdf` | `admin.cotizaciones.pdf` | Solo staff. |
| GET | `/admin/dte/{invoice}/pdf` | `admin.dte.pdf` | Solo staff + SII. |
| GET | `/admin/dte/{invoice}/xml` | `admin.dte.xml` | Solo staff + SII. |

## Autenticación (Fortify)

| Método | URI | Función |
|---|---|---|
| GET/POST | `/login` | Inicio de sesión. |
| GET/POST | `/register` | Registro público. |
| GET/POST | `/forgot-password` | Solicitar reset. |
| GET/POST | `/reset-password/{token}` | Reset. |
| POST | `/logout` | Cerrar sesión. |
| GET/POST | `/user/two-factor-*` | 2FA. |
| GET/POST | `/user/passkeys` | Passkeys. |
| GET/PUT | `/user/profile-information` | Perfil. |
| PUT | `/user/password` | Contraseña. |

> [!warning] Registro público
> `/register` está activo y crea usuarios sin empresa. Es independiente del registro B2B formal. Ver [[Hallazgos 2026-12-01]].

## Comandos artisan

| Comando | Uso |
|---|---|
| `obrava:sync-catalog` | Encola sincronización de catálogo. |
| `obrava:sync-stock` | Encola stock y precios. |
| `obrava:test-mail {email}` | Prueba SMTP. |

## Relacionado

- [[Web pública]]
- [[Portal empresarial]]
- [[Panel administrativo]]
