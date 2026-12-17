@extends('layouts.app')

@section('title', 'Timetable')
@section('page-title', 'Timetable management')
@section('page-description', 'Review lecture schedules, assigned lecturers, and classroom locations.')
@section('page-action')
    @if($canManage)<a href="{{ route('timetable.create') }}" class="btn btn-primary px-3"><x-ui-icon name="plus" /> Add lecture</a>@endif
@endsection

@section('content')
    <section class="student-section module-panel">
        <div class="section-header"><div><h2>{{ auth()->user()->student ? 'My weekly schedule' : 'Lecture schedule' }}</h2><p>Time overlaps are blocked for the same program, lecturer, or classroom.</p></div></div>
        <div class="table-responsive">
            <table class="table student-table align-middle mb-0">
                <thead><tr><th>Day</th><th>Time</th><th>Course</th><th>Program & term</th><th>Lecturer</th><th>Classroom</th></tr></thead>
                <tbody>
                @forelse($entries as $entry)
                    <tr>
                        <td><strong>{{ $weekdays[$entry->weekday] }}</strong></td>
                        <td>{{ substr($entry->starts_at, 0, 5) }} – {{ substr($entry->ends_at, 0, 5) }}</td>
                        <td><span class="module-code">{{ $entry->courseOffering->course->code }}</span><strong class="d-block mt-1">{{ $entry->courseOffering->course->name }}</strong></td>
                        <td>{{ $entry->courseOffering->degreeProgram->code }}<span class="d-block text-muted small">{{ $entry->courseOffering->academic_year }} · Semester {{ $entry->courseOffering->semester }}</span></td>
                        <td>
                            @if($entry->courseOffering->lecturer)
                                <span class="person-cell">
                                    <x-profile-avatar :user="$entry->courseOffering->lecturer" size="sm" />
                                    <span>{{ $entry->courseOffering->lecturer->name }}</span>
                                </span>
                            @else
                                Not assigned
                            @endif
                        </td>
                        <td>{{ $entry->room }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="module-empty"><strong>No timetable entries yet</strong><span>Scheduled lectures for your courses will appear here.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="module-pagination">{{ $entries->links() }}</div>
    </section>
@endsection
