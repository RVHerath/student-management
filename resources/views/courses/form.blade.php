@extends('layouts.app')

@section('title', isset($course) ? 'Edit Course' : 'Add Course')
@section('page-title', isset($course) ? 'Edit course' : 'Create a course')
@section('page-description', 'Define the course details and the degree programs that include it.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/courses/form/css/form.css') }}">
@endpush
@section('page-action')
    <a href="{{ route('courses.index') }}" class="btn btn-outline-secondary">Back to courses</a>
@endsection

@section('content')
    <section class="module-form-card">
        <form action="{{ isset($course) ? route('courses.update', $course) : route('courses.store') }}" method="POST">
            @csrf
            @if(isset($course)) @method('PUT') @endif
            <div class="module-form-heading"><span class="form-mark">01</span><div><h2>Course details</h2><p>Use a unique course code so it can be identified throughout the academic system.</p></div></div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="code">Course code</label>
                    <input class="form-control" id="code" name="code" value="{{ old('code', $course->code ?? '') }}" maxlength="30" required>
                    @error('code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="name">Course name</label>
                    <input class="form-control" id="name" name="name" value="{{ old('name', $course->name ?? '') }}" maxlength="255" required>
                    @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="credits">Credits</label>
                    <input class="form-control" type="number" id="credits" name="credits" value="{{ old('credits', $course->credits ?? 3) }}" min="1" max="30" required>
                    @error('credits')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="active" @selected(old('status', $course->status ?? 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $course->status ?? '') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="description">Description <span class="text-muted">(optional)</span></label>
                    <textarea class="form-control" id="description" name="description" rows="3" maxlength="5000">{{ old('description', $course->description ?? '') }}</textarea>
                </div>
                <div class="col-12">
                    <fieldset>
                        <legend class="form-label">Degree programs</legend>
                        <p class="form-hint">Choose at least one active program where this course is part of the curriculum.</p>
                        <div class="program-picker">
                            @php($selectedProgramIds = old('degree_program_ids', isset($course) ? $course->degreePrograms->modelKeys() : []))
                            @forelse($degreePrograms as $program)
                                <label class="program-option">
                                    <input type="checkbox" name="degree_program_ids[]" value="{{ $program->id }}" @checked(in_array($program->id, $selectedProgramIds))>
                                    <span><strong>{{ $program->code }}</strong><small>{{ $program->name }}</small></span>
                                </label>
                            @empty
                                <p class="text-muted mb-0">Create an active degree program before adding a course.</p>
                            @endforelse
                        </div>
                        @error('degree_program_ids')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        @error('degree_program_ids.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </fieldset>
                </div>
            </div>
            <div class="module-form-actions">
                <a href="{{ route('courses.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button class="btn btn-primary px-4" type="submit">{{ isset($course) ? 'Save changes' : 'Create course' }}</button>
            </div>
        </form>
    </section>
@endsection
