@extends('layouts.internal')

@section('title', 'Submitted Cases')

@section('content')
    <h1>Submitted Cases</h1>
    <table>
        <thead>
        <tr>
            <th>Reference</th>
            <th>Company</th>
            <th>Status</th>
            <th>Submitted</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($cases as $case)
            <tr>
                <td>{{ $case->reference_number }}</td>
                <td>{{ $case->companyProfile->data['company_name'] ?? '—' }}</td>
                <td><span class="badge">{{ $case->status }}</span></td>
                <td>{{ $case->submitted_at?->format('d M Y H:i') }}</td>
                <td><a href="{{ route('internal.cases.show', $case) }}" style="color:#8ab4ff;">View</a></td>
            </tr>
        @empty
            <tr><td colspan="5">No submitted cases yet.</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
