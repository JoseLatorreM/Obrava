---
tags:
  - obrava
  - integraciones
  - pagos
aliases:
  - Transferencia bancaria
  - Pagos manuales
updated: 2026-12-02
---

# Pagos y transferencia bancaria

Método de pago principal de OBRAVA.CL mientras **Webpay Plus** queda como *próximamente*. El cliente declara la transferencia desde el portal empresa y adjunta el comprobante; un administrador confirma la recepción antes de cerrar la orden.

> [!info] Fuente
> `app/Services/Payment/BankTransferService.php`, `app/Services/Payment/PaymentApprovalService.php`, `app/Http/Controllers/PortalBankTransferController.php`, `app/Filament/Resources/OrderResource.php`, `app/Settings/SiteSettings.php`, `database/migrations/2026_12_03_000001_add_transfer_fields_to_payments.php`, `database/settings/2026_12_03_000001_add_bank_transfer_settings.php`.

## Flujo

```mermaid
sequenceDiagram
    participant C as Cliente
    participant O as Portal OBRAVA
    participant A as Admin
    C->>O: Abre orden pendiente y elige "Pagar por transferencia"
    O-->>C: Datos bancarios, monto y referencia (N° orden)
    C->>O: Declara pagador, fecha, referencia y comprobante PDF/JPG/PNG
    O->>O: Payment bank_transfer · pending_verification
    O->>A: Correo interno con comprobante adjunto
    A->>O: Confirma recepción en Filament
    O->>O: Orden pagada + auditoría + DTE si auto_issue_on_payment
    A-->>C: (sin correo automático) estado visible en el portal
```

1. El portal ofrece la transferencia solo si `bank_transfer_enabled` y los datos bancarios están completos.
2. El comprobante es **obligatorio** (PDF, JPG, JPEG o PNG, máximo 5 MB).
3. Se guarda en disco privado (`storage/app/private/payments/receipts/{order_id}`) con nombre aleatorio y hash SHA-256.
4. La orden pasa a `payment_status = verificando_transferencia`.
5. El admin puede **confirmar** o **rechazar con motivo**.
6. Al rechazar, la orden vuelve a `pendiente` y el cliente puede subir un nuevo comprobante.
7. Al confirmar, se reutiliza `PaymentApprovalService`: orden `pagado`, `paid_at`, auditoría, DTE automático opcional y sin correo al cliente (decisión de producto).

## Estados

| `payment_status` | Significado |
|---|---|
| `pendiente` | Sin pago declarado |
| `verificando_transferencia` | Comprobante recibido, pendiente de validación |
| `credito_aprobado` | Condición comercial a crédito; no aplica transferencia |
| `pagado` | Pago confirmado por administración |
| `rechazado` / `reembolsado` | Resultado de una pasarela o reverso |

`payments.status` para transferencia: `pending_verification`, `approved`, `rejected`.

## Notificaciones

Al declararse una transferencia se dispara `BankTransferNotifier`:

1. **Correo interno** a `bank_transfer_email` (o `sales_email` si está vacío) con el comprobante adjunto.
2. **Notificación en la campana del panel** (Filament database notifications) para usuarios con rol **Admin, Finanzas o Supervisor**. Incluye empresa, monto, orden y botón **Revisar orden**.
3. Si el correo o la notificación fallan, el pago **no se cae**: el error queda auditado (`payment.bank_transfer_notification_failed` / `payment.bank_transfer_panel_notification_failed`).

La campana consulta cada 30 segundos por defecto.

## Configuración (BD, no código)

En **Admin → Políticas y datos → Pago por transferencia bancaria**:

- `bank_transfer_enabled`
- `bank_name`
- `bank_account_type`
- `bank_account_number`
- `bank_account_holder`
- `bank_account_rut`
- `bank_transfer_email` (recibe el comprobante; si está vacío usa `sales_email`)
- `bank_transfer_instructions`

## Puesta en marcha

```bash
php artisan migrate --force
php artisan settings:clear-cache   # solo si SETTINGS_CACHE_ENABLED=true
```

Migraciones nuevas:

- `database/migrations/2026_12_03_000001_add_transfer_fields_to_payments.php` (campos de comprobante y verificación).
- `database/migrations/2026_12_03_000002_create_notifications_table.php` (campana de notificaciones del panel).
- `database/settings/2026_12_03_000001_add_bank_transfer_settings.php` (datos bancarios).

Después del deploy, completar los datos bancarios en **Admin → Políticas y datos** antes de difundir el medio de pago.

## Seguridad

- La orden se resuelve siempre por la empresa activa de la membresía; nunca por `company_id` del request.
- Solo roles con visibilidad de precios (o staff) pueden pagar.
- El comprobante solo lo descarga el staff o la empresa dueña de la orden (`/comprobantes/{payment}`).
- Monto fijado por el servidor desde `order.total`; el formulario no lo envía.
- Cada intento genera un `Payment` nuevo; no se reutilizan comprobantes rechazados.

## Filament

En `OrderResource`:

- **Confirmar transferencia** (solo si hay `pending_verification` y el rol puede gestionar DTE).
- **Rechazar transferencia** con motivo obligatorio.
- **Ver comprobante** en pestaña nueva.
- La columna Pago muestra etiquetas legibles y colores por estado.
- La **campana** del panel muestra las transferencias declaradas para Admin, Finanzas y Supervisor.

## Webpay

- El código sigue intacto y detrás de `WEBPAY_ENABLED=false`.
- En portal y checkout aparece como **"Webpay Plus · Próximamente"**.
- Al activarlo, el botón de Webpay vuelve a mostrarse junto a la transferencia.

## Pendientes

- No hay conciliación automática con cartola bancaria.
- No se envía correo al cliente al confirmar la transferencia.
- Falta una vista de detalle de orden en el portal; hoy la acción vive en el listado y en la pantalla de transferencia.

## Relacionado

- [[Webpay Transbank]]
- [[Ciclo RFQ → Cotización → Orden]]
- [[Portal empresarial]]
- [[SII y DTE con LibreDTE]]
