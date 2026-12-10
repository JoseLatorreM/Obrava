<?php

namespace App\Http\Controllers;

use App\Enums\ContactStatus;
use App\Enums\SuppressionReason;
use App\Models\EmailContact;
use App\Models\EmailSuppression;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Baja de un contacto desde el enlace firmado del correo.
 *
 * Acepta GET (clic normal) y POST (baja en un clic de Gmail y Outlook).
 */
class UnsubscribeController extends Controller
{
    public function __invoke(Request $request, EmailContact $contact): Response|View
    {
        $contact->update(['status' => ContactStatus::Baja->value]);

        EmailSuppression::add(
            $contact->email,
            SuppressionReason::Baja,
            'enlace de baja',
        );

        if ($request->isMethod('post')) {
            return response('Baja registrada.', 200);
        }

        return view('emails.unsubscribed', [
            'email' => $contact->email,
        ]);
    }
}
