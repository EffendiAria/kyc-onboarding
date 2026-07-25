@extends('layouts.internal')

@section('title', 'Simulated Singpass Sign')

@section('content')
    <div class="card auth-card" style="text-align:center;">
        <h1>Simulated Singpass Sign Portal</h1>
        <p class="help">In production the applicant is redirected here to Singpass's own hosted signing page and signs
            via their Singpass app. This screen stands in for that, for demo/testing purposes only.</p>
        <p style="margin: 20px 0; font-weight: 600;">{{ $docName }}</p>
        <form method="POST" action="{{ route('internal.sign-simulator.confirm', $requestId) }}">
            @csrf
            <button type="submit">Simulate: Sign this document</button>
        </form>
    </div>
@endsection
