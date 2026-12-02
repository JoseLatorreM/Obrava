@extends('layouts.app', ['title' => 'Redirigiendo a Webpay Plus'])

@section('content')
    <div class="mx-auto max-w-lg px-4 py-20 text-center space-y-5">
        <img src="{{ asset('images/brand/isotipo/Isotipo_Color_claro.svg') }}" alt="OBRAVA.CL" class="mx-auto h-14 w-14">
        <h1 class="text-2xl font-extrabold text-obrava-azul">Conectando con Webpay Plus...</h1>
        <p class="text-sm text-obrava-gris">
            Estamos redirigiendo tu pedido <strong>{{ $order->number }}</strong> a la pasarela segura de Transbank.
        </p>

        <form id="webpay-form" method="POST" action="{{ $url }}">
            <input type="hidden" name="token_ws" value="{{ $token }}">
            <x-button type="submit" variant="primary" size="lg">Continuar a Webpay Plus</x-button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('webpay-form')?.submit();
        });
    </script>
@endsection
