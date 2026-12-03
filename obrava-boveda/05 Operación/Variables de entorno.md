---
tags:
  - obrava
  - operacion
  - configuracion
aliases:
  - Variables de entorno
  - .env
updated: 2026-12-01
---

# Variables de entorno

El `.env.example` ya incluye el bloque de IA MiniMax. **Siguen faltando** las variables de Webpay, SII y algunos flags generales de OBRAVA, por lo que hay que agregarlas manualmente antes de usarlos.

> [!info] Fuente
> `.env.example`, `config/app.php`, `config/database.php`, `config/obrava.php`, `config/transbank.php`, `config/sii.php`, `config/scout.php`, `config/mail.php`.

## Aplicación

| Variable | Default | Uso |
|---|---|---|
| `APP_NAME` | `Laravel` | Nombre de la app. |
| `APP_ENV` | `local` | Entorno. |
| `APP_KEY` | — | Cifrado. Obligatoria. |
| `APP_DEBUG` | `true` | **Debe ser `false` en producción.** |
| `APP_URL` | `http://localhost:8000` | URLs, passkeys y enlaces de correo. |
| `APP_LOCALE` | `en` | Idioma base de Laravel. |

## Base de datos

| Variable | Default | Uso |
|---|---|---|
| `DB_CONNECTION` | `sqlite` | `sqlite`, `mysql` o `pgsql`. |
| `DB_DATABASE` | `database/database.sqlite` | Ruta o nombre. |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | Servidor. |
| `DB_USERNAME` / `DB_PASSWORD` | — | Credenciales. |

Para producción con MySQL:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=obrava
DB_USERNAME=obrava
DB_PASSWORD=...
```

El `.env` local actual usa SQLite porque no había MySQL instalado en el equipo. Las migraciones son compatibles con MySQL 5.7+ (`json`, FKs InnoDB, `utf8mb4`), pero **deben probarse en staging MySQL** antes de producción.

## Sesión, cola y caché

| Variable | Default | Uso |
|---|---|---|
| `SESSION_DRIVER` | `database` | Sesiones. |
| `SESSION_LIFETIME` | `120` | Minutos. |
| `QUEUE_CONNECTION` | `database` | Requiere worker. |
| `CACHE_STORE` | `database` | Caché. |
| `FILESYSTEM_DISK` | `local` | Disco por defecto. |

## Correo

| Variable | Default | Uso |
|---|---|---|
| `MAIL_MAILER` | `log` | `log`, `smtp`, `resend`, etc. |
| `MAIL_HOST` / `MAIL_PORT` | `127.0.0.1` / `2525` | SMTP. |
| `MAIL_USERNAME` / `MAIL_PASSWORD` | — | Credenciales SMTP. |
| `MAIL_FROM_ADDRESS` | `hello@example.com` | Remitente. |
| `MAIL_FROM_NAME` | `${APP_NAME}` | Nombre del remitente. |

## OBRAVA

| Variable | Default | Uso |
|---|---|---|
| `OBRAVA_NOINDEX` | `true` | Bloquea indexación y agrega `X-Robots-Tag`. |
| `COMPANY_REGISTRATION_ENABLED` | `false` | Habilita `/registro-empresa`. |
| `OBRAVA_WEBHOOKS_ENABLED` | `false` | Habilita `/webhooks/{provider}`. |
| `OBRAVA_WEBHOOK_SECRET` | vacío | Clave HMAC. **Obligatoria si se habilitan webhooks.** |
| `OBRAVA_AI_ENABLED` | `false` | Habilita el cliente MiniMax. |
| `OBRAVA_AI_PROVIDER` | `minimax` | Proveedor activo. |
| `OBRAVA_AI_FALLBACK` | `true` | Cae a modo determinístico si falla. |
| `OBRAVA_AI_TIMEOUT` | `45` | Segundos por llamada. |
| `OBRAVA_AI_MAX_LINES` | `120` | Máximo de líneas interpretadas por RFQ. |
| `OBRAVA_AI_CHAT_HISTORY` | `16` | Mensajes de contexto en BRAVO. |
| `OBRAVA_PUBLIC_CHAT_ENABLED` | `true` | Muestra el chat público de BRAVO en la landing. |
| `OBRAVA_PUBLIC_CHAT_HISTORY` | `12` | Mensajes de contexto del chat público. |
| `OBRAVA_PUBLIC_CHAT_RATE` | `20` | Mensajes por minuto por sesión + IP. |
| `OBRAVA_PUBLIC_QUOTE_RATE` | `6` | Cotizaciones referenciales por minuto. |
| `OBRAVA_PUBLIC_QUOTE_TTL` | `60` | Minutos de vigencia del enlace de la cotización. |
| `MINIMAX_BASE_URL` | `https://api.minimax.io/v1` | Endpoint OpenAI-compatible. |
| `MINIMAX_API_KEY` | vacío | Clave de MiniMax. **Solo en `.env`.** |
| `MINIMAX_MODEL` | `MiniMax-M3.1-Flash` | Modelo. |
| `MINIMAX_REASONING_EFFORT` | `low` | `low`, `medium`, `high`, `xhigh` o `max`. |
| `MINIMAX_MAX_TOKENS` | `8192` | Tope de salida (incluye razonamiento). |
| `PDFTOTEXT_BINARY` | `pdftotext` | Binario de poppler para extraer texto de PDF. |
| `OBRAVA_COMMERCIAL_PARAMETERS` | ruta del JSON TEC02 | Ruta alternativa a los parámetros comerciales publicados. |
| `OBRAVA_WHATSAPP_ENABLED` | `false` | Flag de WhatsApp (sin implementación). |
| `OBRAVA_WHATSAPP_ENDPOINT` | vacío | Endpoint futuro. |
| `OBRAVA_WHATSAPP_TOKEN` | vacío | Token futuro. |

## Webpay

| Variable | Default | Uso |
|---|---|---|
| `WEBPAY_ENABLED` | `false` | Habilita checkout y pago del portal. |
| `WEBPAY_ENVIRONMENT` | `integration` | `integration` o `production`. |
| `WEBPAY_COMMERCE_CODE` | integración | Código de comercio. |
| `WEBPAY_API_KEY` | integración | API key. |
| `WEBPAY_TIMEOUT` | `30` | Segundos. |

## SII

| Variable | Default | Uso |
|---|---|---|
| `SII_ENABLED` | `false` | Habilita facturación electrónica. |
| `SII_ENVIRONMENT` | `certificacion` | `certificacion` (Maullín) o `produccion` (Palena). |
| `SII_EMITTER_RUT` | vacío | RUT emisor. |
| `SII_EMITTER_RAZON_SOCIAL` | `OBRAVA SPA` | Razón social. |
| `SII_EMITTER_GIRO` | giro por defecto | Giro tributario. |
| `SII_EMITTER_ACTECO` | `466302` | Actividad económica. |
| `SII_EMITTER_DIRECCION` / `COMUNA` / `CIUDAD` | `Santiago` | Casa matriz. |
| `SII_RESOLUCION_FECHA` | `2026-01-01` | Fecha de resolución. |
| `SII_RESOLUCION_NUMERO` | `0` | Número de resolución. |
| `SII_AUTO_ISSUE_ON_PAYMENT` | `false` | Emite DTE al aprobar pago. |
| `SII_AUTO_SEND_TO_SII` | `false` | Transmite el sobre al emitir. |

## Búsqueda

| Variable | Default | Uso |
|---|---|---|
| `SCOUT_DRIVER` | `collection` | Motor de búsqueda. |
| `SCOUT_PREFIX` | vacío | Prefijo de índices. |
| `SCOUT_QUEUE` | `false` | Encolar indexación. |
| `SCOUT_IDENTIFY` | `false` | Identificar usuario (Algolia). |

## Faltantes en `.env.example`

> [!warning] Deuda de configuración
> Ya está incluido el bloque de IA (`OBRAVA_AI_*`, `MINIMAX_*`, `PDFTOTEXT_BINARY`). Siguen faltando:
> - `OBRAVA_NOINDEX`
> - `COMPANY_REGISTRATION_ENABLED`
> - `OBRAVA_WEBHOOKS_ENABLED`
> - `OBRAVA_WEBHOOK_SECRET`
> - `OBRAVA_WHATSAPP_*`
> - `WEBPAY_*`
> - `SII_*`
>
> Sin esto, un entorno nuevo no descubre qué flags existen ni con qué defaults seguros arranca.

## Relacionado

- [[Puesta en marcha local]]
- [[Despliegue y preview]]
- [[Checklist de producción]]
