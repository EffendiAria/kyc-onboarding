@extends('layouts.onboarding')

@section('title', 'Applicant Confirmation')

@section('content')
    <h1>Applicant Confirmation</h1>
    <p class="help">Confirm the identity of the person submitting this application.</p>

    <form method="POST" action="{{ route('onboarding.applicant-confirmation.store', $case) }}">
        @csrf

        <label>Full Name</label>
        <input type="text" name="full_name" value="{{ old('full_name', optional($applicant)->full_name) }}" required>

        <label>NRIC / FIN</label>
        <input type="text" name="id_number" value="{{ old('id_number') }}" required>
        <p class="help">This will be masked in all displays and stored encrypted.</p>

        <label>Email</label>
        <input type="email" name="email" value="{{ old('email', optional($applicant)->email) }}" required>

        <label>Mobile Number</label>
        <input type="text" name="mobile" value="{{ old('mobile', optional($applicant)->mobile) }}" required>

        <label>Capacity</label>
        <select name="capacity" required>
            @foreach (['director' => 'Director', 'company_secretary' => 'Company Secretary', 'employee' => 'Employee', 'external_professional' => 'External Professional', 'other' => 'Other'] as $value => $label)
                <option value="{{ $value }}" @selected(old('capacity', optional($applicant)->capacity) === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <label>Relationship to Company</label>
        <input type="text" name="relationship_to_company" value="{{ old('relationship_to_company', optional($applicant)->relationship_to_company) }}" required>

        @if ($case->companyProfile?->companyParties->isNotEmpty())
            <label>Link to an existing company party (optional)</label>
            <select name="linked_party_id">
                <option value="">— None —</option>
                @foreach ($case->companyProfile->companyParties as $party)
                    <option value="{{ $party->id }}" @selected(old('linked_party_id', optional($applicant)->linked_party_id) == $party->id)>
                        {{ $party->name }} ({{ str($party->role_type)->headline() }})
                    </option>
                @endforeach
            </select>
        @endif

        <label>Authentication Source</label>
        <input type="text" value="Singpass" disabled>

        <div class="actions">
            <a href="{{ route('onboarding.declarations', $case) }}" class="btn secondary">Back</a>
            <button type="submit">Continue</button>
        </div>
    </form>
@endsection
