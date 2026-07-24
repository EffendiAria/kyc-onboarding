@extends('layouts.internal')

@section('title', 'Simulated Singpass Sign')

@section('content')
    <div class="card" style="max-width:440px; margin: 60px auto; text-align:center;">
        <h1 style="font-size:18px;">Simulated Singpass Sign Portal</h1>
        <p style="color:#9aa1b1; font-size:13px;">In production the applicant is redirected here to Singpass's own
            hosted signing page and signs via their Singpass app. This screen stands in for that, for demo/testing
            purposes only.</p>
        <p style="margin: 20px 0;"><strong>{{ $docName }}</strong></p>
        <form method="POST" action="{{ route('internal.sign-simulator.confirm', $requestId) }}">
            @csrf
            <button type="submit">Simulate: Sign this document</button>
        </form>
    </div>
@endsection
