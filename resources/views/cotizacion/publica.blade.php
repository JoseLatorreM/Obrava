@extends('layouts.app', ['title' => 'Cotización referencial '.$draft->folio()])

@php
    $registration = \App\Support\PublicGuides::registrationCta();
    $taxRate = (int) $settings->tax_rate;
    $netSubtotal = $draft->netSubtotal();
    $tax = $draft->tax($taxRate);
    $total = $draft->total($taxRate);
    $hasUnpriced = $draft->hasUnpricedLines();
@endphp

@section('content')
    <x-page-hero
        eyebrow="Cotización referencial"
        title="Cotización {{ $draft->folio() }}"
        description="Preparada por BRAVO el {{ $draft->createdAt->format('d/m/Y H:i') }}. Enlace disponible hasta el {{ $draft->expiresAt->format('d/m/Y H:i') }}."
        :breadcrumbs="[
            ['label' => 'Inicio', 'url' => route('inicio')],
            ['label' => 'Cotización referencial'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('cotizacion.publica.pdf', $draft->token) }}"
               class="inline-flex min-h-11 items-center gap-2 rounded-md bg-obrava-amarillo px-5 py-3 text-sm font-extrabold text-obrava-azul transition-colors hover:bg-obrava-amarillo-600">
                Descargar PDF
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M12 3v12m0 0 4-4m-4 4-4-4M4 21h16"/>
                </svg>
            </a>
        </x-slot:actions>
    </x-page-hero>

                <a href="{{ route('cotizacion.publica.pdf', $draft->token) }}"
                   class="inline-flex items-center gap-2 rounded-[8px] bg-obrava-amarillo px-5 py-3 text-sm font-extrabold text-obrava-azul hover:bg-obrava-amarillo-600 transition">
                    Descargar PDF
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M12 3v12m0 0 4-4m-4 4-4-4M4 21h16"/>
                    </svg>
                </a>
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-4xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-[10px] border border-obrava-linea bg-white">
            <div class="bg-obrava-azul px-5 py-3 text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">
                Detalle referencial
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="border-b border-obrava-linea bg-obrava-superficie text-[11px] font-extrabold uppercase tracking-wider text-obrava-acero">
                        <tr>
                            <th class="px-4 py-3">SKU</th>
                            <th class="px-4 py-3">Producto</th>
                            <th class="px-4 py-3">Unidad</th>
                            <th class="px-4 py-3 text-right">Cantidad</th>
                            <th class="px-4 py-3 text-right">Neto unit.</th>
                            <th class="px-4 py-3 text-right">Subtotal neto</th>
                            <th class="px-4 py-3">Disponibilidad</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-obrava-linea">
                        @foreach ($draft->lines as $line)
                            <tr class="align-top">
                                <td class="px-4 py-3 font-mono text-xs text-obrava-acero">{{ $line->sku ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($line->imageUrl)
                                            <img src="{{ $line->imageUrl }}"
                                                 alt=""
                                                 loading="lazy"
                                                 class="h-12 w-12 shrink-0 rounded border border-obrava-linea bg-white object-contain p-1">
                                        @endif
                                        <div>
                                            <p class="font-bold text-obrava-azul">{{ $line->description }}</p>
                                            @if (! $line->inCatalog)
                                                <p class="mt-0.5 text-[11px] font-semibold text-amber-700">Producto fuera de catálogo: lo valida un ejecutivo.</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-obrava-acero">{{ $line->unit }}</td>
                                <td class="px-4 py-3 text-right font-bold text-obrava-azul">{{ $line->quantityLabel() }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-obrava-azul">
                                    {{ $line->unitPrice !== null ? '$'.number_format($line->unitPrice, 0, ',', '.') : 'A confirmar' }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-obrava-azul">
                                    {{ $line->lineTotal() !== null ? '$'.number_format($line->lineTotal(), 0, ',', '.') : 'A confirmar' }}
                                </td>
                                <td class="px-4 py-3 text-xs text-obrava-acero">{{ $line->availabilityLabel() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-start justify-between gap-4 border-t border-obrava-linea bg-obrava-superficie px-5 py-4">
                <p class="max-w-sm text-xs leading-relaxed text-obrava-acero">
                    Precios públicos (+ IVA), sin descuentos por empresa.
                    Stock y despacho se confirman con la empresa registrada.
                </p>

                <div class="w-full max-w-xs text-sm">
                    <div class="flex items-center justify-between gap-6 py-1 text-obrava-acero">
                        <span>Subtotal neto</span>
                        <span class="font-semibold text-obrava-azul">${{ number_format($netSubtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-6 py-1 text-obrava-acero">
                        <span>IVA ({{ $taxRate }}%)</span>
                        <span class="font-semibold text-obrava-azul">${{ number_format($tax, 0, ',', '.') }}</span>
                    </div>
                    <div class="mt-1 flex items-center justify-between gap-6 border-t border-obrava-linea pt-2 text-base font-extrabold text-obrava-azul">
                        <span>{{ $hasUnpriced ? 'Total parcial' : 'Total referencial' }}</span>
                        <span>${{ number_format($total, 0, ',', '.') }}</span>
                    </div>
                    @if ($hasUnpriced)
                        <p class="mt-1 text-right text-[11px] font-semibold text-amber-700">
                            Hay productos sin precio: el total se completa al validarlos.
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <div class="rounded-[10px] border-2 border-obrava-azul bg-obrava-amarillo-50 p-6 sm:p-7">
            <p class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-obrava-acero">Descuentos B2B</p>
            <h2 class="mt-1 text-2xl font-extrabold text-obrava-azul">Accede a descuentos con tu cuenta de empresa.</h2>
            <p class="mt-2 max-w-2xl text-sm text-obrava-azul/85">
                Esta cotización muestra precios netos de referencia. Al registrar y verificar tu empresa accedes a descuentos,
                condiciones por volumen, cotizaciones formales y facturas.
            </p>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                <a href="{{ $registration['url'] }}"
                   class="inline-flex items-center gap-2 rounded-[8px] bg-obrava-azul px-5 py-3 text-sm font-extrabold text-white hover:bg-obrava-azul-800 transition">
                    {{ $registration['label'] }}
                </a>
                @auth
                    <a href="{{ auth()->user()->activeMembership() ? route('portal.resumen') : route('cuenta.index') }}"
                       class="inline-flex items-center gap-2 rounded-[8px] border-2 border-obrava-azul px-5 py-3 text-sm font-extrabold text-obrava-azul hover:bg-obrava-azul hover:text-white transition">
                        Ir a mi cuenta
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center gap-2 rounded-[8px] border-2 border-obrava-azul px-5 py-3 text-sm font-extrabold text-obrava-azul hover:bg-obrava-azul hover:text-white transition">
                        Iniciar sesión
                    </a>
                @endauth
                <form method="POST" action="{{ route('cotizacion.publica.rfq', $draft->token) }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-[8px] border border-obrava-linea bg-white px-5 py-3 text-sm font-bold text-obrava-azul hover:border-obrava-azul transition">
                        Enviar requerimiento a ventas
                    </button>
                </form>
            </div>
        </div>

        <p class="text-xs leading-relaxed text-obrava-acero">
            <strong class="text-obrava-azul">Importante:</strong> esta cotización referencial fue generada por el asistente BRAVO.
            Los precios son públicos (+ IVA) y no incluyen descuentos por empresa. No constituye una cotización formal ni un
            Documento Tributario Electrónico, no reserva inventario y no compromete plazos de entrega. Descuentos, disponibilidad y despacho
            se revalidan al registrar la empresa y confirmar la compra.
        </p>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('catalogo') }}" class="text-sm font-bold text-obrava-azul underline">Seguir viendo el catálogo</a>
            <a href="{{ route('inicio') }}" class="text-sm font-bold text-obrava-azul underline">Volver al inicio</a>
        </div>
    </div>
@endsection
