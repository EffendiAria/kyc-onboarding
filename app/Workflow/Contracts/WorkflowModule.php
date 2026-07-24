<?php

namespace App\Workflow\Contracts;

use App\Workflow\ModuleActionResult;
use App\Workflow\ModuleManifest;
use App\Workflow\WorkflowContext;

/**
 * The entire interface between a capability module and the rest of the
 * platform. A module never exposes anything beyond this — the orchestrator
 * only ever calls handle(), never a module-specific method.
 */
interface WorkflowModule
{
    public function manifest(): ModuleManifest;

    /**
     * @param  array<string, mixed>  $stepConfig  The workflow step's own config
     *   (e.g. which named template to use) — whatever that action needs beyond
     *   the shared context. Engine-reserved keys (id/module/action/condition/
     *   on_complete) are not stripped, so modules should only read what they
     *   declared they need.
     *
     * Return ModuleActionResult::completed() if the action finished within
     * this call (e.g. document assembly). Return ::pending() if completion
     * depends on something external arriving later (e.g. the user signing
     * via Singpass Sign and a callback landing on a separate request) — the
     * step's on_complete chain only fires once WorkflowEngine::completeStep()
     * is called explicitly from wherever that later arrival is handled.
     */
    public function handle(string $action, WorkflowContext $context, array $stepConfig = []): ModuleActionResult;
}
