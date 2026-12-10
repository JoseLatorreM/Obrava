<?php

namespace App\Http\Controllers;

use App\Models\EmailMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga un adjunto de un mensaje de la bandeja.
 *
 * El archivo vive en disco privado: la URL va firmada y vence en 12 horas.
 */
class EmailAttachmentController extends Controller
{
    public function __invoke(Request $request, EmailMessage $message, int $index): StreamedResponse
    {
        $attachments = is_array($message->attachments) ? $message->attachments : [];
        $file = $attachments[$index] ?? null;

        abort_unless(is_array($file), 404);

        $path = $file['path'] ?? null;

        abort_unless(is_string($path) && $path !== '', 404);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        return $disk->download($path, (string) ($file['name'] ?? 'adjunto'), [
            'Content-Type' => (string) ($file['mime'] ?? 'application/octet-stream'),
        ]);
    }
}
