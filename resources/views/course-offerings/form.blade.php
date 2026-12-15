@extends('layouts.app')

@section('title', isset($offering) ? 'Edit Offering' : 'Add Offering')
@section('page-title', isset($offering) ? 'Edit course offering' : 'Create a course offering')
@section('page-description', 'Choose the course, program, academic term, and lecturer for this offering.')
@section('page-action')<a href="{{ route('course-offerings.index') }}" class="btn btn-outline-secondary">Back to offerings</a>@endsection

@section('content')
    <section class="module-form-card">
        <form action="{{ isset($offering) ? route('course-offerings.update', $offering) : route('course-offerings.store') }}" method="POST">
            @csrf
            @if(isset($offering)) @method('PUT') @endif
            <div class="module-form-heading"><span class="form-mark">02</span><div><h2>Offering setup</h2><p>Offer a course only under a degree program linked to its catalogue record.</p></div></div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="course_id" class="form-label">Course</label>
                    <select class="form-select" name="course_id" id="course_id" required>
                        <option value="">Select a course</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}" @selected(old('course_id', $offering->course_id ?? '') == $course->id)>{{ $course->code }} · {{ $course->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="degree_program_id" class="form-label">Degree program</label>
                    <select class="form-select" name="degree_program_id" id="degree_program_id" required>
                        <option value="">Select a program</option>
                        @foreach($degreePrograms as $program)
                            <option value="{{ $program->id }}" @selected(old('degree_program_id', $offering->degree_program_id ?? '') == $program->id)>{{ $program->code }} · {{ $program->name }}</option>
                        @endforeach
                    </select>
                    @error('degree_program_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="academic_year" class="form-label">Academic year</label>
                    <input class="form-control" name="academic_year" id="academic_year" value="{{ old('academic_year', $offering->academic_year ?? now()->year.'/'.(now()->year + 1)) }}" placeholder="2026/2027" pattern="\d{4}/\d{4}" title="Use the format YYYY/YYYY" required>
                </div>
                <div class="col-md-3">
                    <label for="semester" class="form-label">Semester</label>
                    <select class="form-select" name="semester" id="semester" required>
                        <option value="1" @selected(old('semester', $offering->semester ?? 1) == 1)>Semester 1</option>
                        <option value="2" @selected(old('semester', $offering->semester ?? '') == 2)>Semester 2</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Enrollment status</label>
                    <select class="form-select" name="status" id="status" required>
                        <option value="open" @selected(old('status', $offering->status ?? 'open') === 'open')>Open</option>
                        <option value="closed" @selected(old('status', $offering->status ?? '') === 'closed')>Closed</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="lecturer_user_id" class="form-label">Assigned lecturer <span class="text-muted">(optional)</span></label>
                    <select class="form-select" name="lecturer_user_id" id="lecturer_user_id">
                        <option value="">Unassigned</option>
                        @foreach($lecturers as $lecturer)
                            <option value="{{ $lecturer->id }}" @selected(old('lecturer_user_id', $offering->lecturer_user_id ?? '') == $lecturer->id)>{{ $lecturer->name }} · {{ $lecturer->email }}</option>
                        @endforeach
                    </select>
                    @error('lecturer_user_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="module-form-actions">
                <a href="{{ route('course-offerings.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button class="btn btn-primary px-4" type="submit">{{ isset($offering) ? 'Save changes' : 'Create offering' }}</button>
            </div>
        </form>
    </section>
@endsection
