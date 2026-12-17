@extends('layouts.app')

@section('title', 'Examinations')
@section('page-title', 'Examinations & results')
@section('page-description', 'Schedule examinations, enter marks, and publish results.')
@section('page-action')
    @if(auth()->user()->hasPermission('examinations.manage'))
        <a href="{{ route('examinations.create') }}" class="btn btn-primary px-3"><x-ui-icon name="plus" /> Schedule exam</a>
    @endif
@endsection

@section('content')
    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>{{ $canManage ? 'Examination schedule' : 'Your examinations' }}</h2><p>Marks are shown to students only after results are published.</p></div>
            <form action="{{ route('examinations.index') }}" method="GET" class="module-search">
                <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search exam, course, or type">
                <button class="btn btn-outline-primary" type="submit">Search</button>
                @if($search)<a class="btn btn-outline-secondary" href="{{ route('examinations.index') }}">Clear</a>@endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Examination</th><th>Course</th><th>Schedule</th><th>Duration</th><th>Maximum marks</th><th>Results</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                @forelse($examinations as $examination)
                    <tr>
                        <td><strong>{{ $examination->title }}</strong><span class="d-block text-muted small">{{ ucfirst($examination->type) }}</span></td>
                        <td><span class="module-code">{{ $examination->courseOffering->course->code }}</span><span class="d-block">{{ $examination->courseOffering->degreeProgram->code }}</span></td>
                        <td>{{ $examination->scheduled_at->format('M d, Y H:i') }}</td>
                        <td>{{ $examination->duration_minutes }} min</td>
                        <td>{{ $examination->max_marks }}</td>
                        <td><span class="status-pill {{ $examination->results_published_at ? 'is-active' : 'is-inactive' }}">{{ $examination->results_published_at ? 'Published' : 'Pending' }}</span></td>
                        <td class="text-end"><a href="{{ route('examinations.show', $examination) }}" class="btn btn-sm btn-outline-primary">{{ $canManage ? 'Manage' : 'View' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="module-empty"><strong>No examinations scheduled</strong><span>Scheduled examinations for your courses will be listed here.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="module-pagination">{{ $examinations->links() }}</div>
    </section>
@endsection
