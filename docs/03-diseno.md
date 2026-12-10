# 03 · Diseño — Envío masivo de correos

## 1. Arquitectura

Tres capas, igual que el resto del proyecto:

```
UI (Filament)  →  Servicios de dominio  →  Infraestructura (Resend + cola)
```

| Capa | Responsabilidad |
|---|---|
| `app/Filament/Resources` | Listas, contactos y campañas. No calcula cupos ni envía |
| `app/Services/Mail` | Importación, cupo diario y orquestación del envío |
| `app/Jobs` | Un job por destinatario, con reintentos acotados |
| `app/Mail` | `CampaignMail`: plantilla HTML + texto plano |
| `app/Http/Controllers` | Baja pública y webhook de Resend |

El correo transaccional sigue usando el mailer `smtp` actual. Las campañas usan un mailer
nuevo, `campaigns`, con transporte `resend`.

## 2. Modelo de datos

### `email_lists`
`id`, `name`, `description`, `source`, `created_by`, timestamps.

### `email_contacts`
`id`, `email_list_id`, `email`, `name`, `company_name`, `status` (pendiente, suscrito, baja,
rebotado, queja), `consent_source`, `consent_at`, `meta` (json), timestamps.
Único por `(email_list_id, email)`; índice por `email`.

### `email_campaigns`
`id`, `email_list_id`, `name`, `subject`, `preheader`, `body_html`, `body_text`,
`from_name`, `from_email`, `reply_to`, `status` (borrador, programada, enviando, pausada,
terminada, cancelada), `scheduled_at`, `total_recipients`, `sent_count`, `failed_count`,
`created_by`, timestamps.

### `email_sends`
`id`, `email_campaign_id`, `email_contact_id`, `provider_id`, `status` (en cola, enviado,
entregado, rebotado, queja, fallido, omitido), `error`, `sent_at`, timestamps.
Único por `(email_campaign_id, email_contact_id)` → garantiza idempotencia.

### `email_suppressions`
`id`, `email`, `reason` (baja, rebote duro, queja, manual), `source`, timestamps.
Único por `email`.

## 3. Cupo diario

```
cupo = min(límite_configurado, cuota_plan − reserva)
enviados_hoy = email_sends del día UTC en estado enviado/entregado
disponible = max(0, cupo − enviados_hoy)
```

Si el acumulado del mes UTC alcanza `OBRAVA_MAIL_MONTHLY_LIMIT` (2.900 por defecto), el envío
se detiene hasta el mes siguiente y se avisa a Admin. Con 90/día, un mes de 31 días deja ~110
correos de margen sobre las 3.000 del plan.

Por defecto con plan Free: `min(90, 100 − 10) = 90` campañas al día. La reserva de 10 cubre
pruebas y margen operativo.

El día es UTC: el cupo se reinicia a las 00:00 UTC (21:00 de Chile en horario de verano).

> El correo transaccional sale por el SMTP del hosting, no por Resend, así que no consume este
> cupo. Si algún día se migra el transaccional a Resend, las campañas deben bajar a ~60/día.

## 4. Flujo de envío

```mermaid
flowchart TD
    A[Importar CSV] --> B[Contactos suscritos]
    B --> C[Crear campaña]
    C --> D[Previsualizar y enviar]
    D --> E[Scheduler cada 5 min]
    E --> F{¿Cupo disponible?}
    F -- No --> G[Espera al día UTC siguiente]
    G --> E
    F -- Sí --> H[Despacha N jobs]
    H --> I[CampaignMail vía Resend]
    I --> J[Webhook: entregado / rebote / queja]
    J --> K[Actualiza estado y supresión]
```

1. `obrava:send-campaigns` corre cada 5 minutos.
2. Toma las campañas en estado `enviando`, calcula el cupo y despacha como máximo ese número.
3. Cada job envía un correo, marca `email_sends` y actualiza contadores.
4. Si el cupo se agota, no hace nada y la campaña sigue `enviando` hasta el día siguiente.
5. El webhook de Resend actualiza entregas, rebotes y quejas.

No hay reanudación manual: el scheduler es la reanudación.

## 5. Bajas y supresión

- Cada correo lleva `List-Unsubscribe: <https://obrava.cl/baja/{token}>` y
  `List-Unsubscribe-Post: List-Unsubscribe=One-Click`.
- `/baja/{token}` usa URL firmada de Laravel con el `id` del contacto, sin login.
- Al darse de baja: contacto a `baja` y fila en `email_suppressions`.
- El envío excluye todo correo presente en supresión, sin importar la lista.

## 6. Webhook de Resend

- Ruta `POST /webhooks/resend`, fuera de sesión, sin CSRF.
- Resend firma con Svix: se valida `svix-id`, `svix-timestamp` y `svix-signature` contra el
  secreto `RESEND_WEBHOOK_SECRET`.
- Eventos: `email.delivered`, `email.bounced`, `email.complained`, `email.failed`.
- Rebote duro o queja → `email_suppressions` automático.

## 7. Cola y tasa

- Un job `SendCampaignEmail` por destinatario, `tries = 3`, backoff exponencial.
- Middleware `RateLimited` a **8 por segundo** (margen sobre los 10 req/s de Resend).
- Fallo individual: se registra en `email_sends` y el lote continúa.
- Si Resend responde 429 por cuota, el job no reintenta: se reprograma al día siguiente.

## 8. Configuración

```dotenv
RESEND_API_KEY=
RESEND_WEBHOOK_SECRET=
OBRAVA_MAIL_CAMPAIGN_FROM=ventas@obrava.cl
OBRAVA_MAIL_CAMPAIGN_FROM_NAME=OBRAVA
OBRAVA_MAIL_DAILY_LIMIT=60
OBRAVA_MAIL_RESERVE=40
OBRAVA_MAIL_RATE=8
```

`config/obrava.php` → bloque `mail`; `config/mail.php` → mailer `campaigns` con transporte
`resend` y llave desde `services.resend.key`.

## 9. Panel (Filament)

| Pantalla | Acciones |
|---|---|
| Listas | Crear, ver contactos, importar CSV, exportar |
| Campañas | Crear, previsualizar, enviar, pausar, ver métricas |
| Supresión | Ver y agregar manualmente |

La previsualización es obligatoria antes de pasar a `enviando`.

## 10. Seguridad

- Permiso nuevo `can_manage_campaigns`; sin él no se crean ni envían campañas.
- El historial de importaciones y envíos queda en `AuditEvent`.
- El HTML de la campaña se sanea al guardar (scripts y `on*` prohibidos).
- El API key y el secreto del webhook viven solo en `.env`.
- El enlace de baja no expone el correo en la URL.

## 11. Plan de pruebas

Solo se ejecuta cuando el usuario lo pida, según la regla del proyecto:

1. Importación con duplicados e inválidos.
2. Cupo: 500 contactos, cupo 60 → 60 hoy, 60 mañana.
3. Baja previa al envío → omitido.
4. Webhook de rebote duro → supresión.
5. Transaccional funcionando con cupo de campaña agotado.
6. Idempotencia con job reintentado.

## 12. Fases de implementación

1. Paquete `resend/resend-php`, mailer `campaigns` y prueba de envío de un correo.
2. Migraciones y modelos.
3. Importación de CSV.
4. Envío con cupo y scheduler.
5. Bajas y supresión.
6. Webhook.
7. Panel Filament y métricas.

## 13. Pendientes antes de codificar

- `RESEND_API_KEY` en `.env` (local y servidor).
- Confirmar que el dominio `obrava.cl` está verificado en Resend y que `ventas@obrava.cl`
  está habilitado como remitente.
- Tamaño de la lista inicial y plan contratado.
