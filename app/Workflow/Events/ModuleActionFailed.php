<?php

namespace App\Workflow\Events;

use App\Models\OnboardingCase;
use Throwable;

class ModuleActionFailed
{
    public function __construct(
        public readonly OnboardingCase $case,
        public readonly string $workflow,
        public readonly string $stepId,
        public readonly string $moduleId,
        public readonly string $action,
        public readonly Throwable $error,
    ) {
    }
}
