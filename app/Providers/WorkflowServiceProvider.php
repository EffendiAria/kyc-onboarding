<?php

namespace App\Providers;

use App\Modules\DataSource\BizFileUploadDataSource;
use App\Modules\DataSource\ManualEntryDataSource;
use App\Modules\DataSource\MyInfoBusinessDataSource;
use App\Modules\DocumentAssembly\DocumentAssemblyModule;
use App\Modules\ESignature\Contracts\SignClient;
use App\Modules\ESignature\ESignatureModule;
use App\Modules\ESignature\StubSignClient;
use App\Workflow\ModuleRegistry;
use Illuminate\Support\ServiceProvider;

class WorkflowServiceProvider extends ServiceProvider
{
    /**
     * Map of module id => concrete class, gated by config('workflows.enabled_modules').
     * Adding a new capability module to the platform means adding one line
     * here (and its own manifest/handle implementation) — the workflow
     * definitions and other modules never change.
     *
     * @var array<string, class-string<\App\Workflow\Contracts\WorkflowModule>>
     */
    private array $availableModules = [
        'document-assembly' => DocumentAssemblyModule::class,
        'e-signature' => ESignatureModule::class,
        'datasource-myinfo-business' => MyInfoBusinessDataSource::class,
        'datasource-bizfile-upload' => BizFileUploadDataSource::class,
        'datasource-manual-entry' => ManualEntryDataSource::class,
    ];

    public function register(): void
    {
        // Swap for a real Singpass Sign V3 client once this app has its own
        // client_id + EC signing key + hosted JWKS registered with NDI.
        $this->app->bind(SignClient::class, StubSignClient::class);

        $this->app->singleton(ModuleRegistry::class, function () {
            $registry = new ModuleRegistry;

            foreach (config('workflows.enabled_modules', []) as $moduleId) {
                if (! isset($this->availableModules[$moduleId])) {
                    continue;
                }

                $registry->register($this->app->make($this->availableModules[$moduleId]));
            }

            return $registry;
        });
    }
}
