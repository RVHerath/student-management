@extends('layouts.app')

@section('title', 'Register Student')
@section('page-title', 'Register a student')
@section('page-description', 'Add a student record and create their login account.')

@section('content')
    <section class="student-section module-form-card">
        <div class="section-header">
            <div><h2>Student details</h2><p>Fields marked as required must be completed.</p></div>
        </div>

        <form action="{{ route('student.store') }}" method="POST" class="row g-3">
            @csrf

            <div class="col-md-6">
                <label for="reg_no" class="form-label">Student ID</label>
                <input id="reg_no" name="reg_no" class="form-control" value="{{ old('reg_no') }}" maxlength="255" required>
                @error('reg_no')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="degree_program_id" class="form-label">Degree program</label>
                <select id="degree_program_id" name="degree_program_id" class="form-select" required>
                    <option value="">Select the student's degree program</option>
                    @foreach($degreePrograms as $program)
                        <option value="{{ $program->id }}" @selected(old('degree_program_id') == $program->id)>
                            {{ $program->code }} · {{ $program->name }}
                        </option>
                    @endforeach
                </select>
                @error('degree_program_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="name" class="form-label">Full name</label>
                <input id="name" name="name" class="form-control" value="{{ old('name') }}" maxlength="255" autocomplete="name" required>
                @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="email" class="form-label">Email address</label>
                <input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
                @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="phone" class="form-label">Phone number</label>
                <input id="phone" name="phone" type="tel" class="form-control" value="{{ old('phone') }}" maxlength="20" autocomplete="tel" required>
                @error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="dob" class="form-label">Date of birth</label>
                <input id="dob" name="dob" type="date" class="form-control" value="{{ old('dob') }}" required>
                @error('dob')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="Age" class="form-label">Age <span class="text-muted">(optional)</span></label>
                <input id="Age" name="Age" type="number" class="form-control" min="1" max="150" value="{{ old('Age') }}">
                @error('Age')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="gender" class="form-label">Gender</label>
                <select id="gender" name="gender" class="form-select" required>
                    <option value="">Select</option>
                    <option value="male" @selected(old('gender') === 'male')>Male</option>
                    <option value="female" @selected(old('gender') === 'female')>Female</option>
                    <option value="other" @selected(old('gender') === 'other')>Other</option>
                </select>
                @error('gender')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="Address" class="form-label">Address</label>
                <textarea id="Address" name="Address" class="form-control" rows="2" maxlength="255" autocomplete="street-address" required>{{ old('Address') }}</textarea>
                @error('Address')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 module-form-actions">
                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary" @disabled($degreePrograms->isEmpty())>Register student</button>
            </div>
        </form>
    </section>
    @if($degreePrograms->isEmpty())
        <div class="alert alert-warning mt-3" role="alert">Add an active degree program before registering a student.</div>
    @endif
    <p class="form-hint mt-3">Record the degree program now. Students choose a specialization starting in Year 3, Semester 1. After approval, the student must verify their email before receiving a separate password setup link.</p>
@endsection
