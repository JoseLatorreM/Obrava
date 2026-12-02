<?php

namespace App\Services\Sii;

use Derafu\Kernel\Environment;
use libredte\lib\Core\Application;
use libredte\lib\Core\Package\Billing\BillingPackage;

/**
 * Construye (una sola vez por request) el paquete de facturación de LibreDTE.
 *
 * Centralizar la instancia evita repetir la configuración de directorios en
 * cada servicio y mantiene el mismo estado de caché entre emisión y consulta.
 */
class SiiBilling
{
    private ?BillingPackage $package = null;

    public function package(): BillingPackage
    {
        if ($this->package instanceof BillingPackage) {
            return $this->package;
        }

        $libDir = realpath(Application::LIBRARY_DIR) ?: Application::LIBRARY_DIR;
        $environment = new Environment(
            name: app()->isProduction() ? 'prod' : 'dev',
            debug: (bool) config('app.debug', false),
            directories: [
                'project' => $libDir,
                'cache' => storage_path('framework/cache/libredte'),
                'config' => $libDir.'/config',
                'log' => storage_path('logs'),
                'resources' => $libDir.'/resources',
            ],
        );

        /** @var BillingPackage $billing */
        $billing = Application::getInstance($environment, (bool) config('app.debug', false))
            ->getPackageRegistry()
            ->getBillingPackage();

        return $this->package = $billing;
    }
}
