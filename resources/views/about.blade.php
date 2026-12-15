@extends('layouts.app')

@section('title', 'About StudentHub')
@section('page-title', 'About StudentHub')
@section('page-description', 'A shared workspace for university administration and academic services.')

@section('content')
    <section class="student-section module-panel">
        <div class="section-header">
            <div>
                <h2>Academic operations, connected</h2>
                <p>StudentHub brings student records and day-to-day academic work together.</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-md-6">
                <h3 class="h6 fw-bold">For university teams</h3>
                <p class="text-muted mb-0">Manage faculties, departments, degree programs, courses, and term offerings from one place.</p>
            </div>
            <div class="col-md-6">
                <h3 class="h6 fw-bold">For teaching and learning</h3>
                <p class="text-muted mb-0">Keep enrollment, attendance, assessments, results, schedules, fees, and announcements connected to student accounts.</p>
            </div>
        </div>
    </section>
@endsection
