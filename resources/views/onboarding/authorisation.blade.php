@extends('layouts.onboarding')

@section('title', 'Authorise with Singpass')

@section('content')
    <h1>Authorise with Singpass</h1>
    <p class="help">You are about to authenticate and authorise this submission using Singpass. This step confirms your
        identity and your intention to submit this application as completed — it is not a document signature.</p>

    <div class="authorise-box">
        <div class="authorise-icon">
            <svg width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M10 2l6 2.5v4.7c0 4-2.6 7.4-6 8.3-3.4-.9-6-4.3-6-8.3V4.5L10 2z" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/><path d="M7.3 10l1.9 1.9L13 8" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
        <div>
            <h4>Authorise with Singpass</h4>
            <p>Once authorised, this application will be locked. Any further material amendment will require a new
                declaration and a new authorisation.</p>
            <form method="POST" action="{{ route('onboarding.authorisation.authorise', $case) }}">
                @csrf
                <button type="submit">Send Singpass approval request</button>
            </form>
        </div>
    </div>

    <p class="help" style="margin-top: 16px;">This environment simulates the Singpass authentication step. A production
        deployment integrates the real Singpass authentication flow.</p>

    <div class="actions">
        <a href="{{ route('onboarding.applicant-confirmation', $case) }}" class="btn secondary">Back</a>
        <span></span>
    </div>
@endsection
