@props(['user' => null, 'name' => null, 'size' => 'md', 'alt' => ''])

@php
    $displayName = $name ?? $user?->name ?? 'User';
    $viewer = auth()->user();
    $canViewPhoto = $viewer && $user
        && ($viewer->is($user) || $viewer->hasPermission('users.view'));
    $photoUrl = $canViewPhoto && $user->profile_photo_path
        ? route('profile-photos.show', $user, false)
        : null;
@endphp

<span {{ $attributes->class(['profile-avatar', 'profile-avatar--'.$size]) }}
    @if($alt !== '') role="img" aria-label="{{ $alt }}" @else aria-hidden="true" @endif>
    @if($photoUrl)
        <img src="{{ $photoUrl }}" alt="" loading="lazy">
    @else
        {{ mb_strtoupper(mb_substr($displayName, 0, 1)) }}
    @endif
</span>
