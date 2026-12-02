---
tags:
  - obrava
  - integraciones
  - opcional
aliases:
  - Integraciones opcionales
  - IA
  - WhatsApp
updated: 2026-12-01
---

# Integraciones opcionales

Hay configuración preparada para IA, WhatsApp, correo y búsqueda. **La IA sí está implementada** con MiniMax ([[IA y BRAVO]]); WhatsApp sigue solo como configuración. Esta nota separa lo que existe de lo que es espacio reservado.

> [!info] Fuente
> `config/obrava.php`, `config/scout.php`, `app/Settings/SiteSettings.php`, `app/Mail/*`, `app/Notifications/ObravaResetPasswordNotification.php`, `routes/console.php`.

## IA

La IA está implementada con **MiniMax** y tiene nota propia: [[IA y BRAVO]]. Cubre interpretación de RFQ, chat BRAVO y búsqueda de catálogo. El flag `site.ai_assistant_enabled` y `OBRAVA_AI_ENABLED` controlan su activación; si falla, cae a modo determinístico.

> [!warning] No vender de más
> El chat y el buscador usan un LLM real, pero **no hay tool calling, streaming ni embeddings**. La cotización sigue pasando por el motor determinista de catálogo, pricing y ofertas.

## WhatsApp

```dotenv
OBRAVA_WHATSAPP_ENABLED=false
OBRAVA_WHATSAPP_ENDPOINT=
OBRAVA_WHATSAPP_TOKEN=
```

- Solo configuración; **no hay servicio, job ni controlador** que envíe mensajes.
- El número de WhatsApp se muestra como dato de contacto en `SiteSettings`.

## Correo transaccional

Implementado con mailables:

| Mailable | Disparador |
|---|---|
| `QuoteCreatedMail` | Cotización creada (cliente y copia a ventas). |
| `OrderConfirmedMail` | Pago aprobado. |
| `CompanyInvitationMail` | Invitación a membresía. |
| `ContactMessageReceivedMail` | Formulario de contacto. |

- `ObravaResetPasswordNotification` personaliza la recuperación de contraseña.
- El remitente sale de `MAIL_FROM_*` y los correos comerciales de `SiteSettings`.
- Comando de prueba: `php artisan obrava:test-mail correo@dominio.cl`.
- Con `MAIL_MAILER=log` los correos se escriben en `storage/logs/laravel.log`.

## Búsqueda

- Laravel Scout con driver `collection` (sin servicio externo).
- `Product` indexa SKU OBRAVA, nombre, SKU, MPN, GTIN, norma y descripciones.
- Configuración lista para Algolia, Meilisearch, Typesense o Turbopuffer, pero no hay credenciales ni índices creados.
- El buscador del catálogo usa consultas `LIKE`, no Scout.

## Sitemap y SEO

- `spatie/laravel-sitemap` genera `/sitemap.xml` con categorías y productos activos.
- `robots.txt` respeta el modo preview.
- No hay Open Graph, Twitter Cards, JSON-LD ni canonical.

## Otros servicios preparados

- **Postmark, Resend, SES y Slack** aparecen en `config/services.php` (plantilla de Laravel) sin uso en el código.
- **Transbank** y **SII** tienen notas propias: [[Webpay Transbank]] y [[SII y DTE con LibreDTE]].

## Relacionado

- [[Variables de entorno]]
- [[Stack y dependencias]]
- [[Puesta en marcha local]]
