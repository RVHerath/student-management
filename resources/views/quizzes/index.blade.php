@extends('layouts.app')

@section('title', 'Quizzes')
@section('page-title', 'Quiz management')
@section('page-description', $canManage ? 'Create quizzes, review attempts, and publish marks and feedback.' : 'Take quizzes for your currently enrolled courses and review published results.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/quizzes/css/quizzes.css') }}">
@endpush
@section('page-action')
    @if($canManage)<a href="{{ route('quizzes.create') }}" class="btn btn-primary px-3"><x-ui-icon name="plus" /> Create quiz</a>@endif
@endsection

@section('content')
    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>{{ $canManage ? 'Course quizzes' : 'Available quizzes' }}</h2><p>Quiz visibility follows your course and role permissions.</p></div>
            <form action="{{ route('quizzes.index') }}" method="GET" class="module-search">
                <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search quiz or course">
                <button class="btn btn-outline-primary" type="submit">Search</button>
                @if($search)<a class="btn btn-outline-secondary" href="{{ route('quizzes.index') }}">Clear</a>@endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Quiz</th><th>Course</th><th>Availability</th><th>Questions</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                @forelse($quizzes as $quiz)
                    <tr>
                        <td><strong>{{ $quiz->title }}</strong><span class="d-block text-muted small">{{ $quiz->duration_minutes }} minute limit · {{ $quiz->max_attempts }} attempt(s)</span></td>
                        <td><span class="module-code">{{ $quiz->courseOffering->course->code }}</span><span class="d-block">{{ $quiz->courseOffering->degreeProgram->code }}</span></td>
                        <td>{{ $quiz->opens_at->format('M d, H:i') }}<span class="d-block text-muted small">until {{ $quiz->closes_at->format('M d, H:i') }}</span></td>
                        <td>{{ $quiz->questions_count }}</td>
                        <td><span class="status-pill {{ $quiz->status === 'published' ? 'is-active' : 'is-inactive' }}">{{ ucfirst($quiz->status) }}</span></td>
                        <td class="text-end"><a href="{{ route('quizzes.show', $quiz) }}" class="btn btn-sm btn-outline-primary">{{ $canManage ? 'Manage' : 'View' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="module-empty"><strong>No quizzes available</strong><span>Published quizzes for your courses will appear here.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="module-pagination">{{ $quizzes->links() }}</div>
    </section>
@endsection
