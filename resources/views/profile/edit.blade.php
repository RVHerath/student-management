@extends('layouts.app')

@section('title', 'My profile')
@section('page-title', 'My profile')
@section('page-description', 'Update the profile photo shown to signed-in StudentHub users.')

@section('content')
    <section class="module-form-card profile-photo-card">
        <div class="module-form-heading">
            <x-profile-avatar :user="$user" size="xl" :alt="'Profile photo of '.$user->name" />
            <div>
                <h2>{{ $user->name }}</h2>
                <p>{{ $user->email }}</p>
            </div>
        </div>

        <form action="{{ route('profile.photo.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <label class="form-label" for="profile-photo">Profile photo</label>
            <input
                class="form-control"
                id="profile-photo"
                name="photo"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                aria-describedby="profile-photo-help"
                required
            >
            <p class="form-hint mt-2" id="profile-photo-help">
                JPG, PNG, or WebP. Maximum 2 MB; image dimensions from 96 × 96 to 4096 × 4096 pixels.
                Signed-in users can see your photo next to your name.
            </p>

            <div class="module-form-actions">
                @if($user->profile_photo_path)
                    <button class="btn btn-outline-danger" type="submit" form="remove-profile-photo">Remove photo</button>
                @endif
                <button class="btn btn-primary px-4" type="submit">Save photo</button>
            </div>
        </form>

        @if($user->profile_photo_path)
            <form id="remove-profile-photo" action="{{ route('profile.photo.destroy') }}" method="POST">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </section>
@endsection
