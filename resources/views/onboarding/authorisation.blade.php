@extends('layouts.onboarding')

@section('title', 'Authorise with Singpass')

@section('content')
    <h1>Authorise with Singpass</h1>
    <p>You are about to authenticate and authorise this submission using Singpass. This step confirms your identity and
        your intention to submit this application as completed — it is not a document signature.</p>
    <p class="help">Once authorised, this application will be locked. Any further material amendment will require a new
        declaration and a new authorisation.</p>

    <form method="POST" action="{{ route('onboarding.authorisation.authorise', $case) }}">
        @csrf
        <div class="actions">
            <a href="{{ route('onboarding.applicant-confirmation', $case) }}" class="btn secondary">Back</a>
            <button type="submit">Authorise with Singpass (simulated)</button>
        </div>
    </form>
    <p class="help">This environment simulates the Singpass authentication step. A production deployment integrates the
        real Singpass authentication flow.</p>
@endsection
