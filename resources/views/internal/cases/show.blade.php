@extends('layouts.internal')

@section('title', $case->reference_number)

@section('content')
    <a href="{{ route('internal.cases.index') }}" style="color:#8ab4ff;">&larr; Back to cases</a>
    <h1>{{ $case->reference_number }}</h1>

    @if ($latestDeclaration?->flagged_for_review)
        <div class="card" style="border:1px solid #6b2f2f;">
            <strong>Flagged for review:</strong> The applicant's UBO or PEP declaration requires staff follow-up (see Declarations tab).
        </div>
    @endif

    @php $profile = $case->companyProfile; @endphp

    <div class="tabs">
        <button type="button" class="tab-button active" data-tab="application">Application</button>
        <button type="button" class="tab-button" data-tab="pipeline">Internal Pipeline</button>
    </div>

    <div class="tab-panel" id="tab-application">
        <div class="card">
            <h2 style="margin-top:0;">Business Information</h2>
            <dl>
                <dt>Company Name</dt><dd>{{ $profile->data['company_name'] ?? '—' }}</dd>
                <dt>UEN</dt><dd>{{ $profile->data['uen'] ?? '—' }}</dd>
                <dt>Date of Incorporation</dt><dd>{{ $profile->data['incorporation_date'] ?? '—' }}</dd>
                <dt>Business Activities</dt><dd>{{ $profile->data['business_activity'] ?? '—' }}</dd>
                <dt>Registered Address</dt><dd>{{ $profile->data['registered_address'] ?? '—' }}</dd>
                <dt>Information Source</dt><dd>{{ str($profile->source ?? 'manual')->headline() }}</dd>
            </dl>

            @if (!empty($profile?->discrepancies))
                <p style="color:#f2c14e; font-size:13px;"><strong>Discrepancies recorded:</strong></p>
                <table>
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
        </div>

        <div class="card">
            <h2 style="margin-top:0;">Directors, Officers, Shareholders &amp; Authorised Representatives</h2>
            <table>
                <thead><tr><th>Role</th><th>Name</th><th>ID Type / Number</th><th>Nationality</th><th>Effective Interest</th></tr></thead>
                <tbody>
                @forelse ($profile->companyParties as $party)
                    <tr>
                        <td>{{ str($party->role_type)->headline() }}</td>
                        <td>{{ $party->name }}</td>
                        <td>{{ $party->id_type }} {{ $party->id_number }}</td>
                        <td>{{ $party->nationality }}</td>
                        <td>{{ $party->effective_interest !== null ? $party->effective_interest.'%' : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No parties recorded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2 style="margin-top:0;">Compliance Questionnaire</h2>
            <dl>
                @forelse ($case->kycAnswers as $answer)
                    <dt>{{ $answer->kycQuestion->label }}</dt>
                    <dd>{{ $answer->value }}</dd>
                @empty
                    <dd>No answers recorded.</dd>
                @endforelse
            </dl>
        </div>

        <div class="card">
            <h2 style="margin-top:0;">Supporting Documents</h2>
            <table>
                <thead><tr><th>Document</th><th>File</th><th></th></tr></thead>
                <tbody>
                @forelse ($case->supportingDocuments as $document)
                    <tr>
                        <td>{{ $document->label }}</td>
                        <td>{{ $document->original_filename }}</td>
                        <td><a href="{{ route('internal.cases.documents.download', [$case, $document]) }}" style="color:#8ab4ff;">Download</a></td>
                    </tr>
                @empty
                    <tr><td colspan="3">No supporting documents were required or uploaded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2 style="margin-top:0;">Declarations (v{{ $latestDeclaration?->version }})</h2>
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
                <p style="font-size:13px; color:#9aa1b1;">{{ $case->declarations->count() }} declaration versions on file (amendments after a material change create a new version).</p>
            @endif
        </div>

        <div class="card">
            <h2 style="margin-top:0;">Singpass Authorisation</h2>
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
                    <p style="font-size:13px; color:#9aa1b1;">{{ $case->authorisationEvents->count() }} authorisation events on file (a later material amendment requires a new authorisation).</p>
                @endif
            @else
                <p>Not yet authorised.</p>
            @endif
        </div>

        <div class="card">
            <h2 style="margin-top:0;">Applicant</h2>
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
    </div>

    <div class="tab-panel" id="tab-pipeline" hidden>
        @if (session('status'))
            <div class="card" style="border:1px solid #1c6b2c;">{{ session('status') }}</div>
        @endif

        <div class="card">
            <h2 style="margin-top:0;">Internal Pipeline</h2>
            <table>
                <tbody>
                @foreach ($pipeline as $stage => $status)
                    <tr>
                        <td>{{ $stage }}</td>
                        <td><span class="badge {{ $status }}">{{ str($status)->headline() }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2 style="margin-top:0;">Compliance &amp; Appointment Letter</h2>
            @if ($case->appointmentLetter?->file_path)
                <p>Appointment letter generated {{ $case->appointmentLetter->sent_at?->format('d M Y, H:i') }}.</p>
                <a href="{{ route('internal.cases.appointment-letter.download', $case) }}" style="color:#8ab4ff;">Download Appointment Letter (PDF)</a>
            @else
                <p style="color:#9aa1b1; font-size:13px;">Approving compliance runs the <span class="mono">document-assembly</span> module against the
                    <span class="mono">appointment-letter-v3</span> template and generates the letter automatically.</p>
                <form method="POST" action="{{ route('internal.cases.approve-compliance', $case) }}">
                    @csrf
                    <button type="submit">Approve Compliance &amp; Generate Appointment Letter</button>
                </form>
            @endif
        </div>

        <div class="card">
            <h2 style="margin-top:0;">Signature (Singpass Sign)</h2>
            @if ($signedAgreement)
                <p>Signed by {{ $signedAgreement->signer_name }} ({{ $signedAgreement->signer_partial_uinfin }})
                    on {{ $signedAgreement->signed_at?->format('d M Y, H:i') }}.</p>
                <p style="color:#9aa1b1; font-size:13px;">Filed in the Agreement Library — disk
                    <span class="mono">{{ $signedAgreement->storage_disk }}</span>.</p>
                <a href="{{ route('internal.cases.agreement.download', $case) }}" style="color:#8ab4ff;">Download Signed Agreement (PDF)</a>
            @elseif ($latestSignatureRequest?->status === 'pending')
                <p>Sent for signature — waiting on the applicant to sign via Singpass.</p>
                <a href="{{ route('internal.sign-simulator.show', $latestSignatureRequest->request_id) }}" style="color:#8ab4ff;">Open simulated Singpass Sign portal</a>
            @elseif ($case->appointmentLetter?->file_path)
                <p style="color:#9aa1b1; font-size:13px;">Submits the appointment letter to <span class="mono">e-signature</span> (Singpass Sign).
                    This step is asynchronous — completion arrives via a webhook once the applicant actually signs, not immediately.</p>
                <form method="POST" action="{{ route('internal.cases.send-for-signature', $case) }}">
                    @csrf
                    <button type="submit">Send for Signature</button>
                </form>
            @else
                <p style="color:#9aa1b1; font-size:13px;">Generate the appointment letter first.</p>
            @endif
        </div>
    </div>

    <script>
        (function () {
            const buttons = document.querySelectorAll('.tab-button');
            const panels = {
                application: document.getElementById('tab-application'),
                pipeline: document.getElementById('tab-pipeline'),
            };

            buttons.forEach(function (button) {
                button.addEventListener('click', function () {
                    buttons.forEach(function (b) { b.classList.remove('active'); });
                    button.classList.add('active');

                    Object.entries(panels).forEach(function ([key, panel]) {
                        panel.hidden = key !== button.dataset.tab;
                    });
                });
            });
        })();
    </script>
@endsection
