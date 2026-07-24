@extends('layouts.onboarding')

@section('title', 'Submission Complete')

@section('content')
    <h1>Submission Complete</h1>
    <p>Your application has been submitted successfully.</p>

    <dl>
        <dt>Reference Number</dt><dd>{{ $case->reference_number }}</dd>
        <dt>Submission Date/Time</dt><dd>{{ $case->submitted_at?->format('d M Y, H:i') }}</dd>
        <dt>Company Name</dt><dd>{{ $case->companyProfile->data['company_name'] ?? '—' }}</dd>
        <dt>Submitted By</dt><dd>{{ $case->applicantProfile->full_name ?? '—' }}</dd>
        <dt>Current Status</dt><dd>Awaiting Compliance Review</dd>
    </dl>
@endsection
