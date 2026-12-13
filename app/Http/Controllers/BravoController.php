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
                'title' => 'Cotiza con BRAVO — OBRAVA.CL',
                'description' => 'Prepara tu cotización industrial con BRAVO: revisa productos y cantidades, recibe el PDF por correo o WhatsApp y solicita ayuda cuando la necesites.',
                'canonical' => route('bravo.public'),
                'json_ld' => StructuredData::breadcrumbs([
                    ['name' => 'Inicio', 'url' => route('inicio')],
                    ['name' => 'Cotiza con BRAVO', 'url' => route('bravo.public')],
                ]),
            ],
        ]);
    }
}
