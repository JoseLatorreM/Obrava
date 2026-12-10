# 02 · Requisitos — Envío masivo de correos

## 1. Requisitos funcionales

| ID | Requisito | Prioridad |
|---|---|---|
| RF-01 | Crear listas de correo con nombre y origen declarado | Alta |
| RF-02 | Importar contactos desde CSV (correo, nombre, empresa) con deduplicación por lista | Alta |
| RF-03 | Validar formato de correo y rechazar inválidos sin abortar la importación | Alta |
| RF-04 | Crear campaña con nombre, asunto, remitente, cuerpo HTML y versión texto | Alta |
| RF-05 | Previsualizar la campaña antes de enviarla | Alta |
| RF-06 | Enviar solo a contactos en estado `suscrito` | Alta |
| RF-07 | Respetar un cupo diario configurable y reanudar automáticamente al día siguiente | Alta |
| RF-08 | Excluir siempre correos en la lista de supresión | Alta |
| RF-09 | Incluir enlace de baja firmado y cabecera `List-Unsubscribe` en cada envío | Alta |
| RF-10 | Procesar webhook de Resend: entregado, rebote, queja | Alta |
| RF-11 | Agregar automáticamente a supresión los rebotes duros y las quejas | Alta |
| RF-12 | Pausar y reanudar una campaña en curso | Media |
| RF-13 | Ver contadores por campaña: enviados, fallidos, rebotes, bajas | Media |
| RF-14 | Registrar origen y fecha del consentimiento de cada contacto | Alta |
| RF-15 | Exportar resultados de una campaña a CSV | Baja |

## 2. Requisitos no funcionales

| ID | Requisito |
|---|---|
| RNF-01 | El envío no bloquea la web: todo pasa por cola |
| RNF-02 | Tasa máxima de 8 correos/segundo (margen sobre los 10 req/s de Resend) |
| RNF-03 | Idempotencia: un contacto no recibe la misma campaña dos veces |
| RNF-04 | El correo transaccional nunca compite por el cupo reservado |
| RNF-05 | HTML responsive, mobile-first, con texto plano alternativo |
| RNF-06 | Accesibilidad: contraste, `alt` en imágenes, tamaño mínimo de texto |
| RNF-07 | Reintentos acotados (3) y sin bloquear el lote por un fallo individual |
| RNF-08 | Trazabilidad: quién creó, quién envió y cuándo |

## 3. Reglas de negocio

1. **Cupo diario de campaña** = `min(límite configurado, cuota del plan − reserva transaccional)`.
   Por defecto: Free 100 − 10 de reserva = **90 campaña/día**.
2. El cupo se cuenta por **día calendario UTC** y se reinicia a las 00:00 UTC.
3. Una campaña en `enviando` sigue viva hasta agotar destinatarios; el scheduler la retoma.
4. Un contacto con `baja`, `rebote duro` o `queja` **nunca** recibe otra campaña.
5. Una campaña no se puede editar después de enviar el primer correo.
6. El remitente es siempre `ventas@obrava.cl` con nombre visible de OBRAVA.
7. Todo envío incluye identificación del remitente y domicilio o razón social.
8. Un fallo individual no detiene el lote; se registra y se sigue.
9. El sistema no reintenta un rebote duro.
10. Solo roles con permiso de marketing pueden crear y enviar campañas.
11. El sistema no supera **2.900 correos por mes calendario UTC**; al llegar al 90 % avisa a Admin.

## 4. Criterios de aceptación

- **CA-01** Campaña de 500 contactos con cupo 60: envía 60, queda en `enviando` y al día
  siguiente envía los 60 siguientes, hasta terminar.
- **CA-02** Un contacto que se dio de baja antes del envío no recibe el correo y aparece como
  `omitido`.
- **CA-03** Importar un CSV con 100 filas y 12 duplicados crea 88 contactos.
- **CA-04** Un correo con formato inválido se rechaza y se informa en el resumen de importación.
- **CA-05** Un rebote duro del webhook agrega el correo a supresión y lo marca `rebotado`.
- **CA-06** El enlace de baja funciona sin sesión y actualiza el estado a `baja`.
- **CA-07** El correo transaccional de una orden se envía aunque el cupo de campaña esté agotado.
- **CA-08** La campaña no se envía dos veces al mismo contacto aunque el job se reintente.

## 5. Fuera de alcance

Constructor visual, automatizaciones, A/B testing, segmentación por comportamiento y envío
desde el portal del cliente.
