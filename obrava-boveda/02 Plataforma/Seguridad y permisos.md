---
tags:
  - obrava
  - plataforma
  - seguridad
aliases:
  - Seguridad
  - Permisos
updated: 2026-12-01
---

# Seguridad y permisos

La plataforma aplica defensa en profundidad: autenticación fuerte, autorización por membresía, ocultamiento de datos internos, cifrado de secretos, validación de entrada, cabeceras de seguridad, auditoría y controles de archivos.

> [!info] Fuente
> `app/Http/Middleware/*`, `app/Providers/FortifyServiceProvider.php`, `app/Providers/Filament/AdminPanelProvider.php`, `bootstrap/app.php`, `app/Models/*`, `app/Services/WebhookIngestionService.php`, `app/Rules/ValidRut.php`.

## Autenticación

- **Fortify** con login, registro, recuperación, actualización de perfil y contraseña.
- **2FA** con confirmación y contraseña; **passkeys** WebAuthn.
- Login limitado a **5 intentos/minuto** por email+IP.
- 2FA limitado a 5/min; passkeys a 10/min.
- Contraseñas mínimas de 8 caracteres (regla de Fortify).
- El registro público de Fortify está activo (`Features::registration()`), aunque el registro B2B formal vive en `/registro-empresa`.
- El admin tiene login separado y rechaza cuentas no staff.

## Autorización

- `EnsureActiveCompanyMembership` protege todo el portal y valida la membresía en servidor.
- `EnsureUserIsStaff` y `AdminAuthenticate` protegen el panel; cliente → 404.
- Permisos finos en enums: `UserRole`, `CompanyMemberRole`.
- Cupos de aprobación por membresía (`approval_limit`).
- Anti-IDOR en RFQ, cotizaciones, órdenes, facturas, ofertas y empresas.
- Descargas de PDF/XML validan empresa, visibilidad de precios y existencia del archivo.
- El checkout de confirmación permite acceso por sesión (`order_access_{id}`) o por pertenencia.

## Protección de datos

| Dato | Protección |
|---|---|
| Costo de proveedor, retiro, dirección de origen, hash | `$hidden` en `SupplierOffer`. |
| Precio B2B del producto | `$hidden` en `Product`. |
| Costos, márgenes y snapshot de cotización | `$hidden` en `Quote` y `QuoteItem`. |
| Costos internos de orden | `$hidden` en `Order`. |
| Credenciales de APIs y proveedores | Cast `encrypted:array`. |
| Certificado `.pfx` y contraseña | Archivo privado + cast `encrypted`. |
| XML de CAF | Cast `encrypted`. |
| Rutas de PDF/XML/POD | `$hidden` y disco `local`. |
| Tokens de invitación | `$hidden` en `Membership`. |

Nunca se confía en un `company_id` enviado por el cliente: siempre se resuelve desde la membresía activa.

## Cabeceras y navegador

`SecurityHeadersMiddleware` agrega a todas las respuestas web:

- `X-Frame-Options: SAMEORIGIN`
- `X-Content-Type-Options: nosniff`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Cross-Origin-Opener-Policy: same-origin`
- `Permissions-Policy` sin cámara, micrófono, geolocalización ni pago
- `X-Robots-Tag: noindex` en preview
- Elimina `X-Powered-By`

CSRF activo en formularios web; el webhook se excluye explícitamente y se protege con HMAC.

## Validación de entrada

- RUT con `ValidRut` (módulo 11) y normalización `Rut::clean/format`.
- Validación de enum con `Rule::enum`.
- Límites de longitud y tamaño en todos los formularios.
- Archivos: 5 MB en RFQ, 8 MB en catálogo, extensiones y filas limitadas.
- Parseo determinista de texto y planillas, con detección de inyección de prompts/fórmulas.
- No se ejecutan macros ni fórmulas de Excel.

## Rate limiting

| Acción | Límite |
|---|---|
| Login | 5/min por email+IP |
| 2FA | 5/min |
| Passkeys | 10/min |
| Registro de empresa | 6/min |
| Aceptar invitación | 10/min |
| RFQ público | 10/min |
| Contacto | 8/min |
| Login admin | 5/min |

## Webhooks

- Firma `HMAC-SHA256` sobre `timestamp.payload`.
- Ventana antirreplay de 300 s.
- Idempotencia por `(provider, event_id)`.
- Secreto en `OBRAVA_WEBHOOK_SECRET`; si está vacío, la firma no es segura.
- El endpoint solo existe con `OBRAVA_WEBHOOKS_ENABLED=true`.

## Auditoría

- Eventos append-only; el modelo prohíbe actualizar y eliminar.
- Registra actor, empresa, tipo, entidad, estado anterior/posterior, motivo, correlación e IP.
- Eventos: registro de empresa, verificación, membresías, RFQ, cotizaciones, pagos, DTE, descargas, settings y webhooks fallidos.

## IA y datos

- El chat BRAVO se guarda por usuario + empresa en `ai_conversations` y `ai_messages`; no se mezcla entre empresas.
- El contexto enviado a MiniMax incluye datos de la empresa y del usuario, pero **nunca costos internos, márgenes ni datos de otras empresas**.
- Los precios y totales solo se incluyen si el usuario tiene `canViewPrices`.
- La IA no ejecuta acciones: no crea RFQ, órdenes ni pagos.
- Rate limits: 20 mensajes/min y 30 búsquedas/min por usuario; RFQ 20/min en portal.
- La clave `MINIMAX_API_KEY` vive solo en `.env`; nunca en base ni en el repositorio.
- Los prompts incluyen defensas contra inyección y el resultado del RFQ se valida contra catálogo, oferta, stock y pricing.
- El texto de PDF se extrae con `pdftotext` y se envía al modelo; si falla, el archivo va a revisión.

## Riesgos abiertos

> [!danger] Revisar antes de producción
> 1. **Registro público de Fortify** permite crear cuentas sin empresa; si se mantiene, conviene limitarlo o redirigirlo al registro B2B.
> 2. **Sin 2FA obligatorio** para staff ni para aprobadores de empresa.
> 3. **Sin CSP** (`Content-Security-Policy`) en las cabeceras.
> 4. **Secretos de webhook vacíos** por defecto; si se habilita sin configurar, cualquiera podría firmar.
> 5. **Permisos del panel** no segmentados por rol fuera de SII.
> 6. **Sin bloqueo de cuenta** tras intentos fallidos; solo rate limit.
> 7. **Documentos privados sin política de retención** ni respaldo automatizado.
> 8. **Sin antivirus real** en adjuntos; se valida extensión y tamaño, no contenido malicioso.
> 9. **Chat IA persistido** sin política de retención, anonimización ni borrado automático.
> 10. **Sin monitoreo de tokens/costos** por empresa ni alertas de consumo.
> 11. **IA síncrona** en RFQ: un PDF grande puede aumentar la latencia; no hay cola.
> 12. **Dependencia de `pdftotext`** en el servidor; sin poppler, el PDF no se interpreta.

## Relacionado

- [[Roles y accesos]]
- [[Webhooks firmados]]
- [[Checklist de producción]]
- [[Hallazgos 2026-12-01]]
