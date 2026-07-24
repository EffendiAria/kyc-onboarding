<div class="party-row">
    <div class="grid">
        <div>
            <label>Role</label>
            <select name="parties[{{ $index }}][role_type]">
                @foreach (['director' => 'Director', 'secretary' => 'Company Secretary', 'shareholder' => 'Shareholder', 'authorised_representative' => 'Authorised Representative'] as $value => $label)
                    <option value="{{ $value }}" @selected(optional($party)->role_type === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Party Type</label>
            <select name="parties[{{ $index }}][party_kind]">
                <option value="individual" @selected(optional($party)->party_kind !== 'entity')>Individual</option>
                <option value="entity" @selected(optional($party)->party_kind === 'entity')>Entity</option>
            </select>
        </div>
        <div>
            <label>Full Name</label>
            <input type="text" name="parties[{{ $index }}][name]" value="{{ optional($party)->name }}">
        </div>
        <div>
            <label>Nationality</label>
            <input type="text" name="parties[{{ $index }}][nationality]" value="{{ optional($party)->nationality }}">
        </div>
        <div>
            <label>ID Type</label>
            <input type="text" name="parties[{{ $index }}][id_type]" value="{{ optional($party)->id_type }}" placeholder="NRIC / FIN / UEN">
        </div>
        <div>
            <label>ID Number</label>
            <input type="text" name="parties[{{ $index }}][id_number]" value="{{ optional($party)->id_number }}">
        </div>
        <div>
            <label>Effective Interest (%)</label>
            <input type="number" step="0.01" min="0" max="100" name="parties[{{ $index }}][effective_interest]" value="{{ optional($party)->effective_interest }}">
        </div>
    </div>
    <button type="button" class="remove-party">Remove</button>
</div>
