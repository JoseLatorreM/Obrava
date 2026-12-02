<div style="font-family: Inter, Arial, sans-serif; color: #0B1F3B; max-width: 600px; margin: 0 auto;">
    <div style="background: #0B1F3B; color: #FFFFFF; padding: 20px; border-bottom: 4px solid #F4C542;">
        <h2 style="margin: 0;">OBRAVA<span style="color: #F4C542;">.CL</span> — Nuevo mensaje de contacto</h2>
        <p style="margin: 4px 0 0; font-size: 12px; color: #CBD5E1;">Soluciones industriales · Tu aliado de abastecimiento.</p>
    </div>
    <div style="padding: 20px; border: 1px solid #CBD5E1; background: #FFFFFF;">
        <p><strong>Nombre:</strong> {{ $contactMessage->name }}</p>
        <p><strong>Correo:</strong> {{ $contactMessage->email }}</p>
        <p><strong>Teléfono:</strong> {{ $contactMessage->phone ?: '-' }}</p>
        <p><strong>Empresa:</strong> {{ $contactMessage->company ?: '-' }}</p>
        <p><strong>Asunto:</strong> {{ $contactMessage->subject }}</p>
        <p><strong>Mensaje:</strong><br>{{ $contactMessage->message }}</p>
    </div>
</div>
