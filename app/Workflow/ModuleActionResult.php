<?php

namespace App\Workflow;

/**
 * What a module hands back from handle(). Most actions (document assembly,
 * a synchronous API call) finish within the same request — completed().
 * Some actions (Singpass Sign: the browser leaves for Singpass's own portal
 * and a callback arrives on a later, separate request) can only start here
 * — pending(). The engine only advances on_complete for a completed() step;
 * a pending() step is finished later via WorkflowEngine::completeStep(),
 * called from wherever that external callback lands.
 */
final class ModuleActionResult
{
    private function __construct(
        public readonly bool $completed,
        public readonly array $data = [],
    ) {
    }

    public static function completed(array $data = []): self
    {
        return new self(true, $data);
    }

    public static function pending(array $data = []): self
    {
        return new self(false, $data);
    }
}
