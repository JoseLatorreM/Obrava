<a href="{{ route('carrito.index') }}"
   aria-label="Carrito de compras: {{ $count }} {{ $count === 1 ? 'producto' : 'productos' }}"
   class="relative inline-flex min-h-10 items-center gap-2 rounded-md border border-white/20 bg-white/5 px-2.5 py-2 text-sm font-bold text-white transition-colors hover:bg-white/10">
    <svg class="h-5 w-5 text-obrava-amarillo" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
    </svg>
    <span class="hidden sm:inline">Carrito</span>
    <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-obrava-amarillo px-1.5 text-xs font-extrabold text-obrava-azul">
        {{ $count }}
    </span>
</a>
