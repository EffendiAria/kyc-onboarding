@extends('layouts.onboarding')

@section('title', 'Review')

@section('content')
    <h1>Review</h1>
    <p class="help">This is a read-only summary. Use "Back" or the step markers above to make changes before continuing.</p>

    @foreach ($warnings as $warning)
        <div class="notice">{{ $warning }}</div>
    @endforeach

    <div class="summary-block">
        <h2>Business Information</h2>
        <dl>
            <dt>Company Name</dt><dd>{{ $case->companyProfile->data['company_name'] ?? '—' }}</dd>
            <dt>UEN</dt><dd>{{ $case->companyProfile->data['uen'] ?? '—' }}</dd>
            <dt>Business Activities</dt><dd>{{ $case->companyProfile->data['business_activity'] ?? '—' }}</dd>
            <dt>Registered Address</dt><dd>{{ $case->companyProfile->data['registered_address'] ?? '—' }}</dd>
            <dt>Directors / Officers / Shareholders</dt>
            <dd>
                @forelse ($case->companyProfile->companyParties as $party)
                    {{ $party->name }} ({{ str($party->role_type)->headline() }})@if(!$loop->last), @endif
                @empty
                    —
                @endforelse
            </dd>
        </dl>
    </div>

    <div class="summary-block">
        <h2>KYC Questionnaire</h2>
        <dl>
            @forelse ($case->kycAnswers as $answer)
                <dt>{{ $answer->kycQuestion->label }}</dt>
                <dd>{{ $answer->value }}</dd>
            @empty
                <dd>—</dd>
            @endforelse
        </dl>
    </div>

    <div class="summary-block">
        <h2>Supporting Documents</h2>
        <dl>
            @forelse ($case->supportingDocuments as $document)
                <dt>{{ $document->label }}</dt>
                <dd>{{ $document->original_filename }}</dd>
            @empty
                <dd>No supporting documents are required at this stage.</dd>
            @endforelse
        </dl>
    </div>

    <div class="summary-block">
        <h2>Declarations</h2>
        <p>Not yet completed — you'll be asked to make your UBO, PEP, and other declarations on the next step.</p>
    </div>

    @if ($missingDocuments->isNotEmpty())
        <div class="notice">
            Missing items: {{ $missingDocuments->pluck('label')->implode(', ') }}
        </div>
    @endif

    <form method="POST" action="{{ route('onboarding.review.store', $case) }}">
        @csrf
        <div class="actions">
            <a href="{{ route('onboarding.documents', $case) }}" class="btn secondary">Back</a>
            <button type="submit">Continue to Declarations</button>
        </div>
    </form>
@endsection
