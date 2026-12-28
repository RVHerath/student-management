@extends('layouts.app')

@section('title', 'Notifications')
@section('page-title', 'Notifications & announcements')
@section('page-description', 'University announcements and student-specific academic updates.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/announcements/index/css/index.css') }}">
@endpush

@section('content')
    @if($canManage)
        <section class="module-form-card mb-4">
            <div class="module-form-heading">
                <span class="form-mark"><x-ui-icon name="bell" /></span>
                <div><h2>Publish an announcement</h2><p>Share a campus update with students, staff, or one person.</p></div>
            </div>
            <form action="{{ route('notifications.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-lg-7">
                        <label class="form-label" for="title">Title</label>
                        <input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="255" required>
                    </div>
                    <div class="col-lg-5">
                        <label class="form-label" for="audience">Audience</label>
                        <select class="form-select" id="audience" name="audience" required>
                            <option value="all" @selected(old('audience', 'all') === 'all')>Everyone</option>
                            <option value="students" @selected(old('audience') === 'students')>Students</option>
                            <option value="staff" @selected(old('audience') === 'staff')>Staff</option>
                            <option value="individual" @selected(old('audience') === 'individual')>One user</option>
                        </select>
                    </div>
                    <div class="col-12 {{ old('audience') === 'individual' ? '' : 'd-none' }}" id="recipient-field">
                        <label class="form-label" for="target_user_id">Recipient</label>
                        <select class="form-select" name="target_user_id" id="target_user_id">
                            <option value="">Select a recipient</option>
                            @foreach($recipients as $recipient)
                                <option value="{{ $recipient->id }}" @selected(old('target_user_id') == $recipient->id)>{{ $recipient->name }} · {{ $recipient->email }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="body">Message</label>
                        <textarea class="form-control" id="body" name="body" rows="3" maxlength="5000" required>{{ old('body') }}</textarea>
                    </div>
                </div>
                <div class="module-form-actions"><button class="btn btn-primary px-4" type="submit">Publish announcement</button></div>
            </form>
        </section>
    @endif

    <section class="student-section module-panel">
        <div class="section-header">
            <div><h2>Your notifications</h2><p>Unread updates are highlighted. Mark them read when reviewed.</p></div>
        </div>
        <div class="announcement-list">
            @forelse($notifications as $announcement)
                @php($isRead = $announcement->reads->isNotEmpty())
                <article class="announcement-card {{ $isRead ? '' : 'announcement-unread' }}">
                    <div class="announcement-meta">
                        <span class="status-pill {{ $isRead ? 'is-inactive' : 'is-active' }}">{{ $isRead ? 'Read' : 'New' }}</span>
                        <span>{{ $announcement->published_at->format('M d, Y · g:i A') }}</span>
                        <span>{{ ucfirst($announcement->audience) }}</span>
                    </div>
                    <h3>{{ $announcement->title }}</h3>
                    <p>{{ $announcement->body }}</p>
                    <div class="announcement-footer">
                        <span>Posted by {{ $announcement->creator->name }}</span>
                        @unless($isRead)
                            <form action="{{ route('notifications.read', $announcement) }}" method="POST">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary" type="submit">Mark as read</button>
                            </form>
                        @endunless
                    </div>
                </article>
            @empty
                <div class="module-empty"><strong>No notifications yet</strong><span>New announcements and course updates will show here.</span></div>
            @endforelse
        </div>
        <div class="module-pagination">{{ $notifications->withQueryString()->links() }}</div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/pages/announcements/index/js/index.js') }}"></script>
@endpush
