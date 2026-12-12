@php
    $segments = $segments ?? \App\Support\NewsletterSegments::all();
    $selectedSegment = old('segment', \App\Support\NewsletterSegments::GENERAL);
    $formPrefix = $formPrefix ?? 'footer';
    $showStatus = $showStatus ?? true;
    $emailId = $formPrefix.'_newsletter_email';
    $segmentId = $formPrefix.'_newsletter_segment';
@endphp

<form method="POST" action="{{ route('newsletter.store') }}" class="w-full">
    @csrf
    <div class="flex flex-col gap-2 sm:flex-row">
        <div class="flex-1">
            <label for="{{ $emailId }}" class="sr-only">Correo electrónico</label>
            <input id="{{ $emailId }}"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   autocomplete="email"
                   placeholder="tu@empresa.cl"
                   aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                   @if ($errors->has('email')) aria-describedby="{{ $emailId }}_error" @endif
                   class="w-full rounded-lg border border-white/30 bg-white px-3.5 py-2.5 text-sm text-obrava-azul placeholder:text-obrava-acero focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul">
        </div>

        <div class="sm:w-56">
            <label for="{{ $segmentId }}" class="sr-only">Área de interés</label>
            <select id="{{ $segmentId }}"
                    name="segment"
                    class="w-full rounded-lg border border-white/30 bg-white px-3 py-2.5 text-sm text-obrava-azul focus:border-obrava-azul focus:outline-none focus:ring-2 focus:ring-obrava-azul">
                @foreach ($segments as $slug => $segment)
                    <option value="{{ $slug }}" @selected($selectedSegment === $slug)>{{ $segment['label'] }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit"
                class="cursor-pointer rounded-lg bg-obrava-amarillo px-5 py-2.5 text-sm font-extrabold text-obrava-azul transition-colors hover:bg-[#E9B834] focus:outline-none focus:ring-2 focus:ring-white">
            Suscribirme
        </button>
    </div>

    <p class="mt-2 text-[11px] leading-relaxed text-white/65">
        Doble confirmación por correo · 1 envío al mes · Baja en un clic.
    </p>

    @error('email')
        <p id="{{ $emailId }}_error" class="mt-2 text-xs font-semibold text-[#FCA5A5]">{{ $message }}</p>
    @enderror

    @if ($showStatus && session('newsletter_status'))
        <p class="mt-2 rounded-lg border border-emerald-300/40 bg-emerald-500/10 px-3 py-2 text-xs font-semibold text-emerald-100" role="status">
            {{ session('newsletter_status') }}
        </p>
    @endif
</form>
