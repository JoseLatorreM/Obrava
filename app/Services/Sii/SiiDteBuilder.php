<?php

namespace App\Services\Sii;

use App\Models\InvoiceRef;
use App\Models\Order;
use App\Models\SiiEmitter;
use DomainException;

/**
 * Arma el payload nativo del SII para facturas, boletas y notas de crédito.
 *
 * Los montos, líneas y descuentos viven en `SiiDteAmounts`.
 */
class SiiDteBuilder
{
    public function __construct(
        private readonly SiiDteAmounts $amounts,
        private readonly SiiDteReferences $references,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forOrder(Order $order, SiiEmitter $emitter, int $dteType, int $folio): array
    {
        $order->loadMissing(['items', 'company', 'quote']);
        $isBoleta = in_array($dteType, [39, 41], true);
        $grossPrices = $order->pricesIncludeTax();

        $payload = [
            'Encabezado' => [
                'IdDoc' => $this->idDoc($order, $dteType, $folio, $isBoleta, $grossPrices),
                'Emisor' => $this->emisorBlock($emitter, $isBoleta),
                'Receptor' => $this->receptorBlock($order, $emitter, $isBoleta),
                'Totales' => $this->amounts->totals($order, $isBoleta, $grossPrices),
            ],
            'Detalle' => $this->amounts->detail($order, $isBoleta, $grossPrices),
        ];

        if ($discount = $this->amounts->globalDiscount($order, $isBoleta)) {
            $payload['DscRcgGlobal'] = [$discount];
        }

        if ($dteType === 33) {
            $references = $this->references->forInvoice($order);

            if ($references !== []) {
                $payload['Referencia'] = $references;
            }
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function forCreditNote(
        InvoiceRef $original,
        SiiEmitter $emitter,
        int $folio,
        int $codRef,
        string $reason,
    ): array {
        $order = $original->order()->with(['items', 'company', 'quote'])->first();

        if (! $order) {
            throw new DomainException('El documento tributario no tiene una orden asociada para construir el detalle.');
        }

        $originalIsBoleta = in_array((int) $original->dte_type, [39, 41], true);
        $grossPrices = $order->pricesIncludeTax();

        $payload = [
            'Encabezado' => [
                'IdDoc' => $this->idDoc($order, 61, $folio, false, $grossPrices && ! $originalIsBoleta),
                'Emisor' => $this->emisorBlock($emitter, false),
                'Receptor' => $this->receptorBlock($order, $emitter, false),
                'Totales' => $this->amounts->creditNoteTotals($original, $originalIsBoleta, $grossPrices),
            ],
            'Detalle' => $this->amounts->detail($order, $originalIsBoleta, $grossPrices),
            'Referencia' => [[
                'NroLinRef' => 1,
                'TpoDocRef' => (int) $original->dte_type,
                'FolioRef' => (int) $original->folio,
                'FchRef' => ($original->issued_date ?? now())->format('Y-m-d'),
                'CodRef' => $codRef,
                'RazonRef' => mb_substr($reason, 0, 90),
            ]],
        ];

        // La NC de boleta ya descuenta en sus totales; no se repite el descuento.
        if (! $originalIsBoleta && ($discount = $this->amounts->globalDiscount($order, false))) {
            $payload['DscRcgGlobal'] = [$discount];
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function idDoc(Order $order, int $dteType, int $folio, bool $isBoleta, bool $grossPrices): array
    {
        $idDoc = [
            'TipoDTE' => $dteType,
            'Folio' => $folio,
            'FchEmis' => now()->format('Y-m-d'),
        ];

        if ($isBoleta) {
            // Las boletas no admiten MntBruto, FmaPago ni TasaIVA en IdDoc.
            $idDoc['IndServicio'] = 3;

            return $idDoc;
        }

        $idDoc['FmaPago'] = $dteType === 61
            ? 1
            : ($order->payment_status === 'credito_aprobado' ? 2 : 1);

        if ($grossPrices) {
            $idDoc['MntBruto'] = 1;
        }

        return $idDoc;
    }

    /**
     * @return array<string, mixed>
     */
    public function emisorBlock(SiiEmitter $emitter, bool $isBoleta): array
    {
        $block = [
            'RUTEmisor' => $this->rut($emitter->rut_emisor),
            'DirOrigen' => mb_substr($emitter->direccion_origen, 0, 70),
            'CmnaOrigen' => mb_substr($emitter->comuna_origen, 0, 20),
            'CiudadOrigen' => mb_substr($emitter->ciudad_origen ?: $emitter->comuna_origen, 0, 20),
        ];

        if ($isBoleta) {
            return $block + [
                'RznSocEmisor' => mb_substr($emitter->razon_social, 0, 100),
                'GiroEmisor' => mb_substr($emitter->giro, 0, 80),
            ];
        }

        return $block + [
            'RznSoc' => mb_substr($emitter->razon_social, 0, 100),
            'GiroEmis' => mb_substr($emitter->giro, 0, 80),
            'Acteco' => $emitter->acteco,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function receptorBlock(Order $order, SiiEmitter $emitter, bool $isBoleta): array
    {
        $company = $order->company;
        $rawRut = $company?->rut_display ?: $order->customer_rut;

        if (! $isBoleta && trim((string) $rawRut) === '') {
            throw new DomainException('Para emitir Factura Electrónica (DTE 33) el pedido debe tener RUT receptor válido.');
        }

        if (! $isBoleta && $company && (trim((string) $company->billing_address) === '' || trim((string) $company->commune) === '')) {
            throw new DomainException('La empresa no tiene dirección o comuna de facturación. Completa sus datos antes de emitir el DTE.');
        }

        $block = [
            'RUTRecep' => $this->rut($rawRut ?: '66666666-6'),
            'RznSocRecep' => mb_substr(
                $company?->business_name ?: ($order->business_name ?: ($order->customer_name ?: 'Consumidor final')),
                0,
                100
            ),
            'DirRecep' => mb_substr($this->receptorAddress($order, $emitter), 0, 70),
            'CmnaRecep' => mb_substr($this->receptorCommune($order, $emitter), 0, 20),
        ];

        if ($isBoleta) {
            return $block;
        }

        return $block + [
            'GiroRecep' => mb_substr(
                $company?->business_activity ?: ($order->business_activity ?: 'ACTIVIDADES EMPRESARIALES'),
                0,
                40
            ),
            'CiudadRecep' => mb_substr($this->receptorCommune($order, $emitter), 0, 20),
        ];
    }

    private function receptorAddress(Order $order, SiiEmitter $emitter): string
    {
        $company = $order->company;
        if (trim((string) $company?->billing_address) !== '') {
            return (string) $company->billing_address;
        }

        $shipping = is_array($order->shipping_address) ? $order->shipping_address : [];
        $street = trim((string) ($shipping['street'] ?? ($shipping['address'] ?? '')));
        $number = trim((string) ($shipping['number'] ?? ''));
        $address = trim($street.' '.$number);

        return $address !== '' ? $address : (string) $emitter->direccion_origen;
    }

    private function receptorCommune(Order $order, SiiEmitter $emitter): string
    {
        $company = $order->company;
        if (trim((string) $company?->commune) !== '') {
            return (string) $company->commune;
        }

        $shipping = is_array($order->shipping_address) ? $order->shipping_address : [];
        $commune = trim((string) ($shipping['commune'] ?? ''));

        return $commune !== '' ? $commune : (string) $emitter->comuna_origen;
    }

    public function rut(string $rut): string
    {
        $clean = strtoupper(preg_replace('/[^0-9K]/i', '', $rut) ?: '');
        if (strlen($clean) < 2) {
            return $rut;
        }

        return substr($clean, 0, -1).'-'.substr($clean, -1);
    }
}
