<?php

namespace App\Modules\DataSource;

use App\Workflow\Contracts\WorkflowModule;
use App\Workflow\ModuleActionResult;
use App\Workflow\ModuleManifest;
use App\Workflow\WorkflowContext;
use RuntimeException;

/**
 * Marks the profile as BizFile-sourced. Actual PDF extraction/pre-fill is
 * not yet implemented — the applicant completes the fields manually on the
 * following Business Information step either way, same as today.
 */
class BizFileUploadDataSource implements WorkflowModule
{
    public function manifest(): ModuleManifest
    {
        return new ModuleManifest(
            id: 'datasource-bizfile-upload',
            version: '1.0.0',
            publishes: ['company.acquisition_started'],
            writes: ['company.profile'],
            label: 'Upload ACRA BizFile Business Profile',
            description: 'Extract and pre-fill your business details from an uploaded BizFile.',
        );
    }

    public function handle(string $action, WorkflowContext $context, array $stepConfig = []): ModuleActionResult
    {
        return match ($action) {
            'acquire' => $this->acquire($context),
            default => throw new RuntimeException("datasource-bizfile-upload does not support action: {$action}"),
        };
    }

    private function acquire(WorkflowContext $context): ModuleActionResult
    {
        $context->set('company.profile', ['source' => 'bizfile']);

        return ModuleActionResult::completed();
    }
}
