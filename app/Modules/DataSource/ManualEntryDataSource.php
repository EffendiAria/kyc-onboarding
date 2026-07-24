<?php

namespace App\Modules\DataSource;

use App\Workflow\Contracts\WorkflowModule;
use App\Workflow\ModuleActionResult;
use App\Workflow\ModuleManifest;
use App\Workflow\WorkflowContext;
use RuntimeException;

class ManualEntryDataSource implements WorkflowModule
{
    public function manifest(): ModuleManifest
    {
        return new ModuleManifest(
            id: 'datasource-manual-entry',
            version: '1.0.0',
            publishes: ['company.acquisition_started'],
            writes: ['company.profile'],
            label: 'Enter Information Manually',
            description: "For entities not supported by MyInfo Business, failed retrieval, or if you don't have a BizFile on hand.",
        );
    }

    public function handle(string $action, WorkflowContext $context, array $stepConfig = []): ModuleActionResult
    {
        return match ($action) {
            'acquire' => $this->acquire($context),
            default => throw new RuntimeException("datasource-manual-entry does not support action: {$action}"),
        };
    }

    private function acquire(WorkflowContext $context): ModuleActionResult
    {
        $context->set('company.profile', ['source' => 'manual']);

        return ModuleActionResult::completed();
    }
}
