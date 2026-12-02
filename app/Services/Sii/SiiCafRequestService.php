<?php

namespace App\Services\Sii;

use App\Models\SiiCaf;
use App\Models\SiiEmitter;
use App\Services\AuditLogger;
use App\Services\Sii\Caf\SiiCafDebugLog;
use App\Services\Sii\Caf\SiiCafRequestResult;
use App\Services\Sii\Caf\SiiCafSolicitor;
use App\Services\Sii\Caf\SiiPortalHttpClient;
use App\Services\Sii\Caf\SiiPortalSessionStore;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Coordina la solicitud de folios CAF directo al SII.
 *
 * Regla comercial: no se pide un rango nuevo mientras el anterior tenga más de
 * un folio disponible. Pedir folios de más hace que el SII racione o bloquee
 * el timbraje, así que la solicitud se permite solo cuando quedan 1 o 0.
 */
final class SiiCafRequestService
{
    public const REQUESTABLE_TYPES = [33, 34, 52, 56, 61];

    private const TYPE_LABELS = [
        33 => '33 · Factura Electrónica',
        34 => '34 · Factura Exenta',
        52 => '52 · Guía de Despacho',
        56 => '56 · Nota de Débito',
        61 => '61 · Nota de Crédito',
    ];

    public function __construct(
        private readonly SiiEmitterService $emitters,
        private readonly SiiCafService $cafs,
        private readonly AuditLogger $audit,
        private readonly SiiPortalSessionStore $sessions,
    ) {}

    /**
     * @return array<int, array{type: int, label: string, remaining: int, can_request: bool, message: string}>
     */
    public function status(SiiEmitter $emitter): array
    {
        $status = [];

        foreach (self::REQUESTABLE_TYPES as $dteType) {
            $remaining = $this->remaining($emitter, $dteType);

            $status[$dteType] = [
                'type' => $dteType,
                'label' => self::label($dteType),
                'remaining' => $remaining,
                'can_request' => $remaining <= 1,
                'message' => $this->statusMessage($remaining),
            ];
        }

        return $status;
    }

    public function request(int $dteType, int $quantity, ?int $actorId = null): SiiCaf
    {
        $this->assertDteType($dteType);
        $this->assertQuantity($quantity);

        $emitter = $this->emitters->activeEmitter();
        $this->assertEmitterReady($emitter);

        $this->assertCanRequest($emitter, $dteType);

        $lock = Cache::lock("sii-caf-request:{$emitter->id}", 600);

        if (! $lock->get()) {
            throw new DomainException('Ya hay una solicitud de CAF en curso para este emisor. Espera a que termine.');
        }

        try {
            // Se revalida dentro del lock: otra solicitud pudo haber registrado
            // un CAF nuevo mientras esta esperaba.
            $this->assertCanRequest($emitter, $dteType);

            @set_time_limit(max(60, (int) config('sii.caf_request.max_execution_seconds', 240)));
            $this->throttle();

            return $this->execute($emitter, $dteType, $quantity, $actorId);
        } finally {
            $lock->release();
        }
    }

    private function execute(SiiEmitter $emitter, int $dteType, int $quantity, ?int $actorId): SiiCaf
    {
        $certificate = $this->emitters->loadCertificate($emitter);
        $fingerprint = $this->sessions->fingerprint($certificate);

        try {
            $client = new SiiPortalHttpClient(
                environment: (string) $emitter->environment,
                certificate: $certificate,
                requestTimeout: (int) config('sii.caf_request.request_timeout', 30),
                connectTimeout: (int) config('sii.caf_request.connect_timeout', 15),
            );
        } catch (Throwable $exception) {
            throw new DomainException(
                'No se pudo preparar el certificado para conectar con el SII: '.$exception->getMessage()
            );
        }

        $cookies = $this->sessions->load((string) $emitter->environment, $fingerprint);

        if ($cookies !== null) {
            $client->setCookieJar($cookies);
        }

        $debug = new SiiCafDebugLog((string) $emitter->environment, (string) $emitter->rut_emisor, $dteType);
        $solicitor = new SiiCafSolicitor($client, $debug, (string) $emitter->environment);

        $result = $solicitor->request((string) $emitter->rut_emisor, $dteType, $quantity);

        $this->persistSession((string) $emitter->environment, $fingerprint, $client->cookieJar(), $result);

        if (! $result->success) {
            $this->audit->log(
                eventType: 'sii.caf_request_failed',
                auditable: $emitter,
                after: [
                    'environment' => $emitter->environment,
                    'dte_type' => $dteType,
                    'requested' => $quantity,
                    'error_code' => $result->errorCode,
                    'error' => $result->error,
                    'debug_path' => $debug->directory(),
                ],
                actorId: $actorId,
            );

            throw new DomainException($this->failureMessage($result));
        }

        try {
            $caf = $this->cafs->registerCafXml((string) $result->xml, (string) $emitter->environment, $actorId);
        } catch (Throwable $exception) {
            $this->audit->log(
                eventType: 'sii.caf_request_registration_failed',
                auditable: $emitter,
                after: [
                    'environment' => $emitter->environment,
                    'dte_type' => $dteType,
                    'requested' => $quantity,
                    'folio_desde' => $result->folioDesde,
                    'folio_hasta' => $result->folioHasta,
                    'error' => $exception->getMessage(),
                    'debug_path' => $debug->directory(),
                ],
                actorId: $actorId,
            );

            throw new DomainException(
                'El SII entregó el CAF, pero no se pudo registrar: '.$exception->getMessage().
                ' El XML quedó en '.$debug->directory().' para cargarlo manualmente.'
            );
        }

        $this->audit->log(
            eventType: 'sii.caf_requested',
            auditable: $caf,
            after: [
                'environment' => $emitter->environment,
                'dte_type' => $dteType,
                'requested' => $quantity,
                'folio_desde' => $caf->folio_desde,
                'folio_hasta' => $caf->folio_hasta,
                'debug_path' => $debug->directory(),
            ],
            actorId: $actorId,
        );

        return $caf->fresh();
    }

    private function assertCanRequest(SiiEmitter $emitter, int $dteType): void
    {
        $remaining = $this->remaining($emitter, $dteType);

        if ($remaining > 1) {
            throw new DomainException(
                "Todavía quedan {$remaining} folios del tipo ".self::label($dteType).
                '. Para evitar errores del SII, solicita un CAF nuevo solo cuando quede 1 folio o ninguno.'
            );
        }
    }

    private function remaining(SiiEmitter $emitter, int $dteType): int
    {
        $rut = $this->emitters->normalizeRut((string) $emitter->rut_emisor);

        return (int) SiiCaf::query()
            ->where('environment', $emitter->environment)
            ->where('dte_type', $dteType)
            ->where('rut_emisor', $rut)
            ->where('is_active', true)
            ->whereColumn('next_folio', '<=', 'folio_hasta')
            ->where(static function ($query): void {
                $query->whereNull('expires_date')
                    ->orWhereDate('expires_date', '>=', now()->toDateString());
            })
            ->get()
            ->sum(static fn (SiiCaf $caf): int => $caf->remainingFolios());
    }

    private function persistSession(
        string $environment,
        string $fingerprint,
        string $cookieJar,
        SiiCafRequestResult $result,
    ): void {
        if (in_array($result->errorCode, ['SESSION_EXPIRED', 'SESSION_LIMIT', 'SSL_ERROR', 'SSL_CERT_CHAIN'], true)) {
            $this->sessions->clear($environment, $fingerprint);

            return;
        }

        $this->sessions->save($environment, $fingerprint, $cookieJar);
    }

    private function failureMessage(SiiCafRequestResult $result): string
    {
        $message = (string) ($result->error ?? 'El SII no entregó el CAF.');

        return match ($result->errorCode) {
            'SSL_CERT_CHAIN' => 'El SII rechazó la cadena del certificado. Vuelve a cargar el .pfx completo, incluyendo los certificados intermedios.',
            'SSL_CERT_EXPIRED' => 'El certificado digital está vencido. Renuévalo antes de solicitar folios.',
            'SSL_ERROR' => 'El SII rechazó la conexión TLS con el certificado. Verifica que el .pfx esté vigente y completo. Detalle: '.$message,
            'NETWORK_ERROR' => 'No fue posible conectar con el SII. Revisa la conexión del servidor e inténtalo nuevamente. Detalle: '.$message,
            default => $message,
        };
    }

    private function assertDteType(int $dteType): void
    {
        if (! in_array($dteType, self::REQUESTABLE_TYPES, true)) {
            throw new DomainException('El tipo de documento seleccionado no permite solicitar folios al SII.');
        }
    }

    private function assertQuantity(int $quantity): void
    {
        $maximum = max(1, (int) config('sii.caf_request.max_folios', 200));

        if ($quantity < 1 || $quantity > $maximum) {
            throw new DomainException("La cantidad de folios debe estar entre 1 y {$maximum}.");
        }
    }

    private function assertEmitterReady(SiiEmitter $emitter): void
    {
        if (trim((string) $emitter->rut_emisor) === '') {
            throw new DomainException('Falta el RUT del emisor. Completa los datos legales antes de solicitar folios.');
        }

        if (! in_array($emitter->environment, ['certificacion', 'produccion'], true)) {
            throw new DomainException('El ambiente SII del emisor no es válido. Selecciona Certificación o Producción y guarda la configuración.');
        }

        if (! $emitter->hasValidCertificate()) {
            throw new DomainException('No hay un certificado digital vigente cargado. Súbelo en esta misma página antes de solicitar folios.');
        }
    }

    private function throttle(): void
    {
        $now = (int) floor(microtime(true) * 1000);
        $last = (int) Cache::get('sii:caf:last-request-ms', 0);
        $wait = 1100 - ($now - $last);

        if ($last > 0 && $wait > 0 && $wait <= 1100) {
            usleep($wait * 1000);
        }

        Cache::put('sii:caf:last-request-ms', (int) floor(microtime(true) * 1000), 300);
    }

    private function statusMessage(int $remaining): string
    {
        if ($remaining > 1) {
            return "Quedan {$remaining} folios. Podrás solicitar un CAF nuevo cuando quede 1.";
        }

        if ($remaining === 1) {
            return 'Queda 1 folio. Ya puedes solicitar el siguiente CAF.';
        }

        return 'No quedan folios disponibles. Solicita un CAF ahora.';
    }

    public static function label(int $dteType): string
    {
        return self::TYPE_LABELS[$dteType] ?? "DTE {$dteType}";
    }
}
