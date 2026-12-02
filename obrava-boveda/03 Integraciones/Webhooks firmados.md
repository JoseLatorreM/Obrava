---
tags:
  - obrava
  - integraciones
  - webhooks
aliases:
  - Webhooks
  - HMAC
updated: 2026-12-01
---

# Webhooks firmados

Canal de entrada para integrar canales externos (correo, formularios, ERP) que crean requerimientos en OBRAVA. Está **desactivado por defecto** y protegido por firma HMAC, ventana antirreplay e idempotencia.

> [!info] Fuente
> `routes/web.php`, `app/Http/Controllers/PublicRfqController.php`, `app/Services/WebhookIngestionService.php`, `app/Models/WebhookEvent.php`, `config/obrava.php`.

## Endpoint

```
POST /webhooks/{provider}
```

Sin CSRF (`withoutMiddleware([PreventRequestForgery::class])`). Solo responde si `OBRAVA_WEBHOOKS_ENABLED=true`; si no, **404**.

## Cabeceras obligatorias

| Cabecera | Contenido |
|---|---|
| `X-Obrava-Event-Id` | Identificador único del evento. |
| `X-Obrava-Signature` | HMAC-SHA256 hexadecimal. |
| `X-Obrava-Timestamp` | Marca de tiempo Unix en segundos. |

Si falta alguna, responde `401`.

## Firma

```
expected = HMAC_SHA256(secret, "{timestamp}.{raw_payload}")
```

- Se compara con `hash_equals` (tiempo constante).
- Ventana máxima: **300 segundos** (`obrava.webhooks.tolerance_seconds`).
- Secreto: `OBRAVA_WEBHOOK_SECRET`.

## Idempotencia y antirreplay

- Clave única `(provider, event_id)` en `webhook_events`.
- Si el evento ya existe, responde `{ "duplicate": true }` sin reprocesar.
- Se guarda hash SHA-256 del payload, estado (`processing`, `processed`, `failed`) y error.
- Un fallo deja el evento en `failed` y audita `webhook.failed`.

## Procesamiento

Hoy el único tipo implementado es `rfq.inbound`:

```json
{
  "type": "rfq.inbound",
  "subject": "Repuesto para faena",
  "body": "10 unidades de ...",
  "sender_name": "Contacto",
  "sender_email": "contacto@proveedor.cl",
  "sender_phone": "+569..."
}
```

Se transforma en un RFQ con canal `{provider}` y `idempotency_key = "{provider}:{eventId}"`, pasando por el mismo `RfqIntakeService` que la web y el portal.

## Respuestas

| Situación | HTTP | Cuerpo |
|---|---|---|
| Procesado | 200 | `{"status":"ok","duplicate":false}` |
| Duplicado | 200 | `{"status":"ok","duplicate":true}` |
| Firma inválida, replay o error | 401 | `{"error":"..."}` |
| Módulo apagado | 404 | — |

## Riesgos

> [!danger] Configuración
> - Si `OBRAVA_WEBHOOK_SECRET` queda vacío, el HMAC es trivialmente reproducible. **Nunca** habilitar webhooks sin secreto.
> - No hay rotación de secreto ni múltiples secretos para transición.
> - No hay reintento saliente ni notificación al emisor cuando el evento falla.
> - El evento fallido no se reprocesa automáticamente; requiere intervención.

## Relacionado

- [[Seguridad y permisos]]
- [[Ciclo RFQ → Cotización → Orden]]
- [[Variables de entorno]]
