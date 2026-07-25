<?php

namespace App\Workflow;

use App\Models\OnboardingCase;
use App\Workflow\Events\ModuleActionCompleted;
use App\Workflow\Events\ModuleActionFailed;
use RuntimeException;
use Throwable;

/**
 * Interprets a workflow definition (config/workflows.php) rather than
 * containing sequencing logic itself. This is what replaces a hardcoded
 * per-flow orchestrator class: adding a step, or an entirely new business
 * flow, is a config change here, not a new PHP class.
 */
class WorkflowEngine
{
    public function __construct(private readonly ModuleRegistry $registry)
    {
    }

    /**
     * Starts (and, for synchronous modules, finishes) a step. If the module
     * reports the action is still pending (e.g. waiting on the applicant to
     * sign via their Singpass app), the on_complete chain does NOT fire here
     * — something else must call completeStep() later, once the real
     * completion signal (a webhook, in Singpass Sign's case) arrives.
     *
     * Returns null if the step's condition wasn't met (nothing ran), so a
     * caller that needs data back out of a pending step (e.g. a redirect
     * URL) can inspect $result->data.
     *
     * @param  array<string, mixed>  $input  Request-specific data a module
     *   needs beyond the shared context (e.g. an uploaded file) — the
     *   per-request counterpart to the step's static config. Most modules
     *   ignore this; a caller with nothing to pass omits it.
     */
    public function runStep(OnboardingCase $case, string $workflowName, string $stepId, array $input = []): ?ModuleActionResult
    {
        $step = $this->findStep($workflowName, $stepId);
        $context = new WorkflowContext($case);

        if (! ConditionEvaluator::evaluate($step['condition'] ?? null, $context)) {
            return null;
        }

        $module = $this->registry->get($step['module']);

        try {
            $result = $module->handle($step['action'], $context, $step + ['_workflow' => $workflowName, '_input' => $input]);
        } catch (Throwable $e) {
            event(new ModuleActionFailed($case, $workflowName, $stepId, $step['module'], $step['action'], $e));

            throw $e;
        }

        if (! $result->completed) {
            return $result;
        }

        $this->completeStep($case, $workflowName, $stepId);

        return $result;
    }

    /**
     * Called from wherever a pending step's real completion signal lands
     * (a webhook receiver, typically) — fires the completion event and
     * chains on_complete, exactly as runStep() would have if the module had
     * finished synchronously.
     */
    public function completeStep(OnboardingCase $case, string $workflowName, string $stepId): void
    {
        $step = $this->findStep($workflowName, $stepId);

        event(new ModuleActionCompleted($case, $workflowName, $stepId, $step['module'], $step['action']));

        if (! empty($step['on_complete'])) {
            $this->runStep($case, $workflowName, $step['on_complete']);
        }
    }

    /**
     * The steps of a workflow, resolved against the module registry, as
     * user-facing options — e.g. for a Source Selection-style page that
     * must not hardcode which choices exist. A step whose module isn't
     * enabled for this deployment is silently omitted, not shown broken.
     *
     * @return array<int, array{step_id: string, label: string, description: ?string}>
     */
    public function selectableOptions(string $workflowName): array
    {
        $definition = config("workflows.workflows.{$workflowName}");

        if ($definition === null) {
            throw new RuntimeException("Workflow not defined: {$workflowName}");
        }

        $options = [];

        foreach ($definition['steps'] as $step) {
            if (! $this->registry->has($step['module'])) {
                continue;
            }

            $manifest = $this->registry->get($step['module'])->manifest();

            if ($manifest->label === null) {
                continue;
            }

            $options[] = [
                'step_id' => $step['id'],
                'label' => $manifest->label,
                'description' => $manifest->description,
            ];
        }

        return $options;
    }

    private function findStep(string $workflowName, string $stepId): array
    {
        $definition = config("workflows.workflows.{$workflowName}");

        if ($definition === null) {
            throw new RuntimeException("Workflow not defined: {$workflowName}");
        }

        $step = collect($definition['steps'])->firstWhere('id', $stepId);

        if ($step === null) {
            throw new RuntimeException("Step not found in workflow '{$workflowName}': {$stepId}");
        }

        return $step;
    }
}
