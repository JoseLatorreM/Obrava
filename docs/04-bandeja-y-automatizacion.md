# 04 · Bandeja de respuestas y envío programado

## 1. Objetivo

Que las campañas puedan programarse para una fecha y hora, y que las respuestas de los
clientes lleguen al panel para leerlas y contestarlas sin salir de OBRAVA.

## 2. Decisiones

| Tema | Decisión |
|---|---|
| Automatización | Programar fecha/hora. **Sin recurrencia** |
| Lectura de respuestas | IMAP del buzón `ventas@obrava.cl` (993, IMAPS) |
| Envío de respuestas | SMTP del mismo buzón, para conservar el hilo y la carpeta Enviados |
| Envío masivo | Resend, sin cambios |
| Alcance de la bandeja | Todo lo que llegue a `ventas@obrava.cl`, marcando si viene de una campaña |

## 3. Automatización del envío

`CampaignSender` toma solo campañas en `enviando` cuya `scheduled_at` sea nula o ya pasó.
El scheduler sigue corriendo cada 5 minutos y respeta el cupo diario.

Una campaña programada queda en `programada` hasta que llega la hora; ahí pasa a `enviando`
y se despacha por lotes.

## 4. Bandeja

### Lectura
- `obrava:sync-inbox` cada 5 minutos.
- Conecta por IMAP, lee los últimos 7 días (configurable) y **no marca como leído**.
- Deduplica por `message_id`, así que se puede correr muchas veces sin duplicar.

### Hilos
- Si el correo tiene `In-Reply-To`, se busca el mensaje citado y se usa su hilo.
- Si no, se busca por asunto normalizado (sin `Re:`/`Fwd:`) y correo del remitente.
- Si no existe, se crea un hilo nuevo.
- El hilo se enlaza al contacto por correo y, si corresponde, a la campaña de origen.

### Respuesta
- Se envía por el mailer `mailbox` (SMTP de `ventas@obrava.cl`).
- Lleva `In-Reply-To` y `References` del último mensaje entrante.
- Se guarda como mensaje saliente en el hilo, con su propio `message_id`.
- El asunto se responde con `Re: ` si no lo trae.

## 5. Modelo de datos

### `email_threads`
`id`, `email_contact_id` nullable, `email_campaign_id` nullable, `subject`, `last_message_at`,
`unread_count`, `status` (`open`/`closed`), timestamps.

### `email_messages`
`id`, `email_thread_id`, `direction` (`inbound`/`outbound`), `from_email`, `from_name`,
`to_email`, `subject`, `body_text`, `body_html`, `message_id` único, `in_reply_to`,
`received_at`, `sent_at`, timestamps.

## 6. Configuración

```dotenv
MAIL_INBOX_HOST=mail.obrava.cl
MAIL_INBOX_IMAP_PORT=993
MAIL_INBOX_SMTP_PORT=465
MAIL_INBOX_USERNAME=ventas@obrava.cl
MAIL_INBOX_PASSWORD=
MAIL_INBOX_DAYS=7
MAIL_INBOX_LIMIT=50
```

Mailer `mailbox` en `config/mail.php`, separado del `smtp` transaccional y del `campaigns`
de Resend.

## 7. Seguridad

- Las credenciales del buzón viven solo en `.env`.
- El sistema **no borra ni marca leídos** los correos del buzón: solo los copia.
- El HTML entrante se sanea al mostrarse en el panel.
- Permiso `can_manage_campaigns` para ver la bandeja y responder.
- Toda respuesta deja `AuditEvent`.

## 8. Fases

1. Programación de campañas (`scheduled_at`).
2. Tablas, enums y modelos de hilos y mensajes.
3. Servicio de lectura IMAP y comando `obrava:sync-inbox`.
4. Mailer `mailbox`, Mailable de respuesta y servicio de envío.
5. Recurso Filament "Bandeja" con hilo y respuesta.
6. Pruebas manuales con un correo real.
