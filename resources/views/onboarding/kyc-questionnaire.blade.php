@extends('layouts.onboarding')

@section('title', 'Compliance Questionnaire')

@section('content')
    <h1>Compliance Questionnaire</h1>

    <form method="POST" action="{{ route('onboarding.kyc-questionnaire.store', $case) }}">
        @csrf

        @foreach ($questions as $question)
            <label>{{ $question->label }}</label>
            @if ($question->help_text)
                <p class="help">{{ $question->help_text }}</p>
            @endif

            @php $currentValue = old("answers.{$question->id}", $answers[$question->id] ?? null); @endphp

            @if ($question->input_type === 'textarea')
                <textarea name="answers[{{ $question->id }}]" required>{{ $currentValue }}</textarea>
            @elseif ($question->input_type === 'select')
                <select name="answers[{{ $question->id }}]" required>
                    <option value="">Select an option</option>
                    @foreach ($question->options ?? [] as $option)
                        <option value="{{ $option }}" @selected($currentValue === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            @elseif ($question->input_type === 'radio')
                @foreach ($question->options ?? [] as $option)
                    <label class="radio-row">
                        <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option }}" @checked($currentValue === $option) required>
                        {{ $option }}
                    </label>
                @endforeach
            @else
                <input type="text" name="answers[{{ $question->id }}]" value="{{ $currentValue }}" required>
            @endif
        @endforeach

        <div class="actions">
            <a href="{{ route('onboarding.business-information', $case) }}" class="btn secondary">Back</a>
            <button type="submit">Continue</button>
        </div>
    </form>
@endsection
