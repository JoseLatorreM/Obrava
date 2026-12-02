<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PortalBravoController extends Controller
{
    public function index(Request $request): View
    {
        $company = $request->attributes->get('activeCompany');
        $membership = $request->attributes->get('activeMembership');

        abort_unless($company && $membership, 403);

        return view('portal.bravo.bravo', [
            'company' => $company,
            'membership' => $membership,
        ]);
    }
}
