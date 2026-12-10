<?php

namespace App\Services\Ai\Mail\Data;

/**
 * Borrador de campaña generado por IA.
 */
final class CampaignDraft
{
    public function __construct(
        public readonly string $subject,
        public readonly string $preheader,
        public readonly string $bodyHtml,
        public readonly string $bodyText,
    ) {}
}
