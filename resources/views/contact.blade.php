@extends('layouts.app')

@section('title', 'Contact Support')
@section('page-title', 'Contact support')
@section('page-description', "For account or access help, contact your university's StudentHub administrator.")

@section('content')
    <section class="student-section module-panel">
        <div class="section-header">
            <div>
                <h2>Need help with your account?</h2>
                <p>Your university administrator can help with access, account approval, and course information.</p>
            </div>
        </div>
        <div class="alert alert-info mb-0" role="note">
            For your security, do not send your password in an email or support request.
        </div>
    </section>
@endsection
