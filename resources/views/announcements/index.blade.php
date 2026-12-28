@extends('layouts.app')

@section('title', 'Notifications')
@section('page-title', 'Notifications & announcements')
@section('page-description', 'University announcements and student-specific academic updates.')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/pages/announcements/index/css/index.css') }}">
@endpush

@section('content')
    <ul class="nav nav-tabs notification-tabs mb-4" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="notifications-tab" data-bs-toggle="tab" data-bs-target="#notifications-panel" type="button" role="tab" aria-controls="notifications-panel" aria-selected="true">
                Notifications
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="lecture-notes-tab" data-bs-toggle="tab" data-bs-target="#lecture-notes-panel" type="button" role="tab" aria-controls="lecture-notes-panel" aria-selected="false">
                Lecture Notes
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="notifications-panel" role="tabpanel" aria-labelledby="notifications-tab">
            <section class="student-section module-panel">
                <div class="section-header"><div><h2>Your notifications</h2><p>Unread updates are highlighted. Mark them read when reviewed.</p></div></div>
                <div class="announcement-list">
                    @forelse($notifications as $announcement)
                        @php($isRead = $announcement->reads->isNotEmpty())
                        <article class="announcement-card {{ $isRead ? '' : 'announcement-unread' }}">
                            <div class="announcement-meta"><span class="status-pill {{ $isRead ? 'is-inactive' : 'is-active' }}">{{ $isRead ? 'Read' : 'New' }}</span><span>{{ $announcement->published_at->format('M d, Y · g:i A') }}</span><span>{{ ucfirst($announcement->audience) }}</span></div>
                            <h3>{{ $announcement->title }}</h3>
                            <p>{{ $announcement->body }}</p>
                            <div class="announcement-footer"><span>Posted by {{ $announcement->creator->name }}</span>@unless($isRead)<form action="{{ route('notifications.read', $announcement) }}" method="POST">@csrf<button class="btn btn-sm btn-outline-primary" type="submit">Mark as read</button></form>@endunless</div>
                        </article>
                    @empty
                        <div class="module-empty"><strong>No notifications yet</strong><span>New announcements and course updates will show here.</span></div>
                    @endforelse
                </div>
                <div class="module-pagination">{{ $notifications->withQueryString()->links() }}</div>
            </section>
        </div>

        <div class="tab-pane fade" id="lecture-notes-panel" role="tabpanel" aria-labelledby="lecture-notes-tab">
            @if($canManage)
                <section class="module-form-card mb-4">
                    <div class="module-form-heading"><span class="form-mark"><x-ui-icon name="mail" /></span><div><h2>Publish an announcement or lecture note</h2><p>Send a notice or share a file or Google Drive link with your audience.</p></div></div>
                    <form action="{{ route('notifications.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <div class="col-lg-7">
                                <label class="form-label" for="title">Title</label>
                                <input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="255" required>
                            </div>
                            <div class="col-lg-5">
                                <label class="form-label" for="audience">Audience</label>
                                <select class="form-select" id="audience" name="audience" required>
                                    <option value="all">Everyone</option>
                                    <option value="students">Students</option>
                                    <option value="staff">Staff</option>
                                    <option value="individual">One user</option>
                                </select>
                            </div>
                            <div class="col-12 d-none" id="recipient-field">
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
                            <div class="col-lg-6">
                                <label class="form-label" for="attachment">Upload file <span class="text-body-secondary">(optional)</span></label>
                                <input class="form-control lecture-file-input" id="attachment" name="attachment" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.ppt,.pptx">
                                <div class="form-text">PDF, Word, Excel, PowerPoint, or image; maximum 20 MB.</div>
                            </div>
                            <div class="col-lg-6">
                                <label class="form-label" for="drive_url">Google Drive link <span class="text-body-secondary">(optional)</span></label>
                                <input class="form-control" id="drive_url" name="drive_url" type="url" value="{{ old('drive_url') }}" maxlength="2048" placeholder="https://drive.google.com/...">
                                <div class="form-text">Provide a shareable link when the document is stored in Drive.</div>
                            </div>
                        </div>
                        <div class="module-form-actions"><button class="btn btn-primary px-4" type="submit">Publish</button></div>
                    </form>
                </section>
            @endif

            <section class="student-section module-panel">
                <div class="section-header"><div><h2>Lecture notes</h2><p>Documents, presentations, images and Google Drive links shared by teachers.</p></div></div>
                <div class="announcement-list">
                    @forelse($lectureNotes as $announcement)
                        @php($isRead = $announcement->reads->isNotEmpty())
                        <article class="announcement-card {{ $isRead ? '' : 'announcement-unread' }}">
                            <div class="announcement-meta"><span class="status-pill {{ $isRead ? 'is-inactive' : 'is-active' }}">{{ $isRead ? 'Read' : 'New' }}</span><span>{{ $announcement->published_at->format('M d, Y · g:i A') }}</span><span>{{ ucfirst($announcement->audience) }}</span></div>
                            <h3>{{ $announcement->title }}</h3>
                            <p>{{ $announcement->body }}</p>
                            @if($announcement->drive_url)
                                <a class="btn btn-sm btn-outline-primary mb-3" href="{{ $announcement->drive_url }}" target="_blank" rel="noopener noreferrer">
                                    Open Google Drive document
                                </a>
                            @endif
                            @if($announcement->attachment_path)
                                <a class="btn btn-sm btn-outline-primary mb-3" href="{{ route('notifications.attachment', $announcement) }}" target="_blank" rel="noopener">
                                    View / download attachment: {{ $announcement->attachment_name }}
                                </a>
                            @endif
                            <div class="announcement-footer"><span>Posted by {{ $announcement->creator->name }}</span>@unless($isRead)<form action="{{ route('notifications.read', $announcement) }}" method="POST">@csrf<button class="btn btn-sm btn-outline-primary" type="submit">Mark as read</button></form>@endunless</div>
                        </article>
                    @empty
                        <div class="module-empty"><strong>No lecture notes yet</strong><span>Uploaded documents and Google Drive links will appear here.</span></div>
                    @endforelse
                </div>
                <div class="module-pagination">{{ $lectureNotes->withQueryString()->links() }}</div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/pages/announcements/index/js/index.js') }}"></script>
@endpush
