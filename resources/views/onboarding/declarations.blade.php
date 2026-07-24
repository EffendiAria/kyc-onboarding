@extends('layouts.onboarding')

@section('title', 'Declarations')

@section('content')
    <h1>Declarations</h1>
    <p class="help">The following declarations are made by you, the applicant, on behalf of the company. They will be
        verified by our compliance team after submission.</p>

    <form method="POST" action="{{ route('onboarding.declarations.store', $case) }}">
        @csrf

        <h2>Ultimate Beneficial Owner (UBO) Declaration</h2>
        <p class="help">A UBO is any individual who ultimately owns or controls 25% or more of the company, whether
            directly or indirectly.</p>
        <label class="radio-row"><input type="radio" name="ubo_declaration" value="all_disclosed" required>
            I confirm all UBOs have been fully disclosed in the Business Information provided.</label>
        <label class="radio-row"><input type="radio" name="ubo_declaration" value="undisclosed_present" required>
            There is a UBO that has not yet been disclosed in the Business Information provided.</label>
        <label class="radio-row"><input type="radio" name="ubo_declaration" value="not_sure" required>
            I am not sure whether all UBOs have been identified.</label>
        <label>Additional details (if applicable)</label>
        <textarea name="ubo_details"></textarea>

        <h2>Politically Exposed Person (PEP) Declaration</h2>
        <p class="help">A PEP is an individual who holds, or has held, a prominent public function, or is closely
            associated with such a person.</p>
        <label class="radio-row"><input type="radio" name="pep_declaration" value="none" required>
            No director, shareholder, or beneficial owner is a PEP.</label>
        <label class="radio-row"><input type="radio" name="pep_declaration" value="pep_present" required>
            A director, shareholder, or beneficial owner is, or is related to, a PEP.</label>
        <label class="radio-row"><input type="radio" name="pep_declaration" value="not_sure" required>
            I am not sure.</label>
        <label>Additional details (if applicable)</label>
        <textarea name="pep_details"></textarea>

        <h2>Other Declarations</h2>
        <label class="checkbox-row">
            <input type="checkbox" name="other_declarations[accurate_information]" value="1" required>
            I confirm that all information provided in this application is true, complete, and accurate to the best of
            my knowledge.
        </label>
        <label class="checkbox-row">
            <input type="checkbox" name="other_declarations[authorised_to_act]" value="1" required>
            I confirm that I am authorised to act, and to make these declarations, on behalf of the company.
        </label>

        <div class="actions">
            <a href="{{ route('onboarding.review', $case) }}" class="btn secondary">Back</a>
            <button type="submit">Continue</button>
        </div>
    </form>
@endsection
