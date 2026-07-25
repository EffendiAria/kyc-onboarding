@extends('layouts.internal')

@section('title', $case->reference_number)

@section('content')
    <a href="{{ route('internal.cases.index') }}">&larr; Back to cases</a>
    <h1 style="margin-top: 10px;">{{ $case->reference_number }}</h1>

    @if ($latestDeclaration?->flagged_for_review)
        <div class="notice">
            <strong>Flagged for review:</strong> The applicant's UBO or PEP declaration requires staff follow-up (see the Declarations module).
        </div>
    @endif

    @if (session('status'))
        <div class="notice ok">{{ session('status') }}</div>
    @endif

    <div class="view-toggle" style="margin-bottom: 20px;">
        <button type="button" class="active" data-view="application">Application</button>
        <button type="button" data-view="pipeline">Internal Pipeline</button>
    </div>

    @php $profile = $case->companyProfile; @endphp

    {{-- The module list here mirrors the applicant-facing KYC steps 1:1
         (see layouts.onboarding's stepper) — this is the same underlying
         data, reviewed rather than filled in. Document Assembly and
         Signature aren't KYC data-collection modules, they're downstream
         document/e-signature actions, so they stay in the Internal Pipeline
         view below rather than in this rail. --}}
    <div class="layout" id="view-application" style="grid-template-columns: 260px minmax(0,1fr);">
        <div class="rail">
            <ul class="stepper">
                <li class="done" data-target="module-business"><div class="step-num">1</div><div class="step-label">Business Information</div></li>
                <li class="done" data-target="module-kyc"><div class="step-num">2</div><div class="step-label">KYC Questionnaire</div></li>
                <li class="done" data-target="module-documents"><div class="step-num">3</div><div class="step-label">Supporting Documents</div></li>
                <li class="done" data-target="module-declarations"><div class="step-num">4</div><div class="step-label">Declarations</div></li>
                <li class="done" data-target="module-applicant"><div class="step-num">5</div><div class="step-label">Applicant</div></li>
                <li class="done" data-target="module-authorisation"><div class="step-num">6</div><div class="step-label">Authorisation</div></li>
            </ul>
        </div>

        <div class="main" style="padding-top: 0;">
            <div class="card" id="module-business">
                <h2 style="margin-top:0; padding-top:0; border-top:none;">Business Information</h2>
                <dl>
                    <dt>Company Name</dt><dd>{{ $profile->data['company_name'] ?? '—' }}</dd>
                    <dt>UEN</dt><dd>{{ $profile->data['uen'] ?? '—' }}</dd>
                    <dt>Date of Incorporation</dt><dd>{{ $profile->data['incorporation_date'] ?? '—' }}</dd>
                    <dt>Business Activities</dt><dd>{{ $profile->data['business_activity'] ?? '—' }}</dd>
                    <dt>Registered Address</dt><dd>{{ $profile->data['registered_address'] ?? '—' }}</dd>
                    <dt>Information Source</dt><dd>{{ str($profile->source ?? 'manual')->headline() }}</dd>
                </dl>

                @if (!empty($profile?->discrepancies))
                    <p class="help" style="margin-top: 16px;"><strong style="color: var(--warning);">Discrepancies recorded:</strong></p>
                    <table class="data">
                        <thead><tr><th>Field</th><th>Original (registry)</th><th>Corrected (applicant)</th></tr></thead>
                        <tbody>
                        @foreach ($profile->discrepancies as $field => $discrepancy)
                            <tr>
                                <td>{{ str($field)->headline() }}</td>
                                <td>{{ $discrepancy['original'] ?? '—' }}</td>
                                <td>{{ $discrepancy['corrected'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif

                <h2>Directors, Officers, Shareholders &amp; Authorised Representatives</h2>
                <table class="data">
                    <thead><tr><th>Role</th><th>Name</th><th>ID Type / Number</th><th>Nationality</th><th>Effective Interest</th></tr></thead>
                    <tbody>
                    @forelse ($profile->companyParties as $party)
                        <tr>
                            <td>{{ str($party->role_type)->headline() }}</td>
                            <td>{{ $party->name }}</td>
                            <td>{{ $party->id_type }} {{ $party->id_number }}</td>
                            <td>{{ $party->party_kind === 'entity' ? '—' : $party->nationality }}</td>
                            <td>{{ $party->effective_interest !== null ? $party->effective_interest.'%' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No parties recorded.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card" id="module-kyc">
                <h2 style="margin-top:0; padding-top:0; border-top:none;">KYC Questionnaire</h2>
                <dl>
                    @forelse ($case->kycAnswers as $answer)
                        <dt>{{ $answer->kycQuestion->label }}</dt>
                        <dd>{{ $answer->value }}</dd>
                    @empty
                        <dd>No answers recorded.</dd>
                    @endforelse
                </dl>
            </div>

            <div class="card" id="module-documents">
                <h2 style="margin-top:0; padding-top:0; border-top:none;">Supporting Documents</h2>
                <table class="data">
                    <thead><tr><th>Document</th><th>File</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($case->supportingDocuments as $document)
                        <tr>
                            <td>{{ $document->label }}</td>
                            <td>{{ $document->resolvedOriginalFilename() }}</td>
                            <td><a href="{{ route('internal.cases.documents.download', [$case, $document]) }}">Download</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="3">No supporting documents were required or uploaded.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card" id="module-declarations">
                <h2 style="margin-top:0; padding-top:0; border-top:none;">Declarations (v{{ $latestDeclaration?->version }})</h2>
                <dl>
                    <dt>UBO Declaration</dt>
                    <dd>{{ str($latestDeclaration?->ubo_declaration ?? 'not_recorded')->headline() }}</dd>
                    @if (!empty($latestDeclaration?->ubo_details['notes']))
                        <dt>UBO Details</dt><dd>{{ $latestDeclaration->ubo_details['notes'] }}</dd>
                    @endif

                    <dt>PEP Declaration</dt>
                    <dd>{{ str($latestDeclaration?->pep_declaration ?? 'not_recorded')->headline() }}</dd>
                    @if (!empty($latestDeclaration?->pep_details['notes']))
                        <dt>PEP Details</dt><dd>{{ $latestDeclaration->pep_details['notes'] }}</dd>
                    @endif

                    <dt>Other Declarations</dt>
                    <dd>
                        @forelse ($latestDeclaration?->other_declarations ?? [] as $key => $value)
                            {{ str($key)->headline() }}: {{ $value ? 'Confirmed' : 'Not confirmed' }}<br>
                        @empty
                            —
                        @endforelse
                    </dd>
                </dl>

                @if ($case->declarations->count() > 1)
                    <p class="help" style="margin-top: 12px;">{{ $case->declarations->count() }} declaration versions on file (amendments after a material change create a new version).</p>
                @endif
            </div>

            <div class="card" id="module-applicant">
                <h2 style="margin-top:0; padding-top:0; border-top:none;">Applicant</h2>
                <dl>
                    <dt>Full Name</dt><dd>{{ $case->applicantProfile->full_name ?? '—' }}</dd>
                    <dt>NRIC / FIN</dt><dd>{{ $case->applicantProfile?->maskedIdNumber() ?? '—' }}</dd>
                    <dt>Email</dt><dd>{{ $case->applicantProfile->email ?? '—' }}</dd>
                    <dt>Mobile</dt><dd>{{ $case->applicantProfile->mobile ?? '—' }}</dd>
                    <dt>Capacity</dt><dd>{{ str($case->applicantProfile->capacity ?? '—')->headline() }}</dd>
                    <dt>Relationship to Company</dt><dd>{{ $case->applicantProfile->relationship_to_company ?? '—' }}</dd>
                    <dt>Authentication Source</dt><dd>{{ str($case->applicantProfile->authentication_source ?? '—')->headline() }}</dd>
                    <dt>Linked Company Party</dt><dd>{{ $case->applicantProfile?->linkedParty?->name ?? 'Not linked' }}</dd>
                </dl>
            </div>

            <div class="card" id="module-authorisation">
                <h2 style="margin-top:0; padding-top:0; border-top:none;">Singpass Authorisation</h2>
                @if ($latestAuthorisation)
                    <dl>
                        <dt>Transaction Reference</dt><dd>{{ $latestAuthorisation->transaction_reference }}</dd>
                        <dt>Authorised At</dt><dd>{{ $latestAuthorisation->authorised_at?->format('d M Y, H:i:s') }}</dd>
                        <dt>Mechanism</dt><dd>{{ str($latestAuthorisation->mechanism)->headline() }}</dd>
                        <dt>Singpass Subject (sub)</dt><dd>{{ $latestAuthorisation->singpass_sub }}</dd>
                        <dt>Auth Request ID</dt><dd>{{ $latestAuthorisation->auth_req_id }}</dd>
                        <dt>Declaration Version Authorised</dt><dd>{{ $latestAuthorisation->declaration_version }}</dd>
                        <dt>Submission Hash (SHA-256)</dt><dd style="word-break: break-all;">{{ $latestAuthorisation->submission_hash }}</dd>
                        <dt>Submission Snapshot Version</dt><dd>{{ $latestSnapshot?->version }}</dd>
                    </dl>
                    @if ($case->authorisationEvents->count() > 1)
                        <p class="help" style="margin-top: 12px;">{{ $case->authorisationEvents->count() }} authorisation events on file (a later material amendment requires a new authorisation).</p>
                    @endif
                @else
                    <p class="help">Not yet authorised.</p>
                @endif
            </div>
        </div>
    </div>

    <div id="view-pipeline" style="display: none;">
        <div class="card">
            <h2 style="margin-top:0; padding-top:0; border-top:none;">Internal Pipeline</h2>
            <table class="data">
                <tbody>
                @foreach ($pipeline as $stage => $status)
                    @php
                        $chip = match (true) {
                            in_array($status, ['complete', 'approved', 'signed'], true) => 'ok',
                            in_array($status, ['flagged', 'rejected'], true) => 'critical',
                            $status === 'not_started' => 'pending',
                            default => 'warn',
                        };
                    @endphp
                    <tr>
                        <td>{{ $stage }}</td>
                        <td><span class="chip {{ $chip }}">{{ str($status)->headline() }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2 style="margin-top:0; padding-top:0; border-top:none;">Compliance &amp; Appointment Letter</h2>
            @if ($case->appointmentLetter?->file_path)
                <p class="help">Appointment letter generated {{ $case->appointmentLetter->sent_at?->format('d M Y, H:i') }}.</p>
                <a href="{{ route('internal.cases.appointment-letter.download', $case) }}">Download Appointment Letter (PDF)</a>
            @else
                <p class="help">Approving compliance runs the <span class="mono">document-assembly</span> module against the
                    <span class="mono">appointment-letter-v3</span> template and generates the letter automatically.</p>
                <form method="POST" action="{{ route('internal.cases.approve-compliance', $case) }}">
                    @csrf
                    <button type="submit">Approve Compliance &amp; Generate Appointment Letter</button>
                </form>
            @endif
        </div>

        <div class="card">
            <h2 style="margin-top:0; padding-top:0; border-top:none;">Signature (Singpass Sign)</h2>
            @if ($signedAgreement)
                <p class="help">Signed by {{ $signedAgreement->signer_name }} ({{ $signedAgreement->signer_partial_uinfin }})
                    on {{ $signedAgreement->signed_at?->format('d M Y, H:i') }}.</p>
                <p class="help">Filed in the Agreement Library — disk <span class="mono">{{ $signedAgreement->storage_disk }}</span>.</p>
                <a href="{{ route('internal.cases.agreement.download', $case) }}">Download Signed Agreement (PDF)</a>
            @elseif ($latestSignatureRequest?->status === 'pending')
                <p class="help">Sent for signature — waiting on the applicant to sign via Singpass.</p>
                <a href="{{ route('internal.sign-simulator.show', $latestSignatureRequest->request_id) }}">Open simulated Singpass Sign portal</a>
            @elseif ($case->appointmentLetter?->file_path)
                <p class="help">Submits the appointment letter to <span class="mono">e-signature</span> (Singpass Sign).
                    This step is asynchronous — completion arrives via a webhook once the applicant actually signs, not immediately.</p>
                <form method="POST" action="{{ route('internal.cases.send-for-signature', $case) }}">
                    @csrf
                    <button type="submit">Send for Signature</button>
                </form>
            @else
                <p class="help">Generate the appointment letter first.</p>
            @endif
        </div>
    </div>

    <script>
        (function () {
            const toggleButtons = document.querySelectorAll('.view-toggle button');
            const views = {
                application: document.getElementById('view-application'),
                pipeline: document.getElementById('view-pipeline'),
            };

            toggleButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    toggleButtons.forEach(function (b) { b.classList.remove('active'); });
                    button.classList.add('active');

                    Object.entries(views).forEach(function ([key, view]) {
                        view.style.display = key === button.dataset.view ? '' : 'none';
                    });
                });
            });

            document.querySelectorAll('.stepper li[data-target]').forEach(function (li) {
                li.addEventListener('click', function () {
                    document.getElementById(li.dataset.target)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            });
        })();
    </script>
@endsection
