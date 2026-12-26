<?php

namespace App\Services\Commercial;

use App\Services\Commercial\Data\CommercialPolicy;
use App\Settings\SiteSettings;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Única puerta de entrada a los parámetros comerciales publicados (TEC02).
 * Backend, despacho y BRAVO leen de aquí; nunca se duplican cifras en código ni en prompts.
 */
final class CommercialParameters
{
    private ?CommercialPolicy $policy = null;

    private ?string $degradedReason = null;

    public function __construct(
        private readonly SiteSettings $settings,
    ) {}

    public function policy(): CommercialPolicy
    {
        return $this->policy ??= $this->load();
    }

    public function path(): string
    {
        return (string) config('obrava.commercial.parameters_path');
    }

    public function version(): string
    {
        return $this->policy()->version;
    }

    public function policyVersion(): int
    {
        return $this->policy()->policyVersion;
    }

    public function revision(): string
    {
        return $this->policy()->shippingRevision;
    }

    public function isDraft(): bool
    {
        return $this->policy()->isDraft();
    }

    public function isDegraded(): bool
    {
        $this->policy();

        return $this->degradedReason !== null;
    }

    public function degradedReason(): ?string
    {
        $this->policy();

        return $this->degradedReason;
    }

    /**
     * Contexto apto para BRAVO: solo condiciones que el cliente ya conoce.
     * Jamás incluye márgenes, costos ni niveles de descuento internos.
     */
    public function publicContext(bool $includeStatus = true): string
    {
        $policy = $this->policy();
        $base = $policy->minOrderBase === 'gross' ? 'brutos' : 'netos';

        $lines = [
            $includeStatus
                ? 'Política comercial '.$policy->version.' ('.($policy->isDraft() ? 'borrador' : 'publicada').').'
                : 'Condiciones comerciales publicadas.',
            'Pedido mínimo: $'.number_format($policy->minOrderAmount, 0, ',', '.')." {$base}.",
        ];

        if ($policy->shippingChargedByDefault) {
            $lines[] = 'El despacho se cobra por defecto según la zona de entrega; no existe gratuidad automática.';
        }

        if ($policy->shippingAutomaticFreeShipping === false) {
            $lines[] = 'Las condiciones especiales de despacho solo las aprueba el equipo comercial.';
        }

        $lines[] = 'Las condiciones fuera de catálogo las valida un ejecutivo comercial.';

        return implode("\n", $lines);
    }

    /**
     * Mensaje único sobre beneficios por registro, leído desde TEC02.
     */
    public function publicRegistrationBenefit(): string
    {
        $levels = $this->policy()->discountLevels;
        $registered = $levels['registered'] ?? null;
        $strategic = $levels['strategic'] ?? null;

        if ($registered === null) {
            return 'Al registrar y verificar tu empresa accedes al nivel B2B inicial; los niveles superiores se evalúan según historial, volumen y aprobación comercial.';
        }

        $text = 'Al registrar y verificar tu empresa accedes al nivel B2B inicial ('.$this->percentLabel($registered).' de descuento sobre el precio público)';

        if ($strategic !== null && $strategic > $registered) {
            $text .= '; los niveles superiores (hasta '.$this->percentLabel($strategic).') se evalúan según historial, volumen y aprobación comercial';
        }

        return $text.'.';
    }

    private function percentLabel(float $value): string
    {
        $formatted = number_format($value, 1, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',').'%';
    }

    private function load(): CommercialPolicy
    {
        $path = $this->path();

        try {
            if ($path === '' || ! File::exists($path)) {
                throw new RuntimeException('No existe el archivo de parámetros comerciales.');
            }

            $data = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($data)) {
                throw new RuntimeException('El archivo de parámetros no contiene un objeto JSON.');
            }

            return CommercialPolicy::fromArray($data);
        } catch (Throwable $exception) {
            return $this->fallback($exception->getMessage());
        }
    }

    private function fallback(string $reason): CommercialPolicy
    {
        $this->degradedReason = $reason;

        Log::critical('Parámetros comerciales TEC02 no disponibles; se usan los valores de SiteSettings.', [
            'path' => $this->path(),
            'reason' => $reason,
        ]);

        return new CommercialPolicy(
            document: 'OBRAVA_TEC02_Parametros_Motor',
            version: 'fallback-settings',
            policyVersion: $this->settings->policy_version,
            status: CommercialPolicy::STATUS_ARCHIVED,
            publishedAt: now()->toDateString(),
            source: 'SiteSettings (respaldo determinista)',
            targetMarginPercent: $this->settings->default_target_margin_percent,
            monthlyAverageMarginPercent: $this->settings->default_target_margin_percent,
            minContributionAmount: $this->settings->min_contribution_amount,
            minContributionPercent: $this->settings->min_contribution_percent,
            strategicReferenceMarginPercent: $this->settings->min_contribution_percent,
            blockByPercentage: true,
            blockBelowContribution: true,
            minOrderAmount: $this->settings->min_order_amount,
            minOrderBase: $this->settings->threshold_calculation_base === 'gross' ? 'gross' : 'net',
            discountLevelsPercent: [0.0],
            discountsRequireApprovedLevel: true,
            discountsAutomaticAccumulation: false,
            partnerStandardPercent: 0.0,
            partnerMinPercent: 0.0,
            partnerMaxPercent: 0.0,
            partnerBase: 'eligible_net_merchandise',
            shippingRevision: $this->settings->shipping_policy_revision,
            shippingChargedByDefault: true,
            shippingAutomaticFreeShipping: false,
            shippingThresholdComparison: '>',
            shippingZones: [],
            creditEnabledByDefault: $this->settings->credit_default === 'enabled',
            creditRequiresCashApproval: $this->settings->credit_requires_cash_approval,
            creditRequiresTaxFileReview: $this->settings->credit_requires_tax_file_review,
            minContributionPercentIsHardFloor: false,
            strategicReviewBelowMarginPercent: 20.0,
            lowMarginReviewBelowMarginPercent: 15.0,
            reviewReferenceMarginPercent: $this->settings->min_contribution_percent,
            blockNegativeLines: true,
            courierCostConfirmed: false,
            paymentGatewayFeeConfirmed: false,
            flatCostMultiplierApplied: false,
            shippingNegotiableOnlyOverThreshold: true,
            shippingRequiresDirectionApproval: true,
            shippingThresholdBasis: 'eligible_net_merchandise_after_discounts',
        );
    }
}
