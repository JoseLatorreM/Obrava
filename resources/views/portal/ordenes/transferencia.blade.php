@component('layouts.portal', [
    'title' => 'Pago por transferencia · Orden '.$order->number,
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Pago por transferencia',
    'pageSubheading' => 'Orden '.$order->number.' · Transfiere el monto exacto y adjunta el comprobante.',
])
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('portal.ordenes') }}" class="text-xs font-bold text-[#0B1F3B] underline">← Volver a órdenes</a>
        <span class="inline-flex items-center rounded-full border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-1 text-xs font-bold text-[#64748B]">
            {{ $webpayEnabled ? 'Webpay Plus disponible en el listado de órdenes' : 'Webpay Plus · Próximamente' }}
        </span>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            @if ($pending)
                <section class="rounded-lg border border-amber-300 bg-amber-50 p-5 space-y-3">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-amber-900">Transferencia en revisión</h2>
                    <p class="text-sm text-amber-900">
                        Recibimos tu comprobante el {{ $pending->created_at->format('d/m/Y H:i') }}. Nuestro equipo validará la recepción del pago y actualizará la orden.
                    </p>
                    <dl class="grid grid-cols-1 gap-2 text-xs text-amber-900 sm:grid-cols-2">
                        <div><dt class="font-bold">Pagador</dt><dd>{{ $pending->payer_name }}</dd></div>
                        <div><dt class="font-bold">Fecha de transferencia</dt><dd>{{ $pending->transfer_date?->format('d/m/Y') ?? '—' }}</dd></div>
                        <div><dt class="font-bold">Referencia</dt><dd>{{ $pending->transfer_reference ?: '—' }}</dd></div>
                        <div><dt class="font-bold">Monto</dt><dd>${{ number_format($pending->amount, 0, ',', '.') }}</dd></div>
                    </dl>
                    <a href="{{ route('payments.receipt', $pending) }}"
                       class="inline-flex items-center rounded-lg border border-amber-700 px-3 py-1.5 text-xs font-extrabold text-amber-900 hover:bg-amber-100">
                        Descargar comprobante enviado
                    </a>
                </section>
            @endif

            @if ($latestRejected && ! $pending)
                <section class="rounded-lg border border-red-300 bg-red-50 p-5 space-y-2">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-red-900">Comprobante rechazado</h2>
                    <p class="text-sm text-red-900">
                        El comprobante anterior no fue aceptado: {{ $latestRejected->rejection_reason ?: 'sin motivo registrado' }}.
                    </p>
                    <p class="text-xs text-red-800">Puedes declarar nuevamente la transferencia con el comprobante correcto.</p>
                </section>
            @endif

            <section class="rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
                <div class="border-b border-[#CBD5E1] px-5 py-4">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Datos para la transferencia</h2>
                </div>
                <dl class="grid grid-cols-1 gap-4 p-5 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Banco</dt>
                        <dd class="font-semibold text-[#0B1F3B]">{{ $settings->bank_name ?: 'Por confirmar' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Tipo de cuenta</dt>
                        <dd class="font-semibold text-[#0B1F3B]">{{ $settings->bank_account_type }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Número de cuenta</dt>
                        <dd class="font-mono font-semibold text-[#0B1F3B]">{{ $settings->bank_account_number }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Titular</dt>
                        <dd class="font-semibold text-[#0B1F3B]">
                            {{ $settings->bank_account_holder }}
                            @if ($settings->bank_account_rut)
                                · {{ $settings->bank_account_rut }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Monto exacto</dt>
                        <dd class="font-mono text-base font-extrabold text-[#0B1F3B]">${{ number_format($order->total, 0, ',', '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Referencia / asunto</dt>
                        <dd class="font-mono text-base font-extrabold text-[#0B1F3B]">{{ $order->number }}</dd>
                    </div>
                    <div class="sm:col-span-2 rounded-lg bg-[#F8FAFC] p-3 text-xs text-[#0B1F3B]">
                        {{ $settings->bank_transfer_instructions }}
                    </div>
                </dl>
            </section>

            @if ($canDeclare)
                <section class="rounded-lg border border-[#CBD5E1] bg-white p-5">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Declarar transferencia</h2>
                    <p class="mt-1 text-xs text-[#64748B]">El comprobante es obligatorio. Formatos PDF, JPG, JPEG o PNG de hasta 5 MB.</p>

                    <form method="POST"
                          action="{{ route('portal.ordenes.transferencia.store', $order) }}"
                          enctype="multipart/form-data"
                          class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @csrf

                        <div>
                            <label for="payer_name" class="mb-1 block text-xs font-bold text-[#0B1F3B]">Nombre del pagador *</label>
                            <input id="payer_name" name="payer_name" type="text" required maxlength="150"
                                   value="{{ old('payer_name', $company->business_name ?: $order->customer_name) }}"
                                   class="w-full rounded-md border border-[#CBD5E1] px-3 py-2 text-sm focus:border-[#0B1F3B] focus:outline-none">
                        </div>
                        <div>
                            <label for="payer_rut" class="mb-1 block text-xs font-bold text-[#0B1F3B]">RUT del pagador</label>
                            <input id="payer_rut" name="payer_rut" type="text" maxlength="12"
                                   value="{{ old('payer_rut', $company->rut_display) }}"
                                   class="w-full rounded-md border border-[#CBD5E1] px-3 py-2 text-sm focus:border-[#0B1F3B] focus:outline-none">
                        </div>
                        <div>
                            <label for="transfer_date" class="mb-1 block text-xs font-bold text-[#0B1F3B]">Fecha de la transferencia *</label>
                            <input id="transfer_date" name="transfer_date" type="date" required
                                   value="{{ old('transfer_date', now()->toDateString()) }}"
                                   class="w-full rounded-md border border-[#CBD5E1] px-3 py-2 text-sm focus:border-[#0B1F3B] focus:outline-none">
                        </div>
                        <div>
                            <label for="transfer_reference" class="mb-1 block text-xs font-bold text-[#0B1F3B]">N° de operación / referencia</label>
                            <input id="transfer_reference" name="transfer_reference" type="text" maxlength="100"
                                   value="{{ old('transfer_reference') }}"
                                   class="w-full rounded-md border border-[#CBD5E1] px-3 py-2 text-sm focus:border-[#0B1F3B] focus:outline-none">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="receipt" class="mb-1 block text-xs font-bold text-[#0B1F3B]">Comprobante de transferencia *</label>
                            <input id="receipt" name="receipt" type="file" required accept=".pdf,.jpg,.jpeg,.png"
                                   class="w-full rounded-md border border-[#CBD5E1] px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-[#0B1F3B] file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-white">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="notes" class="mb-1 block text-xs font-bold text-[#0B1F3B]">Observaciones (opcional)</label>
                            <textarea id="notes" name="notes" rows="2" maxlength="1000"
                                      class="w-full rounded-md border border-[#CBD5E1] px-3 py-2 text-sm focus:border-[#0B1F3B] focus:outline-none">{{ old('notes') }}</textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <button type="submit"
                                    class="inline-flex w-full items-center justify-center rounded-lg bg-[#F4C542] px-4 py-2.5 text-sm font-extrabold text-[#0B1F3B] hover:bg-[#E9B834] sm:w-auto">
                                Enviar comprobante para validación →
                            </button>
                        </div>
                    </form>
                </section>
            @endif
        </div>

        <aside class="space-y-4">
            <section class="rounded-lg border border-[#CBD5E1] bg-white p-5 space-y-3">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3B]">Resumen de la orden</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between text-[#64748B]">
                        <dt>Neto</dt>
                        <dd class="font-mono">${{ number_format($order->subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between text-[#64748B]">
                        <dt>IVA</dt>
                        <dd class="font-mono">${{ number_format($order->tax, 0, ',', '.') }}</dd>
                    </div>
                    @if ($order->shipping_cost > 0)
                        <div class="flex justify-between text-[#64748B]">
                            <dt>Despacho</dt>
                            <dd class="font-mono">${{ number_format($order->shipping_cost, 0, ',', '.') }}</dd>
                        </div>
                    @elseif ($order->shipping_status === \App\Enums\ShippingStatus::PendienteDespacho)
                        <div class="flex justify-between text-[#64748B]">
                            <dt>Despacho</dt>
                            <dd class="text-amber-700">Por confirmar</dd>
                        </div>
                    @endif
                    <div class="flex justify-between border-t border-[#CBD5E1] pt-2.5 text-base font-extrabold text-[#0B1F3B]">
                        <dt>Total a transferir</dt>
                        <dd class="font-mono">${{ number_format($order->total, 0, ',', '.') }}</dd>
                    </div>
                </dl>
                <p class="text-xs text-[#64748B]">
                    La factura electrónica se emite al confirmarse la recepción del pago, según la configuración tributaria de OBRAVA.
                </p>
            </section>

            <section class="rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] p-5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3B]">¿Dudas con el pago?</h3>
                <p class="mt-2 text-xs text-[#64748B]">
                    Escríbenos a
                    <a href="mailto:{{ $settings->sales_email }}" class="font-bold text-[#0B1F3B] underline">{{ $settings->sales_email }}</a>
                    indicando la orden {{ $order->number }}.
                </p>
            </section>
        </aside>
    </div>
@endcomponent
