@extends('layouts.onboarding')

@section('title', 'Supporting Documents')

@section('content')
    <h1>Supporting Documents</h1>

    @if (empty($requirements))
        <p>No supporting documents are required at this stage.</p>
        <form method="POST" action="{{ route('onboarding.documents.store', $case) }}">
            @csrf
            <div class="actions">
                <a href="{{ route('onboarding.kyc-questionnaire', $case) }}" class="btn secondary">Back</a>
                <button type="submit">Continue</button>
            </div>
        </form>
    @else
        <form method="POST" action="{{ route('onboarding.documents.store', $case) }}" enctype="multipart/form-data">
            @csrf
            @foreach ($requirements as $requirement)
                <label>{{ $requirement['label'] }}
                    @if (($uploaded[$requirement['key']] ?? null) === 'uploaded')
                        <span class="field-source">Already uploaded — choose a file to replace it</span>
                    @endif
                </label>
                <input type="file" name="files[{{ $requirement['key'] }}]">
            @endforeach

            <div class="actions">
                <a href="{{ route('onboarding.kyc-questionnaire', $case) }}" class="btn secondary">Back</a>
                <button type="submit">Continue</button>
            </div>
        </form>
    @endif
@endsection
