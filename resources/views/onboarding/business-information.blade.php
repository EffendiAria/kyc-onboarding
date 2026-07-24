@extends('layouts.onboarding')

@section('title', 'Business Information')

@php
    $profileData = $case->companyProfile->data ?? [];
    $fieldSources = $case->companyProfile->field_sources ?? [];
    $parties = $case->companyProfile->companyParties ?? collect();
@endphp

@section('content')
    <h1>Business Information</h1>
    <p class="help">These are factual company and ownership records only. UBO and PEP declarations are collected later,
        in the Declarations step.</p>

    <form method="POST" action="{{ route('onboarding.business-information.store', $case) }}">
        @csrf

        <h2>Company Details</h2>
        <label>Company Name
            @if(($fieldSources['company_name'] ?? null) === 'myinfo_business')<span class="field-source">MyInfo Business</span>@endif
        </label>
        <input type="text" name="company_name" value="{{ old('company_name', $profileData['company_name'] ?? '') }}" required>

        <label>UEN</label>
        <input type="text" name="uen" value="{{ old('uen', $profileData['uen'] ?? '') }}" required>

        <label>Date of Incorporation</label>
        <input type="date" name="incorporation_date" value="{{ old('incorporation_date', $profileData['incorporation_date'] ?? '') }}">

        <h2>Business Activities</h2>
        <label>Description of Business Activities</label>
        <textarea name="business_activity" required>{{ old('business_activity', $profileData['business_activity'] ?? '') }}</textarea>

        <h2>Registered Address</h2>
        <label>Registered Address</label>
        <textarea name="registered_address" required>{{ old('registered_address', $profileData['registered_address'] ?? '') }}</textarea>

        <h2>Directors, Officers, Shareholders &amp; Authorised Representatives</h2>
        <div id="party-rows">
            @forelse ($parties as $i => $party)
                @include('onboarding.partials.party-row', ['index' => $i, 'party' => $party])
            @empty
                @include('onboarding.partials.party-row', ['index' => 0, 'party' => null])
            @endforelse
        </div>
        <button type="button" class="btn secondary add-party" id="add-party">+ Add another party</button>

        <div class="actions">
            <a href="{{ route('onboarding.source-selection', $case) }}" class="btn secondary">Back</a>
            <button type="submit">Continue</button>
        </div>
    </form>

    <template id="party-row-template">
        @include('onboarding.partials.party-row', ['index' => '__INDEX__', 'party' => null])
    </template>

    <script>
        (function () {
            const container = document.getElementById('party-rows');
            const template = document.getElementById('party-row-template').innerHTML;
            let nextIndex = {{ max(count($parties), 1) }};

            document.getElementById('add-party').addEventListener('click', function () {
                const html = template.replaceAll('__INDEX__', nextIndex);
                const wrapper = document.createElement('div');
                wrapper.innerHTML = html;
                container.appendChild(wrapper.firstElementChild);
                nextIndex++;
            });

            container.addEventListener('click', function (event) {
                if (event.target.classList.contains('remove-party')) {
                    event.target.closest('.party-row').remove();
                }
            });
        })();
    </script>
@endsection
