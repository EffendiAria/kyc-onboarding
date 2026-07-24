<?php

namespace App\Workflow;

/**
 * What a capability module declares about itself. This is the entire
 * surface the rest of the platform is allowed to know about a module — if
 * something isn't expressible here, it doesn't belong in a module.
 */
final class ModuleManifest
{
    /**
     * @param  string[]  $publishes  Events this module may emit.
     * @param  string[]  $subscribes  Events this module reacts to (informational — actual wiring is via workflow definitions, not auto-subscription, to keep the orchestrator the single source of sequencing).
     * @param  string[]  $reads  Data-dictionary paths this module needs.
     * @param  string[]  $writes  Data-dictionary paths this module produces.
     * @param  string[]  $config  Admin-settable config keys this module needs.
     * @param  ?string  $label  User-facing name, for modules a person picks between (e.g.
     *   a data-source choice on a Source Selection-style page). Null for modules
     *   never presented as a pickable option.
     * @param  ?string  $description  One-line explanation shown alongside $label.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $version,
        public readonly array $publishes = [],
        public readonly array $subscribes = [],
        public readonly array $reads = [],
        public readonly array $writes = [],
        public readonly array $config = [],
        public readonly ?string $label = null,
        public readonly ?string $description = null,
    ) {
    }
}
