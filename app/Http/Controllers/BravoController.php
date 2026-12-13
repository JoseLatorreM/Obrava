<?php

namespace App\Http\Controllers;

use App\Support\StructuredData;
use Illuminate\Contracts\View\View;

class BravoController extends Controller
{
    public function index(): View
    {
        return view('bravo.index', [
            'seo' => [
                'title' => 'Habla con BRAVO — OBRAVA.CL',
                'description' => 'Conversa con BRAVO, encuentra productos y prepara tu cotización. Revisa tu lista y envíala por correo o WhatsApp.',
                'canonical' => route('bravo.public'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Habla con BRAVO', 'url' => route('bravo.public')],
                ]),
            ],
        ]);
    }

    public function send(): View
    {
        return view('bravo.send', [
            'seo' => [
                'title' => 'Envía tu cotización — OBRAVA.CL',
                'description' => 'Revisa productos y cantidades, deja tu correo o WhatsApp y recibe tu cotización en PDF.',
                'canonical' => route('bravo.send'),
            ],
        ]);
    }
}
