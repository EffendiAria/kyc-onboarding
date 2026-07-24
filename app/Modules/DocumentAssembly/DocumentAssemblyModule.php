<?php

namespace App\Modules\DocumentAssembly;

use App\Workflow\Contracts\WorkflowModule;
use App\Workflow\ModuleActionResult;
use App\Workflow\ModuleManifest;
use App\Workflow\WorkflowContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Renders a named, configurable document template against the data
 * dictionary. "Named" is the point: config/document-templates.php maps a
 * template name (e.g. appointment-letter-v3) to a Blade view and a
 * field-name -> dictionary-path mapping, so a different client's document
 * wording, or an entirely different document type, is a new template
 * config entry — never a code change to this module.
 *
 * Deliberately scoped to assembly only: merge data into a template, produce
 * a file. It has no notion of a contract's lifecycle, status, versioning,
 * or clause library — a contract is a set of records that may or may not
 * have a PDF behind it at all. A future, broader contract-management
 * capability would own that state and could call into this module to
 * produce the document, not the other way around.
 */
class DocumentAssemblyModule implements WorkflowModule
{
    public function manifest(): ModuleManifest
    {
        return new ModuleManifest(
            id: 'document-assembly',
            version: '1.0.0',
            publishes: ['document.generated'],
            reads: [
                'company.legal_name',
                'company.registration_number',
                'company.registered_address',
                'applicant.full_name',
                'applicant.capacity',
                'engagement.appointment_date',
                'case.reference_number',
            ],
            writes: ['engagement.appointment_letter_path'],
            config: ['document-templates'],
        );
    }

    public function handle(string $action, WorkflowContext $context, array $stepConfig = []): ModuleActionResult
    {
        return match ($action) {
            'generate_document' => $this->generateDocument($context, $stepConfig),
            default => throw new RuntimeException("document-assembly does not support action: {$action}"),
        };
    }

    private function generateDocument(WorkflowContext $context, array $stepConfig): ModuleActionResult
    {
        $templateName = $stepConfig['template']
            ?? throw new RuntimeException('generate_document requires a "template" value in the workflow step config');

        $template = config("document-templates.{$templateName}")
            ?? throw new RuntimeException("Unknown document template: {$templateName}");

        $fields = [];
        foreach ($template['fields'] as $fieldName => $dictionaryPath) {
            $fields[$fieldName] = $context->get($dictionaryPath);
        }

        $pdf = Pdf::loadView($template['view'], $fields);

        $path = 'appointment-letters/'.$context->case->resume_token.'-'.$templateName.'.pdf';
        Storage::put($path, $pdf->output());

        $context->set('engagement.appointment_letter_path', $path);

        return ModuleActionResult::completed(['path' => $path]);
    }
}
