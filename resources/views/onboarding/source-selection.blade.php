@extends('layouts.onboarding')

@section('title', 'Choose Company Information Source')

@section('content')
    <h1>Choose Company Information Source</h1>
    <p>Reference: {{ $case->reference_number }}</p>

    <form method="POST" action="{{ route('onboarding.source-selection.store', $case) }}">
        @csrf

        @foreach ($options as $option)
            <label class="radio-row"><input type="radio" name="step_id" value="{{ $option['step_id'] }}" required>
                {{ $option['label'] }}</label>
            @if ($option['description'])
                <p class="help">{{ $option['description'] }}</p>
            @endif
        @endforeach

        <div class="actions">
            <a href="{{ route('onboarding.landing') }}" class="btn secondary">Back</a>
            <button type="submit">Continue</button>
        </div>
    </form>
@endsection
