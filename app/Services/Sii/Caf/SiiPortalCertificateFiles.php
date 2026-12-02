<?php

namespace App\Services\Sii\Caf;

use Derafu\Certificate\Contract\CertificateInterface;
use Illuminate\Support\Facades\Storage;

/**
 * Materializa el certificado del emisor en archivos PEM temporales para cURL.
 *
 * El portal SII exige autenticación mutua con la cadena completa. Los archivos
 * se crean con permisos 0600 y se eliminan al terminar la solicitud.
 */
final class SiiPortalCertificateFiles
{
    private string $directory;

    private string $certificatePath;

    private string $privateKeyPath;

    public function __construct(CertificateInterface $certificate)
    {
        $this->directory = (string) Storage::disk('local')->path('sii/tmp');
        Storage::disk('local')->makeDirectory('sii/tmp');

        $suffix = bin2hex(random_bytes(8));
        $this->certificatePath = $this->directory."/caf-{$suffix}-cert.pem";
        $this->privateKeyPath = $this->directory."/caf-{$suffix}-key.pem";

        file_put_contents($this->certificatePath, $certificate->getCertificateBundle());
        file_put_contents($this->privateKeyPath, $certificate->getPrivateKey());

        @chmod($this->certificatePath, 0600);
        @chmod($this->privateKeyPath, 0600);
    }

    public function certificatePath(): string
    {
        return $this->certificatePath;
    }

    public function privateKeyPath(): string
    {
        return $this->privateKeyPath;
    }

    public function cleanup(): void
    {
        foreach ([$this->certificatePath, $this->privateKeyPath] as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    public function cleanupOldFiles(): void
    {
        foreach (glob($this->directory.'/caf-*.pem') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < time() - 3600) {
                @unlink($file);
            }
        }
    }
}
