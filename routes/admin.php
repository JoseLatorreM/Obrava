<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Middleware\EnsureUserIsStaff;
use App\Models\InvoiceRef;
use App\Models\Quote;
use App\Services\QuoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Rutas del Panel Administrativo (OBRAVA.CL)
|--------------------------------------------------------------------------
|
| Archivo exclusivo para autenticación, redirecciones y rutas internas del
| panel administrativo. routes/web.php queda reservado solo para clientes.
|
*/

// Inicio de sesión propio del panel administrativo
Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.store');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('filament.admin.auth.logout');

// Atajos protegidos: si el usuario es cliente normal, devuelve 404 sin exponer el panel
Route::middleware([EnsureUserIsStaff::class])->group(function (): void {
    Route::get('/panel', fn (): RedirectResponse => redirect('/admin'))->name('admin.shortcut');
    Route::get('/administracion', fn (): RedirectResponse => redirect('/admin'))->name('admin.shortcut.es');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/cotizaciones/{quote}/pdf', function (Request $request, Quote $quote, QuoteService $quotes): Response {
            return $quotes->downloadPdf($quote);
        })->name('cotizaciones.pdf');

        Route::get('/dte/{invoice}/pdf', function (InvoiceRef $invoice): Response {
            abort_unless(config('sii.enabled', false), 404);
            abort_unless(auth()->user()?->role?->canViewDte(), 403);
            abort_unless($invoice->private_pdf_path && Storage::disk('local')->exists($invoice->private_pdf_path), 404);

            return response((string) Storage::disk('local')->get($invoice->private_pdf_path), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "inline; filename=\"DTE_{$invoice->dte_type}_F{$invoice->folio}.pdf\"",
            ]);
        })->name('dte.pdf');

        Route::get('/dte/{invoice}/cedible', function (InvoiceRef $invoice): Response {
            abort_unless(config('sii.enabled', false), 404);
            abort_unless(auth()->user()?->role?->canViewDte(), 403);
            abort_unless($invoice->private_cedible_pdf_path && Storage::disk('local')->exists($invoice->private_cedible_pdf_path), 404);

            return response((string) Storage::disk('local')->get($invoice->private_cedible_pdf_path), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "inline; filename=\"DTE_{$invoice->dte_type}_F{$invoice->folio}_cedible.pdf\"",
            ]);
        })->name('dte.cedible');

        Route::get('/dte/{invoice}/xml', function (InvoiceRef $invoice): Response {
            abort_unless(config('sii.enabled', false), 404);
            abort_unless(auth()->user()?->role?->canViewDte(), 403);
            abort_unless($invoice->private_xml_path && Storage::disk('local')->exists($invoice->private_xml_path), 404);

            return response((string) Storage::disk('local')->get($invoice->private_xml_path), 200, [
                'Content-Type' => 'application/xml; charset=ISO-8859-1',
                'Content-Disposition' => "attachment; filename=\"DTE_{$invoice->dte_type}_F{$invoice->folio}.xml\"",
            ]);
        })->name('dte.xml');
    });
});
