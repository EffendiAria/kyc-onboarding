@extends('layouts.onboarding')

@section('title', 'Corporate Onboarding — Start')

@section('content')
    <h1>Corporate Client Onboarding</h1>
    <p>Complete this application to onboard your company as a client. You'll provide business information, answer a short
        questionnaire, upload any outstanding documents, make the required declarations, and authorise the submission
        with Singpass.</p>

    <form method="POST" action="{{ route('onboarding.landing.start') }}">
        @csrf
        <button type="submit">Start New Application</button>
    </form>

    <h2>Resume a saved application</h2>
    <form method="POST" action="{{ route('onboarding.landing.resume') }}">
        @csrf
        <label for="resume_token">Application reference token</label>
        <input type="text" id="resume_token" name="resume_token" placeholder="Paste the token from your saved link">
        <div class="actions">
            <button type="submit" class="secondary btn">Resume Application</button>
        </div>
    </form>
@endsection
