<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071a2c">
    <title>Student Registration | StudentHub</title>
    <link rel="stylesheet" href="{{ asset('assets/bootstrap-5.3.9-dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/auth.css') }}?v=6">
    @include('components.sweetalert-styles')
</head>
<body>
<main class="student-self-register">
    <section class="student-self-register-card">
        <a class="vs-brand" href="{{ route('admin.login') }}">
            <span class="vs-brand-icon">S</span>
            <span>StudentHub</span>
        </a>
        <div class="vs-heading">
            <h1 class="vs-h1">Create your student account</h1>
            <p class="vs-sub">Register your details and choose your own password. An administrator will review your account before portal access is enabled.</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Please correct the following:</strong>
                <ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form action="{{ route('student.self-register.store') }}" method="POST" autocomplete="on">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="reg_no">Student registration number</label>
                    <input class="form-control" id="reg_no" name="reg_no" value="{{ old('reg_no') }}" maxlength="255" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="name">Full name</label>
                    <input class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="name" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email address</label>
                    <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone">Phone number</label>
                    <input class="form-control" id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="20" autocomplete="tel" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="dob">Date of birth</label>
                    <input class="form-control" id="dob" name="dob" type="date" value="{{ old('dob') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="Age">Age (optional)</label>
                    <input class="form-control" id="Age" name="Age" type="number" min="1" max="150" value="{{ old('Age') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="gender">Gender</label>
                    <select class="form-select" id="gender" name="gender" required>
                        <option value="">Select</option>
                        <option value="male" @selected(old('gender') === 'male')>Male</option>
                        <option value="female" @selected(old('gender') === 'female')>Female</option>
                        <option value="other" @selected(old('gender') === 'other')>Other</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="Address">Address</label>
                    <input class="form-control" id="Address" name="Address" value="{{ old('Address') }}" maxlength="255" autocomplete="street-address" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password">Create password</label>
                    <input class="form-control" id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                    <div class="form-text">Use at least 12 characters.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirmation">Confirm password</label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                </div>
                <div class="col-12 d-grid mt-4">
                    <button class="btn btn-primary btn-lg" type="submit">Submit student registration</button>
                </div>
            </div>
        </form>
        <p class="student-signup-prompt mt-4 mb-0">Already registered? <a href="{{ route('admin.login') }}">Sign in</a></p>
    </section>
</main>
@include('components.sweetalert-messages')
@include('components.sweetalert-scripts')
</body>
</html>
