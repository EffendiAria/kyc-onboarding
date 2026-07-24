<?php

namespace App\Modules\DataSource;

use App\Services\Onboarding\Singpass\MyInfoBusinessAuthenticator;
use App\Workflow\Contracts\WorkflowModule;
use App\Workflow\ModuleActionResult;
use App\Workflow\ModuleManifest;
use App\Workflow\WorkflowContext;
use RuntimeException;

/**
 * The "select Singpass, it initiates the module, Singpass has the data,
 * it gets stored, another module picks it up" case, made concrete: this
 * module only ever starts the acquisition (redirects to Singpass) —
 * completion, and the actual company.profile write, happens later in
 * SourceSelectionController::callback() once Singpass's response arrives,
 * which then calls WorkflowEngine::completeStep() for this step.
 */
class MyInfoBusinessDataSource implements WorkflowModule
{
    public function __construct(private readonly MyInfoBusinessAuthenticator $authenticator)
    {
    }

    public function manifest(): ModuleManifest
    {
        return new ModuleManifest(
            id: 'datasource-myinfo-business',
            version: '1.0.0',
            publishes: ['company.acquisition_started'],
            writes: ['company.profile'],
            config: ['singpass'],
            label: 'Retrieve with Singpass / MyInfo Business',
            description: 'Recommended — automatically retrieves your company profile from ACRA via Singpass.',
        );
    }

    public function handle(string $action, WorkflowContext $context, array $stepConfig = []): ModuleActionResult
    {
        return match ($action) {
            'acquire' => $this->acquire($context),
            default => throw new RuntimeException("datasource-myinfo-business does not support action: {$action}"),
        };
    }

    private function acquire(WorkflowContext $context): ModuleActionResult
    {
        $authorizationUrl = $this->authenticator->initiate($context->case);

        return ModuleActionResult::pending(['authorization_url' => $authorizationUrl]);
    }
}
