<?php

namespace App\Services\WhatsApp\Data;

use App\Services\PublicQuote\Data\PublicQuoteDraft;

final readonly class QuoteFlowResult
{
    public function __construct(
        public string $text,
        public ?PublicQuoteDraft $draft = null,
    ) {}
}
