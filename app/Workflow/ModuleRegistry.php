<?php

namespace App\Workflow;

use App\Workflow\Contracts\WorkflowModule;
use RuntimeException;

/**
 * What's actually enabled for this deployment — the tenant-activation
 * concept, simplified to a single-tenant config list for now (see
 * config/workflows.php's enabled_modules). A workflow step referencing a
 * module not registered here fails loudly and immediately, not silently.
 */
class ModuleRegistry
{
    /** @var array<string, WorkflowModule> */
    private array $modules = [];

    public function register(WorkflowModule $module): void
    {
        $this->modules[$module->manifest()->id] = $module;
    }

    public function get(string $id): WorkflowModule
    {
        return $this->modules[$id]
            ?? throw new RuntimeException("Module not registered or not enabled for this deployment: {$id}");
    }

    public function has(string $id): bool
    {
        return isset($this->modules[$id]);
    }

    /** @return WorkflowModule[] */
    public function all(): array
    {
        return $this->modules;
    }
}
