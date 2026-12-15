@extends('layouts.app')

@section('title', 'Edit Student')
@section('page-title', 'Edit student details')
@section('page-description', 'Update the student record and linked login information.')

@section('content')
    <section class="student-section module-form-card">
        <div class="section-header">
            <div><h2>{{ $student->user->name ?? $student->name }}</h2><p>Make the required changes and save the record.</p></div>
        </div>

        <form action="{{ route('student.update', $student->id) }}" method="POST" class="row g-3">
            @csrf
            @method('PUT')

            <div class="col-md-6">
                <label for="reg_no" class="form-label">Student ID</label>
                <input id="reg_no" name="reg_no" class="form-control" value="{{ old('reg_no', $student->reg_no) }}" maxlength="255" required>
                @error('reg_no')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="name" class="form-label">Full name</label>
                <input id="name" name="name" class="form-control" value="{{ old('name', $student->user->name ?? $student->name) }}" maxlength="255" required>
                @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="email" class="form-label">Email address</label>
                <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $student->user->email ?? $student->email) }}" maxlength="255" required>
                @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="phone" class="form-label">Phone number</label>
                <input id="phone" name="phone" type="tel" class="form-control" value="{{ old('phone', $student->phone) }}" maxlength="20" required>
                @error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="dob" class="form-label">Date of birth</label>
                <input id="dob" name="dob" type="date" class="form-control" value="{{ old('dob', $student->dob) }}" required>
                @error('dob')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="Age" class="form-label">Age <span class="text-muted">(optional)</span></label>
                <input id="Age" name="Age" type="number" class="form-control" min="1" max="150" value="{{ old('Age', $student->Age) }}">
                @error('Age')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="gender" class="form-label">Gender</label>
                <select id="gender" name="gender" class="form-select" required>
                    <option value="">Select</option>
                    <option value="male" @selected(old('gender', $student->gender) === 'male')>Male</option>
                    <option value="female" @selected(old('gender', $student->gender) === 'female')>Female</option>
                    <option value="other" @selected(old('gender', $student->gender) === 'other')>Other</option>
                </select>
                @error('gender')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="Address" class="form-label">Address</label>
                <textarea id="Address" name="Address" class="form-control" rows="2" maxlength="255" required>{{ old('Address', $student->Address) }}</textarea>
                @error('Address')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 module-form-actions">
                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </section>
@endsection
