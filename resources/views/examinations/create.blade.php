@extends('layouts.app')

@section('title', 'Schedule Examination')
@section('page-title', 'Schedule an examination')
@section('page-description', 'Set the examination date, duration, and marks for a course offering.')
@section('page-action')<a href="{{ route('examinations.index') }}" class="btn btn-outline-secondary">Back to examinations</a>@endsection

@section('content')
    <section class="module-form-card">
        <form action="{{ route('examinations.store') }}" method="POST">
            @csrf
            <div class="module-form-heading"><span class="form-mark">06</span><div><h2>Exam details</h2><p>After the exam, authorized staff can enter marks and publish them to enrolled students.</p></div></div>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="title">Examination title</label><input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="255" required></div>
                <div class="col-md-6">
                    <label class="form-label" for="course_offering_id">Course offering</label>
                    <select class="form-select" name="course_offering_id" id="course_offering_id" required>
                        <option value="">Select an offering</option>
                        @foreach($offerings as $offering)<option value="{{ $offering->id }}" @selected(old('course_offering_id') == $offering->id)>{{ $offering->course->code }} · {{ $offering->degreeProgram->code }} · {{ $offering->academic_year }} S{{ $offering->semester }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label" for="type">Exam type</label><select class="form-select" id="type" name="type" required>@foreach(['midterm' => 'Midterm', 'final' => 'Final', 'practical' => 'Practical', 'other' => 'Other'] as $value => $label)<option value="{{ $value }}" @selected(old('type', 'final') === $value)>{{ $label }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label" for="duration_minutes">Duration (minutes)</label><input class="form-control" type="number" id="duration_minutes" name="duration_minutes" value="{{ old('duration_minutes', 120) }}" min="1" max="600" required></div>
                <div class="col-md-3"><label class="form-label" for="max_marks">Maximum marks</label><input class="form-control" type="number" id="max_marks" name="max_marks" value="{{ old('max_marks', 100) }}" min="0.5" step="0.5" max="10000" required></div>
                <div class="col-md-3"><label class="form-label" for="scheduled_at">Date and time</label><input class="form-control" type="datetime-local" id="scheduled_at" name="scheduled_at" value="{{ old('scheduled_at', now()->addWeek()->format('Y-m-d\TH:i')) }}" required></div>
            </div>
            <div class="module-form-actions"><a href="{{ route('examinations.index') }}" class="btn btn-outline-secondary">Cancel</a><button type="submit" class="btn btn-primary px-4">Schedule examination</button></div>
        </form>
    </section>
@endsection
