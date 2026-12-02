<div style="font-family: Inter, Arial, sans-serif; color: #0B1F3B; max-width: 600px; margin: 0 auto;">
    <div style="background: #0B1F3B; color: #FFFFFF; padding: 20px; border-bottom: 4px solid #F4C542;">
        <h2 style="margin: 0;">OBRAVA<span style="color: #F4C542;">.CL</span></h2>
        <p style="margin: 4px 0 0; font-size: 12px; color: #CBD5E1;">Soluciones industriales · Tu aliado de abastecimiento.</p>
    </div>
    <div style="padding: 20px; border: 1px solid #CBD5E1; background: #FFFFFF;">
        <h3 style="color: #0B1F3B; margin-top: 0;">Transferencia declarada · Orden {{ $order->number }}</h3>
        <p><strong>Empresa:</strong> {{ $order->business_name ?: $order->customer_name }}</p>
        <p><strong>Monto declarado:</strong> ${{ number_format($payment->amount, 0, ',', '.') }}</p>
        <p><strong>Pagador:</strong> {{ $payment->payer_name }}{{ $payment->payer_rut ? ' · '.$payment->payer_rut : '' }}</p>
        <p><strong>Fecha de transferencia:</strong> {{ $payment->transfer_date?->format('d/m/Y') ?: 'No indicada' }}</p>
        <p><strong>Referencia:</strong> {{ $payment->transfer_reference ?: 'No indicada' }}</p>
        <p style="color: #64748B; font-size: 13px;">El comprobante va adjunto a este correo. Confirma la recepción del pago desde el panel de órdenes para marcarla como pagada y emitir el DTE si corresponde.</p>
    </div>
</div>
