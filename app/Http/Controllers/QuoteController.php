<?php

namespace App\Http\Controllers;

use App\Enums\CustomerType;
use App\Enums\DeliveryMethod;
use App\Models\Quote;
use App\Rules\ValidRut;
use App\Services\CartService;
use App\Services\QuoteService;
use App\Support\Rut;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class QuoteController extends Controller
{
    public function create(CartService $cart): View|RedirectResponse
    {
        $current = $cart->current(false);

        if (! $current || $current->items->isEmpty()) {
            return redirect()->route('carrito.index')
                ->with('error', 'Agrega al menos un producto al carrito antes de solicitar una cotización.');
        }

        return view('cotizacion.cotizacion', [
            'items' => $current->items,
            'totals' => $cart->totals($current),
            'user' => auth()->user(),
        ]);
    }

    public function store(Request $request, CartService $cart, QuoteService $quotes): RedirectResponse
    {
        $current = $cart->current(false);

        if (! $current || $current->items->isEmpty()) {
            return redirect()->route('carrito.index')
                ->with('error', 'Tu carrito está vacío.');
        }

        $isCompany = $request->input('customer_type') === CustomerType::Empresa->value;
        $isDelivery = $request->input('delivery_method') === DeliveryMethod::Despacho->value;

        $validated = $request->validate([
            'customer_type' => ['required', Rule::enum(CustomerType::class)],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_rut' => [$isCompany ? 'required' : 'nullable', 'string', 'max:12', new ValidRut],
            'business_name' => [$isCompany ? 'required' : 'nullable', 'string', 'max:255'],
            'business_activity' => [$isCompany ? 'required' : 'nullable', 'string', 'max:255'],
            'delivery_method' => ['required', Rule::enum(DeliveryMethod::class)],
            'region' => [$isDelivery ? 'required' : 'nullable', 'string', 'max:120'],
            'commune' => [$isDelivery ? 'required' : 'nullable', 'string', 'max:120'],
            'street' => [$isDelivery ? 'required' : 'nullable', 'string', 'max:255'],
            'number' => [$isDelivery ? 'required' : 'nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);

        if (! empty($validated['customer_rut'])) {
            $validated['customer_rut'] = Rut::format($validated['customer_rut']);
        }

        if ($isDelivery) {
            $validated['shipping_address'] = [
                'region' => $validated['region'],
                'commune' => $validated['commune'],
                'street' => $validated['street'],
                'number' => $validated['number'],
            ];
        }

        $quote = $quotes->createFromCart($current, $validated, auth()->id());
        $cart->clear();

        $request->session()->put("quote_access_{$quote->id}", true);

        return redirect()->route('cotizacion.show', $quote)
            ->with('status', "Cotización {$quote->number} registrada correctamente.");
    }

    public function show(Request $request, Quote $quote): View
    {
        $this->authorizeQuote($request, $quote);

        return view('cotizacion.confirmacion', [
            'quote' => $quote->load('items'),
        ]);
    }

    public function pdf(Request $request, Quote $quote, QuoteService $quotes): Response
    {
        $this->authorizeQuote($request, $quote);

        return $quotes->downloadPdf($quote);
    }

    private function authorizeQuote(Request $request, Quote $quote): void
    {
        $user = $request->user();

        if ($quote->company_id !== null) {
            $allowedCompany = $user && (
                $user->isStaff()
                || ($user->activeCompany()?->id === $quote->company_id && $user->canViewPrivatePrices())
            );

            abort_unless($allowedCompany, 404);

            return;
        }

        $allowed = ($user && ($user->isStaff() || $quote->user_id === $user->id))
            || $request->session()->get("quote_access_{$quote->id}") === true;

        abort_unless($allowed, 404);
    }
}
