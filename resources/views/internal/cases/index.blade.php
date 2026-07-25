@extends('layouts.internal')

@section('title', 'Submitted Cases')

@section('content')
    <h1>Submitted Cases</h1>
    <div class="card">
        <table class="data">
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
                @php
                    $statusChip = match ($case->status) {
                        'approved', 'appointed' => 'ok',
                        'rejected' => 'critical',
                        'under_review' => 'warn',
                        default => 'pending',
                    };
                @endphp
                <tr>
                    <td>{{ $case->reference_number }}</td>
                    <td>{{ $case->companyProfile->data['company_name'] ?? '—' }}</td>
                    <td><span class="chip {{ $statusChip }}">{{ str($case->status)->headline() }}</span></td>
                    <td>{{ $case->submitted_at?->format('d M Y H:i') }}</td>
                    <td><a href="{{ route('internal.cases.show', $case) }}">View</a></td>
                </tr>
            @empty
                <tr><td colspan="5">No submitted cases yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
