@extends('layouts.app', ['seo' => $seo])

@section('content')
    <x-page-hero
        variant="compact"
        eyebrow="Legal"
        title="{{ $page?->title ?? 'Términos y condiciones' }}"
        :breadcrumbs="[
            ['label' => 'Inicio', 'url' => route('inicio')],
            ['label' => 'Términos y condiciones'],
        ]"
    />
    </div>

    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 py-12 prose-obrava">
        {!! $page?->content ?? '<p>Contenido en actualización.</p>' !!}
    </div>
@endsection
