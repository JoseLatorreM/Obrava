<?php

namespace App\Services\Commercial;

/**
 * Margen ponderado mensual: ΣK / ΣR de operaciones de reventa, incluyendo reversos.
 * Nunca promedia porcentajes de líneas u operaciones.
 */
final class WeightedMarginService
{
    public function __construct(
        private readonly CommercialParameters $parameters,
    ) {}

    /**
     * @param  array<int, array{revenue_net: int, contribution_net: int}>  $operations
     * @return array{
     *   operations_count: int,
     *   revenue_net: int,
     *   contribution_net: int,
     *   margin_percent: float,
     *   target_percent: float,
     *   below_target: bool
     * }
     */
    public function calculate(array $operations): array
    {
        $revenue = 0;
        $contribution = 0;

        foreach ($operations as $operation) {
            $revenue += (int) ($operation['revenue_net'] ?? 0);
            $contribution += (int) ($operation['contribution_net'] ?? 0);
        }

        $margin = $revenue > 0
            ? round(($contribution / $revenue) * 100, 2)
            : 0.0;
        $target = $this->parameters->policy()->monthlyAverageMarginPercent;

        return [
            'operations_count' => count($operations),
            'revenue_net' => $revenue,
            'contribution_net' => $contribution,
            'margin_percent' => $margin,
            'target_percent' => $target,
            'below_target' => $revenue > 0 && $margin < $target,
        ];
    }
}
