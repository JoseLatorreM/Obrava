---
tags:
  - obrava
  - plataforma
  - web
aliases:
  - Web pública
  - Sitio público
updated: 2026-12-01
---

# Web pública

Sitio comercial en Blade + Livewire bajo el layout `layouts.app`, con identidad V4.2 y navegación azul/amarilla. No requiere autenticación salvo el carrito/checkout y el acceso a "Mi empresa".

> [!info] Fuente
> `routes/web.php`, `app/Http/Controllers/HomeController.php`, `CatalogController.php`, `PublicRfqController.php`, `InstitutionalController.php`, `resources/views/layouts/app.blade.php`, `resources/views/layouts/partials/navbar.blade.php`.

## Páginas y rutas

| Ruta | Nombre | Controlador | Contenido |
|---|---|---|---|
| `/` | `inicio` | `HomeController@index` | Hero V4.2, categorías, productos destacados. |
| `/productos` | `catalogo` | `CatalogController@index` | Catálogo con Livewire `CatalogBrowser`. |
| `/categoria/{slug}` | `categoria.show` | `CatalogController@category` | Categoría y subcategorías activas. |
| `/producto/{slug}` | `producto.show` | `CatalogController@product` | Ficha, logística, atributos y relacionados. |
| `/empresas` | `empresas.info` | `PublicRfqController@empresas` | Propuesta "OBRAVA Empresas". |
| `/solicitar-cotizacion` | `rfq.public.create` | `PublicRfqController@create` | Formulario público de requerimiento. |
| `/solicitud-recibida` | `rfq.recibida` | `PublicRfqController@recibida` | Confirmación con folio. |
| `/cotizacion-publica/{token}` | `cotizacion.publica.show` | `PublicQuoteController@show` | Cotización referencial de BRAVO con precios netos de referencia. |
| `/cotizacion-publica/{token}/pdf` | `cotizacion.publica.pdf` | `PublicQuoteController@pdf` | PDF de la cotización referencial. |
| `POST /cotizacion-publica/{token}/requerimiento` | `cotizacion.publica.rfq` | `PublicQuoteController@toRfq` | Precarga el listado en el formulario público. |
| `/conocenos` | `conocenos` | `InstitutionalController@conocenos` | Página CMS (`pages`). |
| `/contacto` | `contacto` | `InstitutionalController@contacto` | Formulario y canales. |
| `/terminos-y-condiciones` | `legal.terminos` | `InstitutionalController@terminos` | Página CMS. |
| `/politicas` | `legal.politicas` | `InstitutionalController@politicas` | Página CMS. |
| `/sitemap.xml` | `sitemap` | `InstitutionalController@sitemap` | Categorías y productos activos. |
| `/robots.txt` | `robots` | Closure | `Disallow` si preview, si no `Allow` + sitemap. |
| `/carrito` | `carrito.index` | `CartController@index` | Carrito Livewire. |
| `/cotizar` | `cotizacion.create/store` | `QuoteController` | Cotización desde carrito. |
| `/checkout` | `checkout.*` | `CheckoutController` | Solo si checkout directo y Webpay están activos. |

Las rutas de autenticación las registra Fortify (`/login`, `/register`, `/forgot-password`, 2FA, passkeys).

## Componentes Livewire

| Componente | Función |
|---|---|
| `product-search-bar` | Buscador con sugerencias. |
| `cart-counter` | Contador del carrito en navbar. |
| `add-to-cart-button` | Agregar producto (solo si hay precio visible). |
| `catalog-browser` | Filtros y paginación del catálogo. |
| `cart-manager` | Edición de cantidades y totales. |
| `public-bravo-chat` | Chat flotante de BRAVO en `/`: 3 guías, precios netos y cotización referencial. |

## Visibilidad de precios

`SiteSettings::public_prices_enabled` decide si el público ve precios. Si está apagado (default), las tarjetas muestran "Precio B2B empresas verificadas" y el CTA es **Cotizar**, no comprar. Los usuarios con `canViewPrivatePrices()` ven precio aunque el flag público esté apagado.

BRAVO público muestra **precios netos de referencia (+ IVA)** del catálogo, incluso si `public_prices_enabled` está apagado, y deriva al registro de empresa para acceder a **descuentos y condiciones especiales**. Su cotización referencial y su PDF incluyen neto unitario, subtotal, IVA y total referencial. El chat vive en `/` y se controla con `OBRAVA_PUBLIC_CHAT_ENABLED`.

## Requerimiento público

- Acepta nombre, email, teléfono, RUT validado, región, dirección, fecha requerida, texto (máx. 10.000) y adjunto (máx. 5 MB).
- Exige al menos texto o archivo.
- Se procesa con `RfqIntakeService`, con canal `web_publico`.
- Si el visitante está autenticado y tiene empresa, el RFQ se asocia a ella.
- Throttle: **10 por minuto**.
- La confirmación muestra el folio, sin datos internos.

## Registro y acceso empresa

- `/registro-empresa` solo funciona con `COMPANY_REGISTRATION_ENABLED=true`; si no, muestra una pantalla de registro cerrado.
- Throttle: 6 por minuto en el alta y 10 por minuto en invitaciones.
- La navbar alterna entre "Crear cuenta empresa" y "Solicitar acceso empresa" según el flag.
- Los formularios de empresa están fuera del layout público (vistas propias).

## Contacto y contenido

- `contacto` guarda `ContactMessage` y envía correo al `contact_email` configurado.
- Throttle: 8 por minuto.
- `conocenos`, `terminos` y `politicas` leen `Page` publicado por slug; si no existe, muestran contenido por defecto.
- El pie y la navegación leen categorías activas y datos de `SiteSettings`.

## SEO y preview

- `OBRAVA_NOINDEX` (default `true`) activa `noindex, nofollow, noarchive` en meta y cabecera `X-Robots-Tag`.
- `robots.txt` bloquea todo en preview.
- El sitemap incluye inicio, catálogo, institucionales, categorías y productos activos.
- No hay Open Graph ni datos estructurados implementados.

## Relacionado

- [[Portal empresarial]]
- [[Sistema de diseño V4.2]]
- [[Seguridad y permisos]]
- [[Rutas y endpoints]]
