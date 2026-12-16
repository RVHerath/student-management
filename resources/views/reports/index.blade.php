@extends('layouts.app')

@section('title', 'Reports & Analytics')
@section('page-title', 'Reports & analytics')
@section('page-description', 'Academic activity summaries, filtered to your authorized course offerings.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/reports/index/css/index.css') }}">
@endpush

@section('content')
    <div class="row g-3 report-summary-grid">
        <div class="col-sm-6 col-xl-3"><article class="report-stat-card"><span>Course offerings</span><strong>{{ number_format($summary['offerings']) }}</strong><small>Within your access scope</small></article></div>
        <div class="col-sm-6 col-xl-3"><article class="report-stat-card"><span>Active enrollments</span><strong>{{ number_format($summary['enrollments']) }}</strong><small>Currently enrolled students</small></article></div>
        <div class="col-sm-6 col-xl-3"><article class="report-stat-card"><span>Attendance records</span><strong>{{ number_format($summary['attendance']) }}</strong><small>Marked attendance entries</small></article></div>
        <div class="col-sm-6 col-xl-3"><article class="report-stat-card"><span>Published results</span><strong>{{ number_format($summary['results']) }}</strong><small>Student results released</small></article></div>
    </div>

    <section class="student-section module-panel mt-4">
        <div class="section-header report-toolbar">
            <div><h2>Explore a report</h2><p>Export CSV files that open in Excel, or print this page and choose “Save as PDF”.</p></div>
            <div class="d-flex gap-2 flex-wrap">
                <form action="{{ route('reports.index') }}" method="GET" class="d-flex gap-2">
                    <select class="form-select" name="type" aria-label="Report type">@foreach($types as $reportType)<option value="{{ $reportType }}" @selected($type === $reportType)>{{ ucfirst($reportType) }}</option>@endforeach</select>
                    <button class="btn btn-outline-primary" type="submit">View report</button>
                </form>
                @if(auth()->user()->hasPermission('reports.export'))
                    <a class="btn btn-primary" href="{{ route('reports.export', ['type' => $type]) }}">Export CSV</a>
                @endif
                <button class="btn btn-outline-secondary" id="printReport" type="button">Print / Save PDF</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr>@foreach($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse($preview as $row)
                        <tr>@foreach($row as $value)<td>{{ $value ?? '—' }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="9"><div class="module-empty"><strong>No report data</strong><span>There are no records available in this report yet.</span></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="report-preview-note">Showing the first 10 records for preview. Export CSV to download the full authorized report.</p>
    </section>

@endsection

@push('scripts')
    <script src="{{ asset('assets/pages/reports/index/js/index.js') }}"></script>
@endpush
