@extends('layouts.app', ['seo' => $seo])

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
                <div class="rounded-[8px] border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $invalid = fn (string $field): string => $errors->has($field) ? 'true' : 'false';
            @endphp

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="contact_name" class="block text-xs font-bold text-obrava-azul mb-1">Nombre contacto *</label>
                    <input id="contact_name" type="text" name="contact_name" required autocomplete="name" value="{{ old('contact_name', auth()->user()?->name) }}" aria-invalid="{{ $invalid('contact_name') }}" @if ($errors->has('contact_name')) aria-describedby="contact_name_error" @endif class="w-full rounded-[8px] border px-3.5 py-2.5 text-sm {{ $errors->has('contact_name') ? 'border-red-400' : 'border-obrava-linea' }}">
                    @error('contact_name')
                        <p id="contact_name_error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="contact_rut" class="block text-xs font-bold text-obrava-azul mb-1">RUT empresa / solicitante *</label>
                    <input id="contact_rut" type="text" name="contact_rut" required autocomplete="off" autocapitalize="characters" value="{{ old('contact_rut', auth()->user()?->rut) }}" placeholder="76.123.456-0" aria-invalid="{{ $invalid('contact_rut') }}" @if ($errors->has('contact_rut')) aria-describedby="contact_rut_error" @endif class="w-full rounded-[8px] border px-3.5 py-2.5 text-sm font-mono {{ $errors->has('contact_rut') ? 'border-red-400' : 'border-obrava-linea' }}">
                    @error('contact_rut')
                        <p id="contact_rut_error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="contact_email" class="block text-xs font-bold text-obrava-azul mb-1">Correo electrónico *</label>
                    <input id="contact_email" type="email" name="contact_email" required autocomplete="email" value="{{ old('contact_email', auth()->user()?->email) }}" aria-invalid="{{ $invalid('contact_email') }}" @if ($errors->has('contact_email')) aria-describedby="contact_email_error" @endif class="w-full rounded-[8px] border px-3.5 py-2.5 text-sm {{ $errors->has('contact_email') ? 'border-red-400' : 'border-obrava-linea' }}">
                    @error('contact_email')
                        <p id="contact_email_error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="contact_phone" class="block text-xs font-bold text-obrava-azul mb-1">Teléfono *</label>
                    <input id="contact_phone" type="tel" name="contact_phone" required autocomplete="tel" inputmode="tel" value="{{ old('contact_phone', auth()->user()?->phone) }}" aria-invalid="{{ $invalid('contact_phone') }}" @if ($errors->has('contact_phone')) aria-describedby="contact_phone_error" @endif class="w-full rounded-[8px] border px-3.5 py-2.5 text-sm {{ $errors->has('contact_phone') ? 'border-red-400' : 'border-obrava-linea' }}">
                    @error('contact_phone')
                        <p id="contact_phone_error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="delivery_region" class="block text-xs font-bold text-obrava-azul mb-1">Región de entrega *</label>
                    <select id="delivery_region" name="delivery_region" required aria-invalid="{{ $invalid('delivery_region') }}" @if ($errors->has('delivery_region')) aria-describedby="delivery_region_error" @endif class="w-full rounded-[8px] border px-3.5 py-2.5 text-sm bg-white {{ $errors->has('delivery_region') ? 'border-red-400' : 'border-obrava-linea' }}">
                        <option value="RM" @selected(old('delivery_region', 'RM') === 'RM')>Región Metropolitana (RM)</option>
                        <option value="OTRA" @selected(old('delivery_region') === 'OTRA')>Otra región</option>
                    </select>
                    @error('delivery_region')
                        <p id="delivery_region_error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="delivery_commune" class="block text-xs font-bold text-obrava-azul mb-1">Comuna de entrega</label>
                    <input id="delivery_commune" type="text" name="delivery_commune" autocomplete="address-level2" value="{{ old('delivery_commune') }}" placeholder="Ej. Tiltil" aria-invalid="{{ $invalid('delivery_commune') }}" @if ($errors->has('delivery_commune')) aria-describedby="delivery_commune_error" @endif class="w-full rounded-[8px] border px-3.5 py-2.5 text-sm {{ $errors->has('delivery_commune') ? 'border-red-400' : 'border-obrava-linea' }}">
                    @error('delivery_commune')
                        <p id="delivery_commune_error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="required_date" class="block text-xs font-bold text-obrava-azul mb-1">Fecha requerida (opcional)</label>
                    <input id="required_date" type="date" name="required_date" value="{{ old('required_date') }}" aria-invalid="{{ $invalid('required_date') }}" @if ($errors->has('required_date')) aria-describedby="required_date_error" @endif class="w-full rounded-[8px] border px-3.5 py-2.5 text-sm {{ $errors->has('required_date') ? 'border-red-400' : 'border-obrava-linea' }}">
                    @error('required_date')
                        <p id="required_date_error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="raw_text" class="block text-xs font-bold text-obrava-azul mb-1">Listado de productos o requerimiento</label>
                @php
                    $quantity = max(1, (int) ($prefillQuantity ?? 1));
                    $prefill = $prefillProduct
                        ? $quantity.' '.($quantity === 1 ? 'unidad' : 'unidades').' '.$prefillProduct
                        : ($prefillText ?? '');
                @endphp
                <textarea id="raw_text" name="raw_text" rows="5" placeholder="Ej:&#10;10 unidades casco de seguridad dieléctrico&#10;20 pares guante anticorte nivel 5"
                          aria-invalid="{{ $invalid('raw_text') }}" @if ($errors->has('raw_text')) aria-describedby="raw_text_error" @endif
                          class="w-full rounded-[8px] border px-3.5 py-2.5 text-sm {{ $errors->has('raw_text') ? 'border-red-400' : 'border-obrava-linea' }}">{{ old('raw_text', $prefill) }}</textarea>
                @error('raw_text')
                    <p id="raw_text_error" class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div data-file-field>
                <label for="attachment" class="block text-xs font-bold text-obrava-azul mb-1">Adjuntar listado XLSX, CSV o PDF (máx. 5 MB, sin macros)</label>
                <input id="attachment" type="file" name="attachment" accept=".xlsx,.csv,.pdf" data-file-input aria-describedby="attachment_help" aria-invalid="{{ $invalid('attachment') }}" class="w-full rounded-[8px] border px-3.5 py-2 text-sm {{ $errors->has('attachment') ? 'border-red-400' : 'border-obrava-linea' }} bg-obrava-superficie">
                <p id="attachment_help" class="mt-1 text-xs text-obrava-acero">Formatos permitidos: XLSX, CSV o PDF. Máximo 5 MB, sin macros.</p>
                <p data-file-feedback class="mt-1 text-xs font-semibold" role="status"></p>
                @error('attachment')
                    <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                @enderror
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
