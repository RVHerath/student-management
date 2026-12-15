@extends('layouts.app')

@section('title', 'Change Temporary Password')
@section('page-title', 'Set your new password')
@section('page-description', 'For account security, change the temporary password before continuing to your portal.')

@section('content')
    <section class="module-form-card password-change-card">
        <div class="module-form-heading">
            <span class="form-mark"><x-ui-icon name="lock" /></span>
            <div><h2>Choose a password only you know</h2><p>Your administrator gave you a temporary password to sign in for the first time.</p></div>
        </div>
        <form action="{{ route('password.change.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label class="form-label" for="current_password">Temporary password</label>
                <input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">New password</label>
                <input class="form-control" id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                <div class="form-text">Use at least 12 characters.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password_confirmation">Confirm new password</label>
                <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
            </div>
            <div class="module-form-actions">
                <button class="btn btn-primary px-4" type="submit">Update password and continue</button>
            </div>
        </form>
    </section>
@endsection
