<?php

namespace App\Services\PublicQuote;

use App\Services\PublicQuote\Data\PublicQuoteDraft;
use Throwable;

/**
 * Guarda las cotizaciones referenciales en la sesión del visitante.
 *
 * No persiste en base de datos: el chat público es anónimo y la cotización
 * vive solo mientras el navegador mantiene la sesión.
 */
final class PublicQuoteDraftStore
{
    private const SESSION_KEY = 'public_quote_drafts';

    private const MAX_DRAFTS = 5;

    public function put(PublicQuoteDraft $draft): void
    {
        $drafts = $this->withoutExpired($this->drafts());
        $drafts[$draft->token] = $draft->toArray();

        session()->put(
            self::SESSION_KEY,
            array_slice($drafts, -self::MAX_DRAFTS, null, true),
        );
    }

    public function get(string $token): ?PublicQuoteDraft
    {
        $payload = $this->drafts()[$token] ?? null;

        if (! is_array($payload)) {
            return null;
        }

        try {
            $draft = PublicQuoteDraft::fromArray($payload);
        } catch (Throwable) {
            $this->forget($token);

            return null;
        }

        if ($draft->token === '' || $draft->isExpired()) {
            $this->forget($token);

            return null;
        }

        return $draft;
    }

    public function forget(string $token): void
    {
        $drafts = $this->drafts();
        unset($drafts[$token]);
        session()->put(self::SESSION_KEY, $drafts);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function drafts(): array
    {
        $drafts = session()->get(self::SESSION_KEY, []);

        return is_array($drafts) ? $drafts : [];
    }

    /**
     * @param  array<string, array<string, mixed>>  $drafts
     * @return array<string, array<string, mixed>>
     */
    private function withoutExpired(array $drafts): array
    {
        return array_filter($drafts, function (mixed $payload): bool {
            if (! is_array($payload)) {
                return false;
            }

            try {
                return ! PublicQuoteDraft::fromArray($payload)->isExpired();
            } catch (Throwable) {
                return false;
            }
        });
    }
}
