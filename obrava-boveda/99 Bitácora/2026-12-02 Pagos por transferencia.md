---
tags:
  - obrava
  - bitacora
  - pagos
aliases:
  - Pagos por transferencia 2026-12-02
updated: 2026-12-02
---

# 2026-12-02 · Pagos por transferencia y Webpay próximamente

## Objetivo

Habilitar el **pago por transferencia bancaria** como método disponible en el portal empresa y dejar **Webpay Plus** visible como *"Próximamente"* hasta su activación comercial.

## Decisiones tomadas

1. **Comprobante obligatorio**: PDF, JPG, JPEG o PNG de hasta 5 MB.
2. **Confirmación manual** por un rol con `canManageDte` (Admin, Finanzas o Supervisor) desde Filament.
3. **Sin correo al cliente** al confirmar; el estado se ve en el portal.
4. **Solo portal de órdenes**; el checkout público sigue deshabilitado por política.
5. **Una cuenta bancaria** configurable en `SiteSettings` (sin múltiples cuentas ni moneda extranjera).
6. **Notificaciones internas**: correo con comprobante + campana del panel.
7. **Rechazo reabre el pago**: la orden vuelve a `pendiente` y el cliente puede subir otro comprobante.

## Implementado

### Configuración

- `SiteSettings`: `bank_transfer_enabled`, `bank_name`, `bank_account_type`, `bank_account_number`, `bank_account_holder`, `bank_account_rut`, `bank_transfer_email`, `bank_transfer_instructions`.
- `ManageSiteSettings`: sección **Pago por transferencia bancaria**. Banco, número y titular son obligatorios cuando el método está activo.
- Migración de settings: `database/settings/2026_12_03_000001_add_bank_transfer_settings.php`.

### Datos

- Migración `2026_12_03_000001_add_transfer_fields_to_payments.php`: pagador, RUT, fecha, referencia, comprobante privado (path, nombre, mime, tamaño, SHA-256), verificación y motivo de rechazo.
- Migración `2026_12_03_000002_create_notifications_table.php`: tabla `notifications` para la campana de Filament.

### Lógica

- `BankTransferService`: declarar, confirmar y rechazar; guarda el comprobante en `storage/app/private/payments/receipts/{order_id}` con nombre aleatorio y hash.
- `PaymentApprovalService`: cierre común de pagos aprobados (orden pagada, auditoría, DTE automático opcional, correo opcional). **Webpay ahora lo reutiliza** sin cambiar su comportamiento.
- `BankTransferNotifier`: correo interno con adjunto + notificación en la campana para Admin/Finanzas/Supervisor, con enlace a la orden.
- `PortalBankTransferController`: pantalla de pago, declaración y descarga segura del comprobante.
- `BankTransferActions`: acciones de Filament separadas de `OrderResource`.

### Interfaz

- Portal `/mi-empresa/ordenes`: botón **Pagar por transferencia** y estado **Transferencia en revisión**; Webpay apagado se muestra como **Webpay Plus · Próximamente**.
- Nueva vista `portal/ordenes/transferencia.blade.php` con datos bancarios, monto, referencia (N° orden) y formulario.
- Checkout público: el botón Webpay pasa a aviso de *próximamente* cuando el flag está apagado.
- Correo `emails/transferencia-declarada.blade.php`.
- Panel admin: campana de notificaciones (`->databaseNotifications()`), etiquetas y colores de `payment_status`.

## Flujo

```text
Orden pendiente → cliente declara transferencia + comprobante
→ payment_status = verificando_transferencia
→ correo interno + campana del panel
→ admin confirma o rechaza
→ confirmado: orden pagada, auditoría y DTE si auto_issue_on_payment
→ rechazado: orden vuelve a pendiente y el cliente reintenta
```

## Puesta en marcha

```bash
php artisan migrate --force
php artisan settings:clear-cache   # si SETTINGS_CACHE_ENABLED=true
php artisan config:clear
```

Después: completar la cuenta bancaria en **Admin → Políticas y datos** y verificar que `bank_transfer_email` (o `sales_email`) tenga un buzón real.

## Archivos principales

- `app/Services/Payment/BankTransferService.php`
- `app/Services/Payment/BankTransferNotifier.php`
- `app/Services/Payment/PaymentApprovalService.php`
- `app/Http/Controllers/PortalBankTransferController.php`
- `app/Filament/Resources/OrderResource/Actions/BankTransferActions.php`
- `app/Filament/Pages/ManageSiteSettings.php`
- `resources/views/portal/ordenes/transferencia.blade.php`
- `resources/views/emails/transferencia-declarada.blade.php`
- `routes/web.php`

## Pendientes y riesgos

- Conciliación bancaria **manual**: no hay cartola, webhook ni lectura automática del banco.
- **Sin correo al cliente** al confirmar la transferencia (decisión de producto).
- **Sin tests automatizados** del flujo de comprobante.
- **Una sola cuenta bancaria** y una sola moneda (CLP).
- No hay conciliación parcial ni pago dividido.
- Webpay sigue detrás de `WEBPAY_ENABLED=false`; al activarlo reaparece junto a la transferencia.
- Si producción ya tuviera una tabla `notifications`, la migración no la recrea (guarda con `Schema::hasTable`).

## Relacionado

- [[Pagos y transferencia]]
- [[Webpay Transbank]]
- [[Portal empresarial]]
- [[Capa de datos]]
