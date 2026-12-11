<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Company;
use App\Models\Membership;
use Illuminate\Http\Request;

/**
 * Resuelve la empresa y membresía activas del portal sin confiar en datos del
 * request. La membresía la valida `EnsureActiveCompanyMembership`.
 */
trait ResolvesPortalContext
{
    /**
     * @return array{0: Company, 1: Membership}
     */
    private function context(Request $request): array
    {
        /** @var Company $company */
        $company = $request->attributes->get('activeCompany') ?? $request->user()?->activeCompany();
        /** @var Membership $membership */
        $membership = $request->attributes->get('activeMembership') ?? $request->user()?->activeMembership();

        abort_unless($company && $membership, 403);

        return [$company, $membership];
    }
}
