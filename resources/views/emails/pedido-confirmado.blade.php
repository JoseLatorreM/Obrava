<div style="font-family: Inter, Arial, sans-serif; color: #0B1F3B; max-width: 600px; margin: 0 auto;">
    <div style="background: #0B1F3B; color: #FFFFFF; padding: 20px; border-bottom: 4px solid #F4C542;">
        <h2 style="margin: 0;">OBRAVA<span style="color: #F4C542;">.CL</span></h2>
        <p style="margin: 4px 0 0; font-size: 12px; color: #CBD5E1;">Soluciones industriales · Tu aliado de abastecimiento.</p>
    </div>
    <div style="padding: 20px; border: 1px solid #CBD5E1; background: #FFFFFF;">
        <h3 style="color: #0B1F3B; margin-top: 0;">Pedido {{ $order->number }} confirmado</h3>
        <p>Hola {{ $order->customer_name }}, registramos tu pedido correctamente.</p>
        <p><strong>Total (IVA incl.):</strong> ${{ number_format($order->total, 0, ',', '.') }}</p>
        <p><strong>Modalidad de entrega:</strong> {{ $order->delivery_method->label() }}</p>
    </div>
</div>
