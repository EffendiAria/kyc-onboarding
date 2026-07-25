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
    /*
    |--------------------------------------------------------------------------
    | Document freshness policies
    |--------------------------------------------------------------------------
    |
    | How old a source document is allowed to be before a data-source module
    | rejects it — a workflow-level policy decision, not something a module
    | (e.g. BizFileUploadDataSource) hardcodes, since different consumers
    | of the same document type can have different limits. `require_date`
    | controls whether a document whose date couldn't be parsed at all is
    | rejected outright or allowed through (recorded as 'unknown' rather
    | than validated) — false here so a specimen/placeholder-dated document
    | can still be used to exercise the rest of the flow.
    |
    */
    'document_freshness' => [
        'acra_business_profile' => [
            'max_age_days' => 30,
            'require_date' => false,
        ],
    ],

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
