@extends('layouts.app', ['title' => 'Solicitar cotización o requerimiento'])

@section('content')
    <div class="bg-obrava-azul text-white py-10 border-b-4 border-obrava-amarillo">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-extrabold uppercase tracking-wider text-obrava-amarillo">Requerimientos · OBRAVA.CL</p>
            <h1 class="text-3xl font-extrabold text-white mt-1">¿No lo encuentras? Lo buscamos.</h1>
            <p class="text-sm text-white/80 mt-2">
                Escribe tu listado de insumos o adjunta tu archivo Excel/CSV/PDF. Consolidamos una oferta verificada para tu empresa u obra.
            </p>
        </div>
    </div>

    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-10">
        <form method="POST" action="{{ route('rfq.public.store') }}" enctype="multipart/form-data" class="rounded-[10px] border border-obrava-linea bg-white p-6 sm:p-8 space-y-6">
            @csrf

            @if ($errors->any())
                <div class="rounded-[8px] border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Nombre contacto *</label>
                    <input type="text" name="contact_name" required value="{{ old('contact_name', auth()->user()?->name) }}" class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">RUT empresa / solicitante *</label>
                    <input type="text" name="contact_rut" required value="{{ old('contact_rut', auth()->user()?->rut) }}" placeholder="76.123.456-0" class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Correo electrónico *</label>
                    <input type="email" name="contact_email" required value="{{ old('contact_email', auth()->user()?->email) }}" class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Teléfono *</label>
                    <input type="text" name="contact_phone" required value="{{ old('contact_phone', auth()->user()?->phone) }}" class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Región de entrega *</label>
                    <select name="delivery_region" class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm bg-white">
                        <option value="RM">Región Metropolitana (RM)</option>
                        <option value="OTRA">Otra región</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Comuna de entrega</label>
                    <input type="text" name="delivery_commune" value="{{ old('delivery_commune') }}" placeholder="Ej. Tiltil" class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-obrava-azul mb-1">Fecha requerida (opcional)</label>
                    <input type="date" name="required_date" value="{{ old('required_date') }}" class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-obrava-azul mb-1">Listado de productos o requerimiento</label>
                @php
                    $prefill = $prefillProduct
                        ? '1 unidad '.$prefillProduct
                        : ($prefillText ?? '');
                @endphp
                <textarea name="raw_text" rows="5" placeholder="Ej:&#10;10 unidades EPP-001 Casco de seguridad&#10;20 pares EPP-002 Guante anticorte"
                          class="w-full rounded-[8px] border border-obrava-linea px-3.5 py-2.5 text-sm">{{ old('raw_text', $prefill) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-obrava-azul mb-1">Adjuntar listado XLSX, CSV o PDF (máx. 5 MB, sin macros)</label>
                <input type="file" name="attachment" accept=".xlsx,.csv,.pdf" class="w-full rounded-[8px] border border-obrava-linea bg-obrava-superficie px-3.5 py-2 text-sm">
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                <x-button type="submit" variant="primary" size="lg">Enviar requerimiento</x-button>
                <a href="{{ route('empresa.registro') }}" class="text-xs font-bold text-obrava-azul underline">
                    ¿Eres empresa recurrente? Crea tu cuenta B2B gratis &rarr;
                </a>
            </div>
        </form>
    </div>
@endsection
