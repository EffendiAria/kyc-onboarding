@extends('layouts.internal')

@section('title', 'All Documents')

@section('content')
    <h1>All Documents</h1>

    <div class="card">
        <form method="GET" action="{{ route('internal.documents.index') }}" style="display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
            <div style="flex:1; min-width:220px;">
                <label>Search</label>
                <input type="search" name="q" value="{{ $search }}" placeholder="Filename, reference, company…">
            </div>
            <div>
                <label>Type</label>
                <select name="type">
                    <option value="all" @selected($type === 'all')>All</option>
                    <option value="supporting_document" @selected($type === 'supporting_document')>Supporting Document</option>
                    <option value="appointment_letter" @selected($type === 'appointment_letter')>Appointment Letter</option>
                    <option value="signed_appointment_letter" @selected($type === 'signed_appointment_letter')>Signed Appointment Letter</option>
                    <option value="bizfile" @selected($type === 'bizfile')>BizFile</option>
                </select>
            </div>
            <div>
                <button type="submit">Search</button>
            </div>
        </form>
    </div>

    <div class="card">
        <table class="data">
            <thead>
            <tr>
                <th>Case</th>
                <th>Company</th>
                <th>Type</th>
                <th>File</th>
                <th>Size</th>
                <th>Created</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($documents as $document)
                <tr>
                    <td>{{ $document->onboardingCase->reference_number }}</td>
                    <td>{{ $document->onboardingCase->companyProfile->data['company_name'] ?? '—' }}</td>
                    <td><span class="chip">{{ str($document->document_type)->headline() }}</span></td>
                    <td>{{ $document->original_filename ?? '—' }}</td>
                    <td>{{ $document->size ? number_format($document->size / 1024, 1).' KB' : '—' }}</td>
                    <td>{{ $document->created_at?->format('d M Y H:i') }}</td>
                    <td>
                        <a href="{{ route('internal.cases.show', $document->onboardingCase) }}">Case</a>
                        · <a href="{{ route('internal.documents.download', $document) }}">Download</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">No documents match this search.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $documents->links() }}</div>
@endsection
