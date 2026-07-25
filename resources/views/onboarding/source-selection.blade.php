@extends('layouts.onboarding')

@section('title', 'Choose Company Information Source')

@section('content')
    <h1>How would you like to provide company information?</h1>
    <p class="help">Reference: {{ $case->reference_number }}</p>

    <form method="POST" action="{{ route('onboarding.source-selection.store', $case) }}" enctype="multipart/form-data">
        @csrf

        @foreach ($options as $option)
            @php
                $recommended = str_starts_with((string) $option['description'], 'Recommended — ');
                $description = $recommended ? substr($option['description'], strlen('Recommended — ')) : $option['description'];
                $isBizfile = $option['step_id'] === 'via-bizfile-upload';
            @endphp
            <label class="option-card">
                <input type="radio" name="step_id" value="{{ $option['step_id'] }}" required>
                <div class="option-body">
                    <div class="option-title">
                        {{ $option['label'] }}
                        @if ($recommended)
                            <span class="badge">Recommended</span>
                        @endif
                    </div>
                    @if ($description)
                        <div class="option-desc">{{ $description }}</div>
                    @endif
                </div>
            </label>
            @if ($isBizfile)
                <div class="option-detail" id="bizfile-upload-detail" hidden>
                    <label for="bizfile_document">ACRA BizFile Business Profile (PDF)</label>
                    <input type="file" name="bizfile_document" id="bizfile_document" accept="application/pdf">
                    @if (!empty($bizfileFreshnessPolicy['max_age_days']))
                        <p class="help">Business Profile must have been generated within the last {{ $bizfileFreshnessPolicy['max_age_days'] }} days.</p>
                    @endif
                </div>
            @endif
        @endforeach

        <div class="actions">
            <a href="{{ route('onboarding.landing') }}" class="btn secondary">Back</a>
            <button type="submit">Continue</button>
        </div>
    </form>

    <script>
        document.querySelectorAll('.option-card input[type=radio]').forEach(function (input) {
            input.addEventListener('change', function () {
                document.querySelectorAll('.option-card').forEach(function (card) {
                    card.classList.toggle('checked', card.querySelector('input[type=radio]').checked);
                });

                var detail = document.getElementById('bizfile-upload-detail');
                var fileInput = document.getElementById('bizfile_document');
                var isBizfileSelected = input.value === 'via-bizfile-upload' && input.checked;

                if (detail) {
                    detail.hidden = !isBizfileSelected;
                    fileInput.required = isBizfileSelected;
                }
            });
        });
    </script>
@endsection
