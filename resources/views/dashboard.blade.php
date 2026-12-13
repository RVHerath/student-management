@include('component.head')

<div class="dashboard-wrapper">

    <!-- Sidebar -->
    <aside class="sidebar">

        <!-- Brand -->
        <div class="sidebar-brand">
            <div class="brand-icon">S</div>
            <h2>Student<span>Hub</span></h2>
        </div>

        <!-- Main Menu -->
        <p class="sidebar-label">MAIN MENU</p>

        <nav class="sidebar-nav">

            <a href="{{ route('dashboard') }}" class="active">
                <span>▦</span> Dashboard
            </a>

            <a href="#students">
                <span>♙</span> All Students
            </a>

            <a href="{{ route('student.register') }}">
                <span>＋</span> Register Student
            </a>

        </nav>

        <!-- General Menu -->
        <p class="sidebar-label">GENERAL</p>

        <nav class="sidebar-nav">

            <a href="{{ route('admin.about') }}">
                <span>ⓘ</span> About Us
            </a>

            <a href="{{ route('admin.contact') }}">
                <span>✉</span> Contact Us
            </a>

        </nav>

        <!-- Logged-in Admin Profile -->
        <div class="sidebar-bottom">

            <div class="admin-profile">

                <div class="admin-avatar">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>

                <div class="admin-info">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ auth()->user()->email }}</small>
                </div>

            </div>

            <!-- Logout -->
            <form action="{{ route('admin.logout') }}" method="POST" class="mt-3">
                @csrf

                <button type="submit" class="btn btn-outline-light btn-sm w-100">
                    Logout
                </button>
            </form>

        </div>

    </aside>


    <!-- Main Content -->
    <main class="main-content">

        <!-- Topbar -->
        <header class="topbar">

            <div>
                <h1>Dashboard</h1>
                <p>Welcome back, {{ auth()->user()->name }}! Manage your students here.</p>
            </div>

            <a href="{{ route('student.register') }}"
               class="btn btn-primary">
                + Add New Student
            </a>

        </header>


        <!-- Success Message -->
        @if(session('success'))

            <div class="alert alert-success alert-dismissible fade show">

                {{ session('success') }}

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert">
                </button>

            </div>

        @endif


        <!-- Statistics -->
        <section class="stats-container">

            <!-- Total Students -->
            <div class="stat-card">

                <div class="stat-icon blue">♙</div>

                <div>
                    <p>Total Students</p>
                    <h2>{{ $totalStudents }}</h2>
                    <small>Registered students</small>
                </div>

            </div>


            <!-- Male Students -->
            <div class="stat-card">

                <div class="stat-icon green">♂</div>

                <div>
                    <p>Male Students</p>
                    <h2>{{ $students->where('gender', 'male')->count() }}</h2>
                    <small>Male registrations</small>
                </div>

            </div>


            <!-- Female Students -->
            <div class="stat-card">

                <div class="stat-icon purple">♀</div>

                <div>
                    <p>Female Students</p>
                    <h2>{{ $students->where('gender', 'female')->count() }}</h2>
                    <small>Female registrations</small>
                </div>

            </div>

        </section>


        <!-- Student Management -->
        <section class="student-section" id="students">

            <div class="section-header">

                <div>
                    <h2>Student Management</h2>
                    <p>View and manage registered students.</p>
                </div>

            </div>


            <!-- Search -->
            <div class="search-box">

                <input type="text"
                       id="studentSearch"
                       class="form-control"
                       placeholder="Search by ID, name, email or phone...">

            </div>


            <!-- Student Table -->
            <div class="table-responsive">

                <table class="table student-table">

                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Email Address</th>
                            <th>Phone Number</th>
                            <th>Details</th>
                            <th>Actions</th>
                        </tr>
                    </thead>


                    <tbody id="studentTable">

                        @forelse($students as $student)

                            <tr class="student-row">

                                <!-- Student ID -->
                                <td>
                                    <span class="student-id">
                                        {{ $student->reg_no }}
                                    </span>
                                </td>


                                <!-- Student Name -->
                                <td>

                                    <div class="student-name">

                                        <div class="student-avatar">
                                            {{ strtoupper(substr($student->name, 0, 1)) }}
                                        </div>

                                        <strong>{{ $student->name }}</strong>

                                    </div>

                                </td>


                                <!-- Email -->
                                <td>
                                    {{ $student->email ?? 'N/A' }}
                                </td>


                                <!-- Phone -->
                                <td>
                                    {{ $student->phone ?? 'N/A' }}
                                </td>

                                <!-- Student Details -->
                                <td>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-info"
                                            data-bs-toggle="modal"
                                            data-bs-target="#studentDetailsModal{{ $student->id }}">
                                        View Details
                                    </button>
                                </td>



                                <!-- Actions -->
                                <td>
                                    <div class="action-buttons">

                                        <a href="{{ route('student.edit', $student->id) }}"
                                        class="btn btn-sm btn-outline-primary">
                                            Edit
                                        </a>

                                        <form action="{{ route('student.delete', $student->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this student?');"
                                            style="display: inline;">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                Delete
                                            </button>

                                        </form>

                                    </div>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="empty-message">
                                    No students registered yet.
                                </td>
                            </tr>

                        @endforelse


                        <!-- No Search Results -->
                        <tr id="noSearchResults" style="display:none;">

                            <td colspan="6" class="empty-message">
                                No matching students found.
                            </td>

                        </tr>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- Footer -->
        <footer class="dashboard-footer">

            Student Management System &copy; {{ date('Y') }}

        </footer>

    </main>

</div>
        <!-- Student Details Modals -->
        @foreach($students as $student)

            <div class="modal fade"
                id="studentDetailsModal{{ $student->id }}"
                tabindex="-1"
                aria-hidden="true">

                <div class="modal-dialog modal-dialog-centered">

                    <div class="modal-content student-modal-content">

                        <div class="modal-header">
                            <h5 class="modal-title">Student Details</h5>

                            <button type="button"
                                    class="btn-close btn-close-white"
                                    data-bs-dismiss="modal"
                                    aria-label="Close">
                            </button>
                        </div>

                        <div class="modal-body">

                            <p><strong>Student ID:</strong> {{ $student->reg_no }}</p>

                            <p><strong>Name:</strong> {{ $student->name }}</p>

                            <p><strong>Email:</strong> {{ $student->email ?? 'N/A' }}</p>

                            <p><strong>Phone:</strong> {{ $student->phone ?? 'N/A' }}</p>

                            <p><strong>Address:</strong> {{ $student->Address }}</p>

                            <p><strong>Date of Birth:</strong> {{ $student->dob }}</p>

                            <p><strong>Age:</strong> {{ $student->Age ?? 'N/A' }}</p>

                            <p><strong>Gender:</strong> {{ ucfirst($student->gender ?? 'N/A') }}</p>

                        </div>

                        <div class="modal-footer">
                            <button type="button"
                                    class="btn btn-outline-info"
                                    data-bs-dismiss="modal">
                                Close
                            </button>
                        </div>

                    </div>

                </div>

            </div>

        @endforeach


<!-- Search Script -->
<script>

    document.getElementById('studentSearch').addEventListener('input', function () {

        const searchValue = this.value.toLowerCase().trim();

        const rows = document.querySelectorAll('.student-row');

        let visibleCount = 0;

        rows.forEach(function (row) {

            const rowText = row.innerText.toLowerCase();

            if (rowText.includes(searchValue)) {

                row.style.display = '';
                visibleCount++;

            } else {

                row.style.display = 'none';

            }

        });

        document.getElementById('noSearchResults').style.display =
            visibleCount === 0 ? '' : 'none';

    });

</script>


@include('component.script')
