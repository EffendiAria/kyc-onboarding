<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Document templates
    |--------------------------------------------------------------------------
    |
    | Each entry names a template (referenced from a workflow step's
    | "template" value — see config/workflows.php) and maps its merge
    | fields to data-dictionary paths. A new client's document wording, or
    | a new document type entirely, is a new entry here plus a Blade view —
    | never a change to DocumentAssemblyModule itself.
    |
    */

    'appointment-letter-v3' => [
        'view' => 'documents.appointment-letter-v3',
        'fields' => [
            'CompanyName' => 'company.legal_name',
            'RegistrationNo' => 'company.registration_number',
            'RegisteredAddress' => 'company.registered_address',
            'ApplicantName' => 'applicant.full_name',
            'ApplicantCapacity' => 'applicant.capacity',
            'AppointmentDate' => 'engagement.appointment_date',
            'ReferenceNumber' => 'case.reference_number',
        ],
    ],
];
