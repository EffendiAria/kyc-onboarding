@extends('layouts.onboarding')

@section('title', 'Business Information')

@php
    $profileData = $case->companyProfile->data ?? [];
    $fieldSources = $case->companyProfile->field_sources ?? [];
    $parties = $case->companyProfile->companyParties ?? collect();

    // MyInfo/BizFile data comes from an authoritative source acquired in
    // one shot — the whole step is a read-only confirmation screen for
    // those, editable only when the applicant chose manual entry. A
    // mismatch still routes through staff review later (see
    // CompanyProfile.discrepancies), it just isn't self-service here.
    $readOnly = in_array($case->companyProfile->source ?? 'manual', ['myinfo', 'bizfile'], true);

    // Directors/officers/authorised reps vs shareholders is a display
    // grouping only — one CompanyParty row still holds one role_type, same
    // as before, and it's applied the same way regardless of source
    // (MyInfo, BizFile, manual) rather than being a BizFile-only view.
    // UBO status is not decided here — that's a question the applicant
    // answers separately on the KYC Questionnaire / Declarations step.
    $directorRoles = ['director', 'secretary', 'authorised_representative'];
    $directorParties = $parties->filter(fn ($party) => in_array($party->role_type, $directorRoles, true));
    $shareholderParties = $parties->filter(fn ($party) => $party->role_type === 'shareholder');
@endphp

@section('content')
    <h1>Business Information</h1>
    <p class="help">These are factual company and ownership records only. UBO and PEP declarations are collected later,
        in the Declarations step.</p>

    @if ($readOnly)
        <p class="notice">Retrieved from {{ $case->companyProfile->source === 'myinfo' ? 'Singpass / MyInfo Business' : 'your uploaded BizFile' }} — these
            records are read-only. If something here is wrong, continue the application and raise it during staff review.</p>
    @endif

    <form method="POST" action="{{ route('onboarding.business-information.store', $case) }}">
        @csrf

        <h2>Company Details</h2>
        <label>Company Name
            @if(($fieldSources['company_name'] ?? null) === 'myinfo_business')<span class="field-source">MyInfo Business</span>@endif
            @if(($fieldSources['company_name'] ?? null) === 'bizfile_upload')<span class="field-source">BizFile</span>@endif
        </label>
        <input type="text" name="company_name" value="{{ old('company_name', $profileData['company_name'] ?? '') }}" required @readonly($readOnly)>

        <label>UEN</label>
        <input type="text" name="uen" value="{{ old('uen', $profileData['uen'] ?? '') }}" required @readonly($readOnly)>

        <label>Date of Incorporation</label>
        <input type="date" name="incorporation_date" value="{{ old('incorporation_date', $profileData['incorporation_date'] ?? '') }}" @readonly($readOnly)>

        <h2>Business Activities</h2>
        <label>Description of Business Activities</label>
        <textarea name="business_activity" required @readonly($readOnly)>{{ old('business_activity', $profileData['business_activity'] ?? '') }}</textarea>

        <h2>Registered Address</h2>
        <label>Registered Address</label>
        <textarea name="registered_address" required @readonly($readOnly)>{{ old('registered_address', $profileData['registered_address'] ?? '') }}</textarea>

        <h2>Directors &amp; Officers</h2>
        <p class="help">Directors, company secretaries, and authorised representatives.</p>
        <div id="party-directors">
            @forelse ($directorParties as $i => $party)
                @include('onboarding.partials.party-row', ['index' => $i, 'party' => $party, 'readOnly' => $readOnly])
            @empty
                @if ($parties->isEmpty() && ! $readOnly)
                    @include('onboarding.partials.party-row', ['index' => 0, 'party' => null, 'readOnly' => $readOnly])
                @else
                    <p class="help" data-empty-hint>No directors or officers added yet.</p>
                @endif
            @endforelse
        </div>

        <h2>Shareholders</h2>
        <p class="help">Individual and corporate shareholders. Effective interest is the percentage of shares held.</p>
        <div id="party-shareholders">
            @forelse ($shareholderParties as $i => $party)
                @include('onboarding.partials.party-row', ['index' => $i, 'party' => $party, 'readOnly' => $readOnly])
            @empty
                <p class="help" data-empty-hint>No shareholders added yet.</p>
            @endforelse
        </div>

        @unless ($readOnly)
            <button type="button" class="btn secondary add-party" id="add-party">+ Add another party</button>
        @endunless

        <div class="actions">
            <a href="{{ route('onboarding.source-selection', $case) }}" class="btn secondary">Back</a>
            <button type="submit">Continue</button>
        </div>
    </form>

    @unless ($readOnly)
        <template id="party-row-template">
            @include('onboarding.partials.party-row', ['index' => '__INDEX__', 'party' => null, 'readOnly' => false])
        </template>
    @endunless

    <script>
        (function () {
            const directorsContainer = document.getElementById('party-directors');
            const shareholdersContainer = document.getElementById('party-shareholders');
            const addButton = document.getElementById('add-party');
            const templateEl = document.getElementById('party-row-template');
            let nextIndex = {{ max($parties->count(), 1) }};

            function targetContainer(role) {
                return role === 'shareholder' ? shareholdersContainer : directorsContainer;
            }

            function updateEmptyHints() {
                [directorsContainer, shareholdersContainer].forEach(function (container) {
                    const hasRows = container.querySelector('.party-row') !== null;
                    const hint = container.querySelector('[data-empty-hint]');
                    if (hint) hint.hidden = hasRows;
                });
            }

            function applyPartyKind(row) {
                const kind = row.querySelector('.party-kind-select').value;
                row.dataset.partyKind = kind;
                row.querySelector('.name-label').textContent = kind === 'entity' ? 'Entity Name' : 'Full Name';
                row.querySelector('input[name$="[id_type]"]').placeholder = kind === 'entity' ? 'UEN' : 'NRIC / FIN / Passport';
            }

            function regroup(row) {
                const role = row.querySelector('select[name$="[role_type]"]').value;
                const target = targetContainer(role);
                if (row.parentElement !== target) {
                    target.appendChild(row);
                }
            }

            if (addButton && templateEl) {
                const template = templateEl.innerHTML;

                addButton.addEventListener('click', function () {
                    const html = template.replaceAll('__INDEX__', nextIndex);
                    const wrapper = document.createElement('div');
                    wrapper.innerHTML = html;
                    const row = wrapper.firstElementChild;
                    targetContainer(row.querySelector('select[name$="[role_type]"]').value).appendChild(row);
                    applyPartyKind(row);
                    nextIndex++;
                    updateEmptyHints();
                });
            }

            document.addEventListener('click', function (event) {
                if (event.target.classList.contains('remove-party')) {
                    event.target.closest('.party-row').remove();
                    updateEmptyHints();
                }
            });

            document.addEventListener('change', function (event) {
                if (event.target.classList.contains('party-kind-select')) {
                    applyPartyKind(event.target.closest('.party-row'));
                }
                if (event.target.matches('select[name$="[role_type]"]')) {
                    regroup(event.target.closest('.party-row'));
                    updateEmptyHints();
                }
            });

            document.querySelectorAll('.party-row').forEach(applyPartyKind);
        })();
    </script>
@endsection
