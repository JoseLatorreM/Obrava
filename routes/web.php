<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BravoController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CatalogLeadController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CompanyRegistrationController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\EmailAttachmentController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstitutionalController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PortalBankTransferController;
use App\Http\Controllers\PortalBravoController;
use App\Http\Controllers\PortalCatalogUploadController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PortalRequirementController;
use App\Http\Controllers\PublicQuoteController;
use App\Http\Controllers\PublicRfqController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\UnsubscribeController;
use App\Http\Controllers\WhatsAppRegistrationController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Middleware\EnsureActiveCompanyMembership;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// Inicio, catálogo público y secciones V4.2
Route::get('/', [HomeController::class, 'index'])->name('inicio');
Route::get('/bravo', [BravoController::class, 'index'])->name('bravo.public');
Route::get('/bravo/enviar', [BravoController::class, 'send'])->name('bravo.send');
Route::get('/productos', [CatalogController::class, 'index'])->name('catalogo');
Route::get('/categoria/{slug}', [CatalogController::class, 'category'])->name('categoria.show');
Route::get('/producto/{slug}', [CatalogController::class, 'product'])->name('producto.show');
Route::get('/empresas', [PublicRfqController::class, 'empresas'])->name('empresas.info');
Route::get('/guias', [GuideController::class, 'index'])->name('guias.index');
Route::get('/guias/{guide}', [GuideController::class, 'show'])->name('guias.show');
Route::get('/marca/{slug}', [BrandController::class, 'show'])->name('marca.show');

// Comparador público de productos (sesión, máximo 4, sin precios)
Route::get('/comparar', [CompareController::class, 'index'])->name('comparador.index');
Route::post('/comparar/agregar', [CompareController::class, 'add'])->middleware('throttle:40,1')->name('comparador.add');
Route::post('/comparar/quitar', [CompareController::class, 'remove'])->name('comparador.remove');
Route::post('/comparar/vaciar', [CompareController::class, 'clear'])->name('comparador.clear');

// Catálogos PDF como lead magnet (sin precios, descarga inmediata)
Route::get('/catalogos', [CatalogLeadController::class, 'index'])->name('catalogos.index');
Route::get('/catalogos/{catalog}', [CatalogLeadController::class, 'show'])->name('catalogos.show');
Route::post('/catalogos/{catalog}', [CatalogLeadController::class, 'download'])
    ->middleware('throttle:6,1')
    ->name('catalogos.download');

// Newsletter mensual con doble opt-in (formulario en footer y página propia)
Route::get('/newsletter', [NewsletterController::class, 'show'])->name('newsletter.index');
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:6,1')->name('newsletter.store');
Route::get('/newsletter/confirmar/{contact}', [NewsletterController::class, 'confirm'])
    ->middleware('signed')
    ->name('newsletter.confirm');

// Baja de correo masivo (enlace firmado, sin sesión; GET por clic y POST por one-click)
Route::match(['get', 'post'], '/baja/{contact}', UnsubscribeController::class)
    ->middleware('signed')
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('email.unsubscribe');

// Adjuntos de la bandeja (disco privado, URL firmada)
Route::get('/adjuntos/{message}/{index}', EmailAttachmentController::class)
    ->middleware('signed')
    ->name('email.attachment');

// Solicitud pública de requerimiento / fuera de catálogo (RFQ)
Route::get('/solicitar-cotizacion', [PublicRfqController::class, 'create'])->name('rfq.public.create');
Route::post('/solicitar-cotizacion', [PublicRfqController::class, 'store'])->middleware('throttle:10,1')->name('rfq.public.store');
Route::get('/solicitud-recibida', [PublicRfqController::class, 'recibida'])->name('rfq.recibida');

// Cotización referencial generada por BRAVO en la landing (precios netos de referencia, ligada a la sesión)
Route::get('/cotizacion-publica/{token}', [PublicQuoteController::class, 'show'])->name('cotizacion.publica.show');
Route::get('/cotizacion-publica/{token}/pdf', [PublicQuoteController::class, 'pdf'])
    ->middleware('throttle:20,1')
    ->name('cotizacion.publica.pdf');

Route::get('/cotizacion-publica/{token}/baja', [PublicQuoteController::class, 'optOut'])
    ->middleware('signed')
    ->name('bravo.quote.optout');
Route::post('/cotizacion-publica/{token}/requerimiento', [PublicQuoteController::class, 'toRfq'])
    ->middleware('throttle:10,1')
    ->name('cotizacion.publica.rfq');

// Registro empresarial por RUT e invitaciones por departamento (RF-01)
Route::redirect('/register', '/registro-empresa')->name('register');
Route::get('/registro-empresa', [CompanyRegistrationController::class, 'create'])->name('empresa.registro');
Route::post('/registro-empresa', [CompanyRegistrationController::class, 'store'])->middleware('throttle:6,1')->name('empresa.registro.store');
Route::get('/invitacion/{token}', [CompanyRegistrationController::class, 'showInvitation'])->name('empresa.invitacion.show');
Route::post('/invitacion/{token}', [CompanyRegistrationController::class, 'acceptInvitation'])->middleware('throttle:10,1')->name('empresa.invitacion.accept');

// Confirmación del registro iniciado por WhatsApp: define contraseña y acepta términos
Route::get('/registro-empresa/whatsapp/{token}', [WhatsAppRegistrationController::class, 'show'])->name('empresa.registro.whatsapp');
Route::post('/registro-empresa/whatsapp/{token}', [WhatsAppRegistrationController::class, 'store'])->middleware('throttle:10,1')->name('empresa.registro.whatsapp.store');

// Portal Privado Empresarial B2B (11 secciones oficiales — requiere membresía activa validada en servidor)
Route::middleware(['auth', EnsureActiveCompanyMembership::class])
    ->prefix('mi-empresa')
    ->name('portal.')
    ->group(function (): void {
        Route::post('/cambiar-empresa', [PortalController::class, 'switchCompany'])->name('switch-company');

        Route::get('/', [PortalController::class, 'resumen'])->name('resumen');
        Route::get('/bravo', [PortalBravoController::class, 'index'])->name('bravo');
        Route::get('/catalogo', [PortalController::class, 'catalogo'])->name('catalogo');
        Route::post('/catalogo/agregar', [PortalRequirementController::class, 'addFromCatalog'])->name('catalogo.add');
        Route::post('/catalogo/vaciar', [PortalRequirementController::class, 'clear'])->name('catalogo.clear');

        // Mis Productos (Vender en OBRAVA: carga masiva Excel/CSV + formulario individual con ficha logística)
        Route::prefix('mis-productos')->name('mis-productos.')->group(function (): void {
            Route::get('/', [PortalCatalogUploadController::class, 'index'])->name('index');
            Route::get('/plantilla-xlsx', [PortalCatalogUploadController::class, 'downloadTemplateXlsx'])->name('template.xlsx');
            Route::get('/plantilla-csv', [PortalCatalogUploadController::class, 'downloadTemplateCsv'])->name('template.csv');
            Route::post('/importar', [PortalCatalogUploadController::class, 'uploadPreview'])->name('upload');
            Route::get('/importaciones/{import}', [PortalCatalogUploadController::class, 'showPreview'])->name('preview');
            Route::post('/importaciones/{import}/confirmar', [PortalCatalogUploadController::class, 'commitImport'])->name('commit');
            Route::get('/nuevo', [PortalCatalogUploadController::class, 'create'])->name('create');
            Route::post('/nuevo', [PortalCatalogUploadController::class, 'store'])->name('store');
            Route::get('/{offer}/editar', [PortalCatalogUploadController::class, 'edit'])->name('edit');
            Route::put('/{offer}', [PortalCatalogUploadController::class, 'update'])->name('update');
        });

        Route::get('/cotizador', [PortalRequirementController::class, 'index'])->name('cotizador');
        Route::get('/cotizador/plantilla', [PortalRequirementController::class, 'downloadTemplate'])->name('cotizador.template');
        Route::get('/cotizador/plantilla-xlsx', [PortalRequirementController::class, 'downloadTemplateXlsx'])->name('cotizador.template.xlsx');
        Route::post('/cotizador', [PortalRequirementController::class, 'store'])->middleware('throttle:20,1')->name('rfq.store');
        Route::post('/cotizador/lineas', [PortalRequirementController::class, 'addLine'])->name('cotizador.lines.add');
        Route::post('/cotizador/lineas/{key}/cantidad', [PortalRequirementController::class, 'updateQuantity'])->name('cotizador.lines.quantity');
        Route::post('/cotizador/lineas/{key}/quitar', [PortalRequirementController::class, 'removeLine'])->name('cotizador.lines.remove');
        Route::get('/requerimientos/{rfq}', [PortalRequirementController::class, 'show'])->name('rfq.show');

        Route::get('/cotizaciones', [PortalController::class, 'cotizaciones'])->name('cotizaciones');
        Route::get('/cotizaciones/{quote}', [PortalController::class, 'showQuote'])->name('cotizaciones.show');
        Route::post('/cotizaciones/{quote}/repetir', [PortalRequirementController::class, 'repeatQuote'])->name('cotizaciones.repeat');
        Route::get('/cotizaciones/{quote}/pdf', [PortalController::class, 'downloadQuotePdf'])->name('cotizaciones.pdf');
        Route::post('/cotizaciones/{quote}/aprobar', [PortalController::class, 'approveQuote'])->name('cotizaciones.approve');

        Route::get('/ordenes', [PortalController::class, 'ordenes'])->name('ordenes');
        Route::post('/ordenes/{order}/repetir', [PortalRequirementController::class, 'repeatOrder'])->name('ordenes.repeat');
        Route::post('/ordenes/{order}/pagar-webpay', [PortalController::class, 'payOrderWithWebpay'])->name('ordenes.webpay');
        Route::get('/ordenes/{order}/transferencia', [PortalBankTransferController::class, 'show'])->name('ordenes.transferencia');
        Route::post('/ordenes/{order}/transferencia', [PortalBankTransferController::class, 'store'])->middleware('throttle:10,1')->name('ordenes.transferencia.store');
        Route::get('/despachos', [PortalController::class, 'despachos'])->name('despachos');
        Route::get('/facturas', [PortalController::class, 'facturas'])->name('facturas');
        Route::get('/facturas/{invoice}/pdf', [PortalController::class, 'downloadInvoicePdf'])->name('facturas.pdf');
        Route::get('/facturas/{invoice}/xml', [PortalController::class, 'downloadInvoiceXml'])->name('facturas.xml');
        Route::get('/presupuestos', [PortalController::class, 'presupuestos'])->name('presupuestos');
        Route::get('/reportes', [PortalController::class, 'reportes'])->name('reportes');
        Route::get('/mi-ejecutivo', [PortalController::class, 'ejecutivo'])->name('ejecutivo');

        Route::get('/configuracion', [PortalController::class, 'configuracion'])->name('configuracion');
        Route::put('/configuracion/empresa', [PortalController::class, 'updateCompany'])->name('configuracion.company');
        Route::post('/configuracion/departamentos', [PortalController::class, 'storeDepartment'])->name('configuracion.departments');
        Route::post('/configuracion/invitar', [PortalController::class, 'inviteMember'])->name('configuracion.invite');
        Route::delete('/configuracion/miembros/{member}', [PortalController::class, 'revokeMember'])->name('configuracion.revoke');
    });

// Carrito / cotización y checkout (sujetos a política comercial configurable)
Route::get('/carrito', [CartController::class, 'index'])->name('carrito.index');
Route::get('/cotizar', [QuoteController::class, 'create'])->name('cotizacion.create');
Route::post('/cotizar', [QuoteController::class, 'store'])->name('cotizacion.store');
Route::get('/cotizacion/{quote}', [QuoteController::class, 'show'])->name('cotizacion.show');
Route::get('/cotizacion/{quote}/pdf', [QuoteController::class, 'pdf'])->name('cotizacion.pdf');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::match(['get', 'post'], '/checkout/webpay/retorno', [CheckoutController::class, 'webpayReturn'])->name('checkout.webpay.return');
Route::get('/pedido/{order}/confirmacion', [CheckoutController::class, 'confirmation'])->name('checkout.confirmacion');

// Comprobantes de transferencia (staff o empresa dueña de la orden)
Route::middleware('auth')
    ->get('/comprobantes/{payment}', [PortalBankTransferController::class, 'receipt'])
    ->name('payments.receipt');

// Mi cuenta general (redirige a Portal Empresa si tiene membresía activa)
Route::middleware('auth')->prefix('mi-cuenta')->name('cuenta.')->group(function (): void {
    Route::get('/', [AccountController::class, 'index'])->name('index');
    Route::put('/perfil', [AccountController::class, 'updateProfile'])->name('perfil.update');
    Route::post('/direcciones', [AccountController::class, 'storeAddress'])->name('direcciones.store');
    Route::delete('/direcciones/{address}', [AccountController::class, 'deleteAddress'])->name('direcciones.destroy');
});

// Institucional, Webhooks firmados y SEO
Route::post('/webhooks/openwa', WhatsAppWebhookController::class)
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('webhooks.openwa');

Route::post('/webhooks/{provider}', [PublicRfqController::class, 'webhook'])
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('webhooks.ingest');

Route::get('/conocenos', [InstitutionalController::class, 'conocenos'])->name('conocenos');
Route::get('/contacto', [InstitutionalController::class, 'contacto'])->name('contacto');
Route::post('/contacto', [InstitutionalController::class, 'storeContacto'])->middleware('throttle:8,1')->name('contacto.store');
Route::get('/terminos-y-condiciones', [InstitutionalController::class, 'terminos'])->name('legal.terminos');
Route::get('/politicas', [InstitutionalController::class, 'politicas'])->name('legal.politicas');
Route::get('/sitemap.xml', [InstitutionalController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [InstitutionalController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [InstitutionalController::class, 'llms'])->name('llms');
Route::get('/llm.txt', [InstitutionalController::class, 'llms']);
