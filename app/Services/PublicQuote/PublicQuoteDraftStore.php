<?php

namespace App\Services\PublicQuote;

use App\Services\PublicQuote\Data\PublicQuoteDraft;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Guarda las cotizaciones referenciales en la sesión del visitante o en caché
 * cuando se generan desde WhatsApp, donde no hay sesión de navegador.
 */
final class PublicQuoteDraftStore
{
    private const SESSION_KEY = 'public_quote_drafts';

    private const CACHE_PREFIX = 'public_quote_draft:';

    private const CACHE_TTL_MINUTES = 90;

    private const MAX_DRAFTS = 5;

    public function put(PublicQuoteDraft $draft): void
    {
        if (! request()->hasSession()) {
            $this->share($draft);

            return;
        }

        $drafts = $this->withoutExpired($this->drafts());
        $drafts[$draft->token] = $draft->toArray();

        session()->put(
            self::SESSION_KEY,
            array_slice($drafts, -self::MAX_DRAFTS, null, true),
        );
    }

    /**
     * Guarda el borrador en caché para enlaces compartidos (WhatsApp).
     */
    public function share(PublicQuoteDraft $draft): void
    {
        Cache::put(
            self::CACHE_PREFIX.$draft->token,
            $draft->toArray(),
            now()->addMinutes(self::CACHE_TTL_MINUTES),
        );
    }

    public function get(string $token): ?PublicQuoteDraft
    {
        $payload = $this->drafts()[$token] ?? Cache::get(self::CACHE_PREFIX.$token);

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
        Cache::forget(self::CACHE_PREFIX.$token);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function drafts(): array
    {
        if (! request()->hasSession()) {
            return [];
        }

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
