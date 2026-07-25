@php $readOnly ??= false; @endphp
<div class="party-row" data-party-kind="{{ optional($party)->party_kind === 'entity' ? 'entity' : 'individual' }}">
    <div class="grid">
        <div>
            <label>Role</label>
            <select name="parties[{{ $index }}][role_type]" @disabled($readOnly)>
                @foreach (['director' => 'Director', 'secretary' => 'Company Secretary', 'shareholder' => 'Shareholder', 'authorised_representative' => 'Authorised Representative'] as $value => $label)
                    <option value="{{ $value }}" @selected(optional($party)->role_type === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @if ($readOnly)
                <input type="hidden" name="parties[{{ $index }}][role_type]" value="{{ optional($party)->role_type }}">
            @endif
        </div>
        <div>
            <label>Party Type</label>
            <select name="parties[{{ $index }}][party_kind]" class="party-kind-select" @disabled($readOnly)>
                <option value="individual" @selected(optional($party)->party_kind !== 'entity')>Individual</option>
                <option value="entity" @selected(optional($party)->party_kind === 'entity')>Entity</option>
            </select>
            @if ($readOnly)
                <input type="hidden" name="parties[{{ $index }}][party_kind]" value="{{ optional($party)->party_kind ?? 'individual' }}">
            @endif
        </div>
        <div>
            <label class="name-label">{{ optional($party)->party_kind === 'entity' ? 'Entity Name' : 'Full Name' }}</label>
            <input type="text" name="parties[{{ $index }}][name]" value="{{ optional($party)->name }}" @readonly($readOnly)>
        </div>
        <div class="field-nationality">
            <label>Nationality</label>
            <input type="text" name="parties[{{ $index }}][nationality]" value="{{ optional($party)->nationality }}" @readonly($readOnly)>
        </div>
        <div>
            <label>ID Type</label>
            <input type="text" name="parties[{{ $index }}][id_type]" value="{{ optional($party)->id_type }}" placeholder="{{ optional($party)->party_kind === 'entity' ? 'UEN' : 'NRIC / FIN / Passport' }}" @readonly($readOnly)>
        </div>
        <div>
            <label>ID Number</label>
            <input type="text" name="parties[{{ $index }}][id_number]" value="{{ optional($party)->id_number }}" @readonly($readOnly)>
        </div>
        <div>
            <label>Effective Interest (%)</label>
            <input type="number" step="0.01" min="0" max="100" name="parties[{{ $index }}][effective_interest]" value="{{ optional($party)->effective_interest }}" @readonly($readOnly)>
        </div>
    </div>
    @unless ($readOnly)
        <button type="button" class="remove-party">Remove</button>
    @endunless
</div>
