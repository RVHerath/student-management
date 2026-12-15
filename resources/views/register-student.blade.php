
@include('component.head')

<div class="container mt-4 mb-5 student-register-page">

    <h2 class="mb-4">Student Registration</h2>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('student.store') }}" method="POST">

        @csrf

        <div class="row g-3">

            <!-- Student ID -->
            <div class="col-md-6">
                <label class="form-label">Student ID</label>
                <input type="text"
                       name="reg_no"
                       class="form-control"
                       placeholder="Enter Student ID"
                       value="{{ old('reg_no') }}"
                       required>
            </div>

            <!-- Full Name -->
            <div class="col-md-6">
                <label class="form-label">Full Name</label>
                <input type="text"
                       name="name"
                       class="form-control"
                       placeholder="Enter Full Name"
                       value="{{ old('name') }}"
                       required>
            </div>

            <!-- Email Address -->
            <div class="col-md-6">
                <label class="form-label">Email Address</label>
                <input type="email"
                       name="email"
                       class="form-control"
                       placeholder="Enter Email Address"
                       value="{{ old('email') }}"
                       required>
            </div>

            <!-- Phone Number -->
            <div class="col-md-6">
                <label class="form-label">Phone Number</label>
                <input type="tel"
                       name="phone"
                       class="form-control"
                       placeholder="Enter Phone Number"
                       value="{{ old('phone') }}"
                       required>
            </div>

            <!-- Date of Birth -->
            <div class="col-md-6">
                <label class="form-label">Date of Birth</label>
                <input type="date"
                       name="dob"
                       class="form-control"
                       value="{{ old('dob') }}"
                       required>
            </div>

            <!-- Age -->
            <div class="col-md-6">
                <label class="form-label">Age</label>
                <input type="number"
                       name="Age"
                       class="form-control"
                       placeholder="Enter Age"
                       value="{{ old('Age') }}">
            </div>

            <!-- Gender -->
            <div class="col-md-6">
                <label class="form-label">Gender</label>
                <select name="gender" class="form-select" required>
                    <option value="">Select Gender</option>
                    <option value="male" {{ old('gender') == 'male' ? 'selected' : '' }}>Male</option>
                    <option value="female" {{ old('gender') == 'female' ? 'selected' : '' }}>Female</option>
                    <option value="other" {{ old('gender') == 'other' ? 'selected' : '' }}>Other</option>
                </select>
            </div>

            <!-- Address -->
            <div class="col-md-6">
                <label class="form-label">Address</label>
                <textarea name="Address"
                          class="form-control"
                          rows="1"
                          placeholder="Enter Student Address"
                          required>{{ old('Address') }}</textarea>
            </div>

            <!-- Register Button -->
            <div class="col-12 text-center">
                <button type="submit" class="btn btn-register-student">
                    Register Student
                </button>
            </div>

        </div>

    </form>

</div>

@include('component.script')

</body>
</html>
