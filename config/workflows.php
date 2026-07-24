<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enabled modules
    |--------------------------------------------------------------------------
    |
    | The capability-catalog concept, simplified to one config list for a
    | single-tenant deployment. A workflow step referencing a module not
    | listed here fails loudly (ModuleRegistry::get()) rather than silently.
    | Per-tenant activation (a DB-backed table) is the natural next step
    | once there's more than one tenant to isolate.
    |
    */
    'enabled_modules' => [
        'document-assembly',
        'e-signature',
        'datasource-myinfo-business',
        'datasource-bizfile-upload',
        'datasource-manual-entry',
    ],

    /*
    |--------------------------------------------------------------------------
    | Workflow definitions
    |--------------------------------------------------------------------------
    |
    | Each workflow is a named sequence of steps. Adding a step, changing
    | its order, or wiring in a new business flow entirely is a change
    | here — never a new orchestrator class.
    |
    */
    'workflows' => [
        // The applicant's Source Selection page renders whatever this list
        // resolves to (via WorkflowEngine::selectableOptions) — adding a
        // 4th data source is a module + one step here, no view change.
        'company-data-acquisition' => [
            'steps' => [
                ['id' => 'via-singpass-myinfo', 'module' => 'datasource-myinfo-business', 'action' => 'acquire'],
                ['id' => 'via-bizfile-upload', 'module' => 'datasource-bizfile-upload', 'action' => 'acquire'],
                ['id' => 'via-manual-entry', 'module' => 'datasource-manual-entry', 'action' => 'acquire'],
            ],
        ],

        'corporate-onboarding' => [
            'steps' => [
                [
                    'id' => 'appointment',
                    'module' => 'document-assembly',
                    'action' => 'generate_document',
                    'template' => 'appointment-letter-v3',
                    'condition' => "compliance.status == 'approved'",
                ],
                [
                    'id' => 'signature',
                    'module' => 'e-signature',
                    'action' => 'sign_document',
                    'sign_location' => ['x' => 50, 'y' => 700, 'page' => 1],
                ],
            ],
        ],
    ],
];
