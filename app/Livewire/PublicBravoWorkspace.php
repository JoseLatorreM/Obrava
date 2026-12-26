<?php

namespace App\Livewire;

use App\Enums\BravoQuoteChannel;
use App\Models\Product;
use App\Services\BravoQuote\BravoQuoteDraftFactory;
use App\Services\BravoQuote\BravoQuoteService;
use App\Services\PublicQuote\Data\PublicQuoteLine;
use App\Services\PublicQuote\PublicCatalogResolver;
use App\Services\PublicQuote\PublicPrice;
use App\Services\PublicQuote\PublicQuoteService;
use App\Services\Rfq\PublicRequirementBasket;
use App\Support\ConversationFreshness;
use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Throwable;

class PublicBravoWorkspace extends Component
{
    public string $step = 'start';

    public string $rawText = '';

    /** @var list<array<string, mixed>> */
    public array $lines = [];

    public string $contactName = '';

    public string $contactEmail = '';

    public string $contactPhone = '';

    public string $company = '';

    public string $channel = 'email';

    public bool $consent = false;

    public string $search = '';

    /** @var list<array<string, mixed>> */
    public array $searchResults = [];

    public ?string $errorMessage = null;

    public ?string $sentToken = null;

    public ?string $sentFolio = null;

    public string $sentTo = '';

    public string $website = '';

    public function mount(
        Request $request,
        BravoQuoteDraftFactory $factory,
        PublicRequirementBasket $basket,
    ): void
    {
        // La ventana de cotización manual ya tiene productos y cantidades exactos:
        // no se reinterpreta el texto para evitar que cambie el producto elegido.
        if ($request->query('origen') === 'manual') {
            $manualLines = $basket->lines();

            if ($manualLines->isNotEmpty()) {
                $this->lines = $manualLines
                    ->map(
                        fn (array $line): array => $factory->lineFromProduct(
                            $line['product'],
                            (int) $line['quantity'],
                        ),
                    )
                    ->values()
                    ->all();
                $this->rawText = mb_substr($basket->rawText(), 0, 10000);
                $this->step = 'review';

                return;
            }
        }

        $query = $request->query('q');
        $this->rawText = is_string($query) ? mb_substr(trim($query), 0, 10000) : '';

        if ($this->rawText === '') {
            $messages = session('public_bravo_chat_messages', []);
            $cutoff = ConversationFreshness::cutoff()->timestamp;
            $this->rawText = is_array($messages)
                ? mb_substr(collect($messages)
                    ->where('role', 'user')
                    ->filter(fn (array $item): bool => ! isset($item['ts']) || ! is_numeric($item['ts']) || (int) $item['ts'] >= $cutoff)
                    ->pluck('content')
                    ->filter()
                    ->implode("\n"), 0, 10000)
                : '';
        }

        $productQuery = $request->query('producto');

        if (! is_string($productQuery) || trim($productQuery) === '') {
            return;
        }

        $product = Product::query()
            ->where('is_active', true)
            ->where(function ($builder) use ($productQuery): void {
                $builder->where('slug', $productQuery)
                    ->orWhere('obrava_sku', $productQuery)
                    ->orWhere('sku', $productQuery);
            })
            ->first();

        if ($product === null) {
            return;
        }

        $quantity = max(1, min(9999, (int) $request->query('cantidad', 1)));
        $this->lines = [$factory->lineFromProduct($product, $quantity)];
        $this->step = 'review';
    }

    public function prepare(PublicQuoteService $quotes): void
    {
        $this->validate([
            'rawText' => ['required', 'string', 'min:5', 'max:10000'],
        ], [
            'rawText.required' => 'Cuéntale a BRAVO qué productos o suministros necesitas.',
            'rawText.min' => 'Agrega un poco más de detalle para interpretar tu solicitud.',
        ]);

        $this->errorMessage = null;

        $limit = max(1, (int) config('obrava.bravo_quotes.max_prepares_per_hour', 20));
        $key = 'bravo-prepare:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $this->errorMessage = 'Preparaste varias cotizaciones en poco tiempo. Espera un momento e inténtalo de nuevo.';

            return;
        }

        RateLimiter::hit($key, 3600);

        try {
            $draft = $quotes->build($this->rawText);
        } catch (Throwable $exception) {
            report($exception);
            $this->errorMessage = 'No pudimos interpretar la solicitud. Intenta con una lista simple: cantidad + producto.';

            return;
        }

        if ($draft === null || $draft->lines === []) {
            $this->errorMessage = 'No identifiqué productos en el texto. Indica cantidades y nombres, por ejemplo: “20 cascos y 10 pares de guantes”.';

            return;
        }

        $this->lines = array_map(
            static fn (PublicQuoteLine $line): array => $line->toArray(),
            $draft->lines,
        );
        $this->step = 'review';
        $this->searchResults = [];
    }

    public function searchProducts(PublicCatalogResolver $catalog, PublicPrice $price): void
    {
        $this->validate([
            'search' => ['required', 'string', 'min:2', 'max:120'],
        ], [
            'search.required' => 'Escribe un producto, marca o SKU.',
        ]);

        $this->searchResults = $catalog->search($this->search, 8, 10)
            ->map(function (Product $product) use ($catalog, $price): array {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->obrava_sku ?: $product->sku,
                    'unit' => $product->unit ?: 'unidad',
                    'price' => $price->net($product),
                    'available' => $catalog->hasStock($product),
                ];
            })
            ->values()
            ->all();
    }

    public function addProduct(int $productId, BravoQuoteDraftFactory $factory): void
    {
        $product = Product::query()->whereKey($productId)->where('is_active', true)->first();

        if ($product === null) {
            return;
        }

        $line = $factory->lineFromProduct($product, 1);
        $existing = collect($this->lines)->search(
            fn (array $item): bool => ($item['sku'] ?? null) !== null
                && $line['sku'] !== null
                && mb_strtoupper((string) $item['sku']) === mb_strtoupper((string) $line['sku']),
        );

        if ($existing !== false) {
            $this->lines[$existing]['quantity'] = (int) ($this->lines[$existing]['quantity'] ?? 0) + 1;
        } else {
            $this->lines[] = $line;
        }

        $this->search = '';
        $this->searchResults = [];
        $this->errorMessage = null;
    }

    public function removeLine(int $index): void
    {
        if (! isset($this->lines[$index])) {
            return;
        }

        array_splice($this->lines, $index, 1);
    }

    public function continueToContact(): void
    {
        if ($this->lines === []) {
            $this->errorMessage = 'Agrega al menos una línea a la cotización.';

            return;
        }

        $hasErrors = false;

        foreach ($this->lines as $index => $line) {
            $quantity = $line['quantity'] ?? null;

            if (! is_numeric($quantity) || (int) $quantity < 1 || (int) $quantity > 9999) {
                $this->addError("lines.{$index}.quantity", 'Indica una cantidad entre 1 y 9.999.');
                $hasErrors = true;
            }
        }

        if ($hasErrors) {
            $this->errorMessage = 'Revisa las cantidades marcadas antes de continuar.';

            return;
        }

        $this->resetErrorBag();
        $this->errorMessage = null;
        $this->step = 'contact';
    }

    public function send(BravoQuoteService $service, BravoQuoteDraftFactory $factory): void
    {
        if (trim($this->website) !== '') {
            $this->errorMessage = 'No pudimos procesar la solicitud.';

            return;
        }

        $validated = $this->validate([
            'contactName' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'contactEmail' => ['nullable', 'email', 'max:180', 'required_if:channel,email'],
            'contactPhone' => ['nullable', 'string', 'max:30', 'required_if:channel,whatsapp'],
            'channel' => ['required', 'in:email,whatsapp'],
            'consent' => ['accepted'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.description' => ['required', 'string', 'max:500'],
            'lines.*.unit' => ['required', 'string', 'max:40'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'lines.*.unit_price' => ['nullable', 'integer', 'min:0'],
        ], [
            'contactName.required' => 'Indica tu nombre.',
            'contactEmail.required_if' => 'Indica un correo para enviar la cotización.',
            'contactPhone.required_if' => 'Indica un WhatsApp para enviar la cotización.',
            'consent.accepted' => 'Necesitamos tu consentimiento para enviar la cotización y el seguimiento.',
        ]);

        if (BravoQuoteChannel::tryFrom($validated['channel']) === null) {
            $this->errorMessage = 'Selecciona un canal de envío válido.';

            return;
        }

        if ($validated['channel'] === 'whatsapp' && ! Phone::isValid($validated['contactPhone'])) {
            $this->addError('contactPhone', 'Indica un número de WhatsApp válido.');

            return;
        }

        $limit = max(1, (int) config('obrava.bravo_quotes.max_sends_per_hour', 5));
        $key = 'bravo-quote:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $this->errorMessage = 'Enviaste varias cotizaciones en poco tiempo. Espera un momento e inténtalo de nuevo.';

            return;
        }

        $recipient = $validated['channel'] === 'email'
            ? (string) $validated['contactEmail']
            : (string) $validated['contactPhone'];
        $recipientKey = 'bravo-quote-recipient:'.sha1(mb_strtolower(trim($recipient)));

        if (RateLimiter::tooManyAttempts($recipientKey, 3)) {
            $this->errorMessage = 'Ese contacto ya recibió varias cotizaciones en la última hora. Inténtalo más tarde.';

            return;
        }

        RateLimiter::hit($key, 3600);
        RateLimiter::hit($recipientKey, 3600);

        try {
            $draft = $factory->draft($factory->resolveLines($this->lines), $this->rawText);
            $quote = $service->send($draft, [
                'name' => $validated['contactName'],
                'email' => ($validated['contactEmail'] ?? null) ?: null,
                'phone' => ($validated['contactPhone'] ?? null) ?: null,
                'company' => ($validated['company'] ?? null) ?: null,
            ], BravoQuoteChannel::from($validated['channel']));
        } catch (Throwable $exception) {
            report($exception);
            $this->errorMessage = 'No pudimos enviar la cotización. Revisa el correo o WhatsApp e inténtalo de nuevo.';

            return;
        }

        $this->sentToken = $quote->token;
        $this->sentFolio = $quote->folio;
        $this->sentTo = $this->maskContact($quote->channel, $quote->contact_email, $quote->contact_phone);
        $this->step = 'sent';
        $this->errorMessage = null;
    }

    public function startOver(): void
    {
        $this->reset([
            'step', 'rawText', 'lines', 'contactName', 'contactEmail', 'contactPhone',
            'company', 'channel', 'consent', 'search', 'searchResults', 'errorMessage',
            'sentToken', 'sentFolio', 'sentTo', 'website',
        ]);
        $this->step = 'start';
        $this->channel = 'email';
    }

    public function useExample(string $text): void
    {
        $this->rawText = $text;
    }

    public function render(BravoQuoteDraftFactory $factory): View
    {
        return view('livewire.public-bravo-workspace', [
            ...$factory->totals($this->lines),
            'executive' => config('obrava.bravo_quotes.executive'),
        ]);
    }

    private function maskContact(BravoQuoteChannel $channel, ?string $email, ?string $phone): string
    {
        if ($channel === BravoQuoteChannel::Email && $email) {
            [$user, $domain] = array_pad(explode('@', $email, 2), 2, '');

            return mb_substr($user, 0, 2).'***@'.$domain;
        }

        if ($phone) {
            return '••• '.mb_substr($phone, -4);
        }

        return 'tu contacto';
    }
}
