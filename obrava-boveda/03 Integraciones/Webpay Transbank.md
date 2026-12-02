---
tags:
  - obrava
  - integraciones
  - pagos
aliases:
  - Webpay
  - Transbank
  - Pagos
updated: 2026-12-01
---

# Webpay Transbank

Pago con **Webpay Plus** integrado mediante el SDK oficial de Transbank, detrás de una interfaz propia (`PaymentGateway`) para poder sustituir la pasarela.

> [!warning] Estado actual: próximamente
> Webpay está **deshabilitado** (`WEBPAY_ENABLED=false`) y la interfaz lo muestra como *"Webpay Plus · Próximamente"*. El método de pago activo es la [[Pagos y transferencia|transferencia bancaria]] con comprobante y validación manual. Al activar `WEBPAY_ENABLED=true`, el botón reaparece automáticamente junto a la transferencia.

> [!info] Fuente
> `config/transbank.php`, `app/Services/Payment/WebpayPlusGateway.php`, `app/Services/Payment/Contracts/PaymentGateway.php`, `app/Http/Controllers/CheckoutController.php`, `app/Http/Controllers/PortalController.php`, `app/Providers/AppServiceProvider.php`.

## Configuración

```dotenv
WEBPAY_ENABLED=false
WEBPAY_ENVIRONMENT=integration   # integration | production
WEBPAY_COMMERCE_CODE=
WEBPAY_API_KEY=
WEBPAY_TIMEOUT=30
```

- Si está deshabilitado, las rutas de checkout y pago del portal responden **404**.
- En integración usa las credenciales de prueba del SDK si no se configuran.
- En producción exige comercio y API key reales.

## Flujo de pago

```mermaid
sequenceDiagram
    participant C as Cliente
    participant O as OBRAVA
    participant W as Webpay
    C->>O: Inicia pago
    O->>W: create(buy_order, sesión, monto, retorno)
    W-->>O: token + URL
    O-->>C: Redirección a Webpay
    C->>W: Paga / anula / expira
    W->>O: Retorno con token_ws o TBK_*
    O->>W: commit(token_ws)
    W-->>O: Resultado
    O-->>C: Éxito / rechazo
```

1. Se crea o reutiliza una `Order` en estado `pendiente_pago`.
2. `createTransaction()` arma el `buy_order` (máx. 26 caracteres) y la sesión, y devuelve token y URL.
3. Se guarda `Payment` con estado `initiated`.
4. El cliente paga en Webpay.
5. El retorno se procesa en `/checkout/webpay/retorno`.

## Casos de retorno

El controlador cubre los cuatro escenarios oficiales:

| Caso | Entrada | Acción |
|---|---|---|
| Pago normal | `token_ws` | Commit y evaluación |
| Anulación en formulario | `TBK_TOKEN` + `TBK_ORDEN_COMPRA` | Marca `aborted`, avisa y permite reintentar |
| Timeout | Solo `TBK_ORDEN_COMPRA` | Marca `timeout`, avisa y permite reintentar |
| Retorno inválido o doble | `token_ws` + `TBK_TOKEN` | Rechaza la transacción |

## Confirmación

- **Idempotencia:** si el pago ya está aprobado o la orden pagada, no vuelve a hacer commit.
- **Anti-manipulación:** el monto devuelto debe coincidir con el total de la orden (si viene > 0).
- Si aprueba:
  - `Payment` → `approved` con código de autorización.
  - `Order` → `pagado`, `payment_status = pagado`, `paid_at`.
  - Vacía el carrito.
  - Auditoría `payment.webpay_approved`.
  - Si el emisor SII tiene `auto_issue_on_payment`, emite el DTE (los errores se auditan y no rompen el pago).
  - Envía correo de confirmación.
- Si rechaza: `Payment` → `rejected`, orden `rechazado`.

## Pago desde el portal

- `POST /mi-empresa/ordenes/{order}/pagar-webpay`.
- Valida empresa, visibilidad de precios y que no esté pagada.
- Marca `webpay_origin_portal` en sesión para volver a `/mi-empresa/ordenes`.
- Crea un nuevo `Payment` `initiated` por cada intento; el `buy_order` lleva sufijo de tiempo para no colisionar.

## Origen del pago

El mismo retorno atiende checkout público y portal. La sesión decide a dónde volver y qué mensaje mostrar.

## Detalles técnicos

- El `buy_order` se limpia a alfanumérico/guion y se corta a 26 caracteres.
- El `session_id` se corta a 61 caracteres.
- Timeout configurable (30 s por defecto).
- Se usa un servicio HTTP propio (`LaravelHttpTransbankRequestService`) para que el SDK use el cliente de Laravel.
- Existen métodos `getTransactionStatus()` y `refundTransaction()` en el gateway, pero **no están expuestos** en el panel ni en el portal.

## Pruebas

`tests/Feature/CommerceFlowTest.php` y `SiiAndWebpayIntegrationTest.php` cubren pago aprobado, anulación y emisión automática de DTE. No se ejecutaron en esta documentación.

## Relacionado

- [[Ciclo RFQ → Cotización → Orden]]
- [[SII y DTE con LibreDTE]]
- [[Variables de entorno]]
- [[Checklist de producción]]
