<?php

namespace App\Services\Sii;

use App\Models\SiiEmitter;
use App\Services\AuditLogger;
use Derafu\Certificate\Contract\CertificateInterface;
use Derafu\Certificate\Service\CertificateLoader;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use libredte\lib\Core\Package\Billing\Component\Integration\Enum\SiiEnvironment;

/**
 * Administra al contribuyente emisor: datos legales, certificado digital y
 * resolución vigente para el ambiente activo.
 */
class SiiEmitterService
{
    private const MAX_CERTIFICATE_BYTES = 5 * 1024 * 1024;

    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function activeEmitter(): SiiEmitter
    {
        $emitter = SiiEmitter::where('is_active', true)->latest('id')->first();
        if ($emitter) {
            return $emitter;
        }

        $configuredRut = trim((string) config('sii.emitter.rut', ''));

        return SiiEmitter::create([
            'environment' => (string) config('sii.environment', 'certificacion'),
            'rut_emisor' => $this->normalizeRut($configuredRut),
            'razon_social' => mb_substr((string) config('sii.emitter.razon_social', 'OBRAVA SPA'), 0, 120),
            'giro' => mb_substr((string) config('sii.emitter.giro', 'COMERCIALIZACION DE INSUMOS INDUSTRIALES'), 0, 80),
            'acteco' => (int) config('sii.emitter.acteco', 466302),
            'direccion_origen' => mb_substr((string) config('sii.emitter.direccion', 'Santiago'), 0, 70),
            'comuna_origen' => mb_substr((string) config('sii.emitter.comuna', 'Santiago'), 0, 40),
            'ciudad_origen' => mb_substr((string) config('sii.emitter.ciudad', 'Santiago'), 0, 40),
            'resolucion_fecha' => (string) (config('sii.emitter.resolucion_fecha') ?: '2026-01-01'),
            'resolucion_numero' => (int) config('sii.emitter.resolucion_numero', 0),
            'auto_issue_on_payment' => (bool) config('sii.auto_issue_on_payment', false),
            'auto_send_to_sii' => (bool) config('sii.auto_send_to_sii', false),
            'is_active' => true,
        ]);
    }

    /**
     * Valida un PKCS#12, extrae los datos del titular y lo guarda cifrado en
     * disco privado fuera de public/.
     */
    public function uploadCertificate(SiiEmitter $emitter, string $pfxBinary, string $password): SiiEmitter
    {
        $this->assertCertificateFile($pfxBinary, $password);

        $loader = new CertificateLoader;
        $certificate = $loader->loadFromData($pfxBinary, $password);

        if (! $certificate->isActive()) {
            throw new DomainException('El certificado digital ingresado está vencido o aún no entra en vigencia.');
        }

        $privatePath = 'sii/certs/firma_emisor_'.$emitter->id.'_'.time().'.pfx';
        Storage::disk('local')->put($privatePath, $pfxBinary);

        if ($emitter->cert_private_path && Storage::disk('local')->exists($emitter->cert_private_path)) {
            Storage::disk('local')->delete($emitter->cert_private_path);
        }

        $holderRut = null;
        try {
            $holderRut = $certificate->getId();
        } catch (\Throwable) {
        }

        $holderName = $certificate->getNames()[0] ?? null;

        $emitter->update([
            'cert_private_path' => $privatePath,
            'cert_password_encrypted' => $password,
            'cert_rut_titular' => $holderRut,
            'cert_subject_name' => $holderName ? mb_substr((string) $holderName, 0, 160) : null,
            'cert_expires_at' => Carbon::parse($certificate->getTo())->toDateString(),
        ]);

        $this->audit->log(
            eventType: 'sii.certificate_uploaded',
            auditable: $emitter,
            after: [
                'cert_rut_titular' => $emitter->cert_rut_titular,
                'cert_expires_at' => $emitter->cert_expires_at?->toDateString(),
            ],
            actorId: auth()->id(),
        );

        return $emitter->fresh();
    }

    public function loadCertificate(SiiEmitter $emitter): CertificateInterface
    {
        if (! $emitter->cert_private_path || ! $emitter->cert_password_encrypted) {
            throw new DomainException('No se ha cargado el Certificado Digital (.pfx) del representante legal en Configuración SII.');
        }

        if (! Storage::disk('local')->exists($emitter->cert_private_path)) {
            throw new DomainException('No se encontró el archivo privado del Certificado Digital (.pfx) en el servidor.');
        }

        $pfxData = (string) Storage::disk('local')->get($emitter->cert_private_path);
        $certificate = (new CertificateLoader)->loadFromData($pfxData, (string) $emitter->cert_password_encrypted);

        if (! $certificate->isActive()) {
            throw new DomainException('El Certificado Digital (.pfx) se encuentra expirado. Renuévalo antes de emitir.');
        }

        return $certificate;
    }

    /**
     * Verifica que el emisor pueda emitir en su ambiente antes de tocar folios.
     */
    public function assertReady(SiiEmitter $emitter): void
    {
        $missing = array_filter([
            'RUT emisor' => $emitter->rut_emisor,
            'razón social' => $emitter->razon_social,
            'giro' => $emitter->giro,
            'dirección' => $emitter->direccion_origen,
            'comuna' => $emitter->comuna_origen,
        ], static fn (?string $value): bool => trim((string) $value) === '');

        if ($missing !== []) {
            throw new DomainException('Faltan datos legales del emisor SII: '.implode(', ', array_keys($missing)).'.');
        }

        if (! $emitter->hasValidCertificate()) {
            throw new DomainException('El Certificado Digital del emisor no está cargado o está vencido.');
        }

        $this->resolucion($emitter);
    }

    /**
     * Entrega la fecha y el número de resolución que exige la carátula.
     *
     * En certificación el SII asigna NroResol = 0 y la fecha de postulación.
     * En producción se exige la resolución real de la empresa.
     *
     * @return array{0: string, 1: int}
     */
    public function resolucion(SiiEmitter $emitter): array
    {
        if (! $emitter->resolucion_fecha) {
            throw new DomainException('Falta la fecha de resolución SII del emisor.');
        }

        $fecha = $emitter->resolucion_fecha->format('Y-m-d');

        if ($emitter->environment === 'produccion') {
            if ((int) $emitter->resolucion_numero <= 0) {
                throw new DomainException('En producción la resolución SII debe tener un número mayor a 0.');
            }

            return [$fecha, (int) $emitter->resolucion_numero];
        }

        return [$fecha, 0];
    }

    public function environment(SiiEmitter $emitter): SiiEnvironment
    {
        return $emitter->environment === 'produccion'
            ? SiiEnvironment::PRODUCTION
            : SiiEnvironment::STAGING;
    }

    public function normalizeRut(string $rut): string
    {
        $clean = strtoupper(preg_replace('/[^0-9K]/i', '', $rut) ?: '');
        if (strlen($clean) < 2) {
            return $rut;
        }

        return substr($clean, 0, -1).'-'.substr($clean, -1);
    }

    private function assertCertificateFile(string $pfxBinary, string $password): void
    {
        if (trim($pfxBinary) === '') {
            throw new DomainException('El archivo del Certificado Digital está vacío.');
        }

        if (strlen($pfxBinary) > self::MAX_CERTIFICATE_BYTES) {
            throw new DomainException('El Certificado Digital supera el máximo permitido de 5 MB.');
        }

        if (trim($password) === '') {
            throw new DomainException('Debes ingresar la contraseña del Certificado Digital.');
        }
    }
}
