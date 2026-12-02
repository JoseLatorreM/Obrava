<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Company;
use App\Models\Membership;
use App\Models\Order;
use App\Models\Payment;
use App\Rules\ValidRut;
use App\Services\Payment\BankTransferService;
use App\Settings\SiteSettings;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalBankTransferController extends Controller
{
    public function show(Request $request, Order $order, BankTransferService $transfers): View|RedirectResponse
    {
        [$company, $membership] = $this->context($request);
        $this->authorizeOrder($request, $order, $company);

        $pending = $transfers->pendingDeclaration($order);

        if (! $transfers->isAvailable() && ! $pending) {
            return redirect()->route('portal.ordenes')
                ->with('error', 'La transferencia bancaria no está habilitada en este momento.');
        }

        if (! $transfers->isPayable($order) && ! $pending) {
            return redirect()->route('portal.ordenes')
                ->with('status', "La orden {$order->number} no requiere pago por transferencia.");
        }

        $latestRejected = $order->payments()
            ->where('gateway', Payment::GATEWAY_BANK_TRANSFER)
            ->where('status', Payment::STATUS_REJECTED)
            ->latest()
            ->first();

        return view('portal.ordenes.transferencia', [
            'company' => $company,
            'membership' => $membership,
            'order' => $order->load('items'),
            'settings' => app(SiteSettings::class),
            'pending' => $pending,
            'latestRejected' => $latestRejected,
            'canDeclare' => ! $pending && $transfers->isPayable($order),
            'webpayEnabled' => (bool) config('transbank.enabled', false),
        ]);
    }

    public function store(Request $request, Order $order, BankTransferService $transfers): RedirectResponse
    {
        [$company] = $this->context($request);
        $this->authorizeOrder($request, $order, $company);

        $validated = $request->validate([
            'payer_name' => ['required', 'string', 'max:150'],
            'payer_rut' => ['nullable', 'string', 'max:12', new ValidRut],
            'transfer_date' => ['required', 'date', 'before_or_equal:today'],
            'transfer_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'receipt' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'receipt.required' => 'Debes adjuntar el comprobante de la transferencia.',
            'receipt.mimes' => 'El comprobante debe ser un archivo PDF, JPG, JPEG o PNG.',
            'receipt.max' => 'El comprobante no puede superar los 5 MB.',
            'transfer_date.before_or_equal' => 'La fecha de la transferencia no puede ser futura.',
        ]);

        try {
            $transfers->declare(
                order: $order,
                data: $validated,
                receipt: $request->file('receipt'),
                actor: $request->user(),
            );
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('portal.ordenes.transferencia', $order)
            ->with('status', "Transferencia declarada. Validaremos la recepción del pago para la orden {$order->number}.");
    }

    public function receipt(Request $request, Payment $payment): StreamedResponse
    {
        $order = $payment->order;
        $user = $request->user();

        $allowed = $user !== null && (
            $user->isStaff()
            || ($order->company_id !== null && $user->activeCompany()?->id === $order->company_id)
        );

        abort_unless($allowed, 403);
        abort_unless($payment->gateway === Payment::GATEWAY_BANK_TRANSFER && $payment->receipt_path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($payment->receipt_path), 404);

        return $disk->download(
            $payment->receipt_path,
            $payment->receipt_original_name ?: 'comprobante.pdf',
        );
    }

    /**
     * @return array{0: Company, 1: Membership}
     */
    private function context(Request $request): array
    {
        /** @var Company $company */
        $company = $request->attributes->get('activeCompany') ?? $request->user()->activeCompany();
        /** @var Membership $membership */
        $membership = $request->attributes->get('activeMembership') ?? $request->user()->activeMembership();

        abort_unless($company && $membership, 403);

        return [$company, $membership];
    }

    private function authorizeOrder(Request $request, Order $order, Company $company): void
    {
        abort_unless($order->company_id === $company->id, 404);
        abort_unless($request->user()->canViewPrivatePrices(), 403);
        abort_if($order->status === OrderStatus::Cancelado, 404);
    }
}
