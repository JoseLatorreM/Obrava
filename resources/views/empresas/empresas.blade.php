@extends('layouts.app', ['seo' => $seo])

@section('content')
    <section class="border-b-4 border-obrava-amarillo bg-obrava-azul py-14 text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-[0.16em] text-obrava-amarillo">OBRAVA Empresas</p>
            <h1 class="mt-2 text-4xl font-extrabold text-white sm:text-5xl">Simplificamos tus compras.</h1>
            <p class="mt-2 text-lg font-semibold text-obrava-amarillo">Compras industriales bajo control.</p>
            <p class="mt-3 max-w-2xl text-base text-white/80">
                Un programa B2B por RUT para centralizar requerimientos, precios privados, aprobaciones y documentos tributarios de tu empresa. Sin registros personales ni compras sueltas: cada solicitud queda trazada.
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                @if (config('obrava.preview.company_registration_enabled', false))
                    <x-button variant="primary" size="lg" :href="route('empresa.registro')">Crear cuenta empresa gratis</x-button>
                @else
                    <x-button variant="primary" size="lg" :href="route('contacto')">Solicitar acceso empresa</x-button>
                @endif
                <x-button variant="outline" size="lg" :href="route('rfq.public.create')" class="!border-white !text-white hover:!bg-white hover:!text-obrava-azul">Enviar un requerimiento</x-button>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl space-y-10 px-4 py-14 sm:px-6 lg:px-8">
        <div>
            <h2 class="text-2xl font-extrabold text-obrava-azul">Qué incluye el programa</h2>
            <p class="mt-2 max-w-3xl text-sm text-obrava-acero">
                Todo lo necesario para que compras, bodega y finanzas trabajen sobre la misma información.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['title' => 'Precios privados', 'body' => 'Precios netos B2B y condiciones por empresa, visibles solo para miembros autorizados. Los descuentos por volumen se aplican según las reglas comerciales vigentes.'],
                ['title' => 'Usuarios y roles', 'body' => 'Administrador, solicitante, aprobador, finanzas y lector. Cada persona ve y hace solo lo que le corresponde.'],
                ['title' => 'Orden de compra y trazabilidad', 'body' => 'La OC del cliente es única por empresa. Cada cotización, aprobación y orden deja registro auditable.'],
                ['title' => 'Facturación y despacho', 'body' => 'DTE electrónicos, guía de despacho antes de la factura y coordinación logística con ejecutivo comercial.'],
            ] as $card)
                <div class="space-y-2 rounded-[10px] border border-obrava-linea border-t-4 border-t-obrava-amarillo bg-white p-6">
                    <h3 class="text-lg font-extrabold text-obrava-azul">{{ $card['title'] }}</h3>
                    <p class="text-sm leading-relaxed text-obrava-acero">{{ $card['body'] }}</p>
                </div>
            @endforeach
        </div>

        <div>
            <h2 class="text-2xl font-extrabold text-obrava-azul">Cómo funciona</h2>
            <ol class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-4">
                @foreach ([
                    ['step' => '1', 'title' => 'Requerimiento', 'body' => 'Envía tu listado en texto o Excel/CSV/PDF, o agrega productos del catálogo al requerimiento B2B.'],
                    ['step' => '2', 'title' => 'Cotización', 'body' => 'Consolidamos ofertas vigentes y emitimos una cotización formal en PDF. El stock y el precio se revalidan antes de confirmar.'],
                    ['step' => '3', 'title' => 'Orden de compra', 'body' => 'Tu empresa aprueba la cotización y emite la OC. La orden queda asociada a la empresa y al aprobador correspondiente.'],
                    ['step' => '4', 'title' => 'Despacho y DTE', 'body' => 'Emitimos la guía de despacho, coordinamos la entrega y facturamos electrónicamente. Los documentos quedan en el portal.'],
                ] as $step)
                    <li class="rounded-[10px] border border-obrava-linea bg-obrava-superficie p-5">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-obrava-azul text-sm font-extrabold text-obrava-amarillo">{{ $step['step'] }}</span>
                        <h3 class="mt-3 text-base font-extrabold text-obrava-azul">{{ $step['title'] }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-obrava-acero">{{ $step['body'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>

        <div>
            <h2 class="text-2xl font-extrabold text-obrava-azul">Tres formas de abastecer</h2>
            <div class="mt-5 grid grid-cols-1 gap-6 md:grid-cols-3">
                <div class="space-y-2 rounded-[10px] border border-obrava-linea bg-white p-6">
                    <h3 class="text-lg font-extrabold text-obrava-azul">Marketplace B2B</h3>
                    <p class="text-sm leading-relaxed text-obrava-acero">Catálogo técnico con precios privados, requerimiento en línea y cotización formal.</p>
                </div>
                <div class="space-y-2 rounded-[10px] border border-obrava-linea bg-white p-6">
                    <h3 class="text-lg font-extrabold text-obrava-azul">Abastecimiento bajo requerimiento</h3>
                    <p class="text-sm leading-relaxed text-obrava-acero">Envía tu listado en texto o Excel/CSV/PDF; buscamos y consolidamos ofertas, incluso fuera de catálogo.</p>
                </div>
                <div class="space-y-2 rounded-[10px] border border-obrava-linea bg-white p-6">
                    <h3 class="text-lg font-extrabold text-obrava-azul">Compras externalizadas</h3>
                    <p class="text-sm leading-relaxed text-obrava-acero">Gestión profesional de adquisiciones bajo contrato, con ejecutivo, planificación y rendición transparente.</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-[10px] border border-obrava-linea bg-white p-6">
                <h2 class="text-xl font-extrabold text-obrava-azul">Condiciones comerciales</h2>
                <dl class="mt-4 divide-y divide-obrava-linea text-sm">
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="text-obrava-acero">Pedido mínimo</dt>
                        <dd class="text-right font-semibold text-obrava-azul">${{ number_format($policy->minOrderAmount, 0, ',', '.') }} {{ $policy->minOrderBase === 'gross' ? 'con IVA' : 'neto' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="text-obrava-acero">Contribución mínima por pedido</dt>
                        <dd class="text-right font-semibold text-obrava-azul">${{ number_format($policy->minContributionAmount, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="text-obrava-acero">IVA</dt>
                        <dd class="text-right font-semibold text-obrava-azul">{{ $settings->tax_rate }}%</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="text-obrava-acero">Crédito</dt>
                        <dd class="text-right font-semibold text-obrava-azul">
                            {{ $policy->creditEnabledByDefault ? 'Con evaluación' : 'No automático' }}
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="text-obrava-acero">Descuentos por volumen</dt>
                        <dd class="text-right font-semibold text-obrava-azul">Según reglas y evaluación</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="text-obrava-acero">Despacho</dt>
                        <dd class="text-right font-semibold text-obrava-azul">
                            {{ $policy->shippingChargedByDefault ? 'Se cotiza por zona' : 'Gratis bajo condiciones' }}
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="text-obrava-acero">Cobertura inicial</dt>
                        <dd class="text-right font-semibold text-obrava-azul">{{ $settings->launch_region }}</dd>
                    </div>
                </dl>
                <p class="mt-4 text-xs leading-relaxed text-obrava-acero">
                    El registro por RUT no concede línea de crédito automática. El crédito requiere evaluación de carpeta tributaria, cupo y plazo aprobados. El despacho se calcula por zona; los umbrales solo marcan condiciones negociables y toda excepción requiere aprobación.
                </p>
            </div>

            <div class="rounded-[10px] border border-obrava-linea bg-white p-6">
                <h2 class="text-xl font-extrabold text-obrava-azul">Pagos y documentos tributarios</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    <li class="flex gap-3">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-sm bg-obrava-amarillo" aria-hidden="true"></span>
                        <span><strong class="text-obrava-azul">Transferencia bancaria</strong> con comprobante obligatorio y validación del equipo de finanzas.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-sm bg-obrava-amarillo" aria-hidden="true"></span>
                        <span><strong class="text-obrava-azul">Factura electrónica (DTE 33)</strong> emitida al confirmar la orden.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-sm bg-obrava-amarillo" aria-hidden="true"></span>
                        <span><strong class="text-obrava-azul">Guía de despacho (52)</strong> antes de la factura; la factura referencia la guía vigente.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-sm bg-obrava-amarillo" aria-hidden="true"></span>
                        <span><strong class="text-obrava-azul">Notas de crédito (61) y débito (56)</strong> para ajustes posteriores, según corresponda.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-1 h-2 w-2 shrink-0 rounded-sm bg-obrava-amarillo" aria-hidden="true"></span>
                        <span><strong class="text-obrava-azul">Facturas y guías en el portal</strong> para los miembros con permiso de facturación.</span>
                    </li>
                </ul>
                <p class="mt-4 text-xs leading-relaxed text-obrava-acero">
                    {{ $settings->bank_transfer_enabled ? 'La transferencia bancaria está habilitada.' : 'Los medios de pago se confirman con el ejecutivo comercial.' }}
                    @if (! config('transbank.enabled', false))
                        Webpay se habilitará próximamente.
                    @endif
                </p>
            </div>
        </div>

        <div>
            <h2 class="text-2xl font-extrabold text-obrava-azul">Roles y permisos</h2>
            <p class="mt-2 max-w-3xl text-sm text-obrava-acero">
                El administrador de la empresa asigna los roles. Los permisos de precios y facturas se activan por persona.
            </p>
            <div class="mt-5 overflow-x-auto rounded-[10px] border border-obrava-linea bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-obrava-superficie text-xs uppercase tracking-wide text-obrava-acero">
                        <tr>
                            <th class="px-4 py-3 font-bold">Rol</th>
                            <th class="px-4 py-3 font-bold">Puede</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-obrava-linea">
                        @foreach ($roles as $role)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-obrava-azul">{{ $role->label() }}</td>
                                <td class="px-4 py-3 text-obrava-acero">
                                    <ul class="space-y-1">
                                        @foreach ($role->capabilities() as $capability)
                                            <li>{{ $capability }}</li>
                                        @endforeach
                                    </ul>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <h2 class="text-2xl font-extrabold text-obrava-azul">Preguntas frecuentes</h2>
            <div class="mt-5 space-y-3">
                @foreach ([
                    ['q' => '¿Tiene costo registrar la empresa?', 'a' => 'No. El registro es gratuito y se valida con RUT y verificación comercial. Solo las empresas activas acceden a precios privados.'],
                    ['q' => '¿Puedo comprar sin empresa?', 'a' => 'El canal de venta es exclusivamente empresas. No emitimos boletas personales; toda compra se factura a una empresa.'],
                    ['q' => '¿Puedo usar mi orden de compra?', 'a' => 'Sí. La OC del cliente es única por empresa y se asocia a la cotización aprobada antes de generar la orden.'],
                    ['q' => '¿Cómo accedo a crédito?', 'a' => 'El crédito no es automático. Se evalúa carpeta tributaria, historial, cupo y plazo; el equipo comercial confirma las condiciones.'],
                    ['q' => '¿Dónde veo mis facturas?', 'a' => 'En el portal, si tu membresía tiene permiso de facturación. También puedes solicitar los documentos a tu ejecutivo.'],
                ] as $faq)
                    <details class="group rounded-[10px] border border-obrava-linea bg-white px-5 py-4">
                        <summary class="cursor-pointer list-none text-sm font-bold text-obrava-azul marker:hidden">
                            {{ $faq['q'] }}
                        </summary>
                        <p class="mt-2 text-sm leading-relaxed text-obrava-acero">{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>

        <div class="rounded-[10px] border border-obrava-linea bg-obrava-azul p-8 text-white">
            <h2 class="text-2xl font-extrabold">¿Listo para ordenar tus compras?</h2>
            <p class="mt-2 max-w-2xl text-sm text-white/80">
                Crea la cuenta de tu empresa o conversa con un ejecutivo para revisar volumen, crédito y condiciones.
            </p>
            <div class="mt-5 flex flex-wrap gap-3">
                @if (config('obrava.preview.company_registration_enabled', false))
                    <x-button variant="primary" size="lg" :href="route('empresa.registro')">Crear cuenta empresa</x-button>
                @else
                    <x-button variant="primary" size="lg" :href="route('contacto')">Solicitar acceso empresa</x-button>
                @endif
                <x-button variant="outline" size="lg" :href="route('rfq.public.create')" class="!border-white !text-white hover:!bg-white hover:!text-obrava-azul">Enviar requerimiento</x-button>
            </div>
        </div>
    </section>
@endsection
