<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class AnnouncementController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $notifications = $this->accessibleAnnouncements($user)
            ->whereNull('attachment_path')
            ->with(['creator', 'reads' => fn ($query) => $query->where('user_id', $user->id)])
            ->latest('published_at')
            ->paginate(15, ['*'], 'notifications_page');

        $lectureNotes = $this->accessibleAnnouncements($user)
            ->where(function ($query) {
                $query->whereNotNull('attachment_path')
                    ->orWhereNotNull('drive_url');
            })
            ->with(['creator', 'reads' => fn ($query) => $query->where('user_id', $user->id)])
            ->latest('published_at')
            ->paginate(15, ['*'], 'lecture_notes_page');

        return view('announcements.index', [
            'notifications' => $notifications,
            'lectureNotes' => $lectureNotes,
            'canManage' => $user->hasPermission('notifications.manage'),
            'recipients' => $user->hasPermission('notifications.manage')
                ? User::where('status', 'active')->orderBy('name')->get(['id', 'name', 'email'])
                : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'audience' => ['required', Rule::in(['all', 'students', 'staff', 'individual'])],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,ppt,pptx', 'max:10240'],
            'drive_url' => ['nullable', 'url', 'max:2048'],
            'target_user_id' => [
                'nullable',
                'required_if:audience,individual',
                'integer',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],
        ]);

        if (! $request->hasFile('attachment') && ! $request->filled('drive_url')) {
            return back()
                ->withInput()
                ->withErrors(['attachment' => 'Upload a lecture note file or provide a Google Drive link.']);
        }

        $attachment = $request->file('attachment');
        $attachmentPath = $attachment
            ? $attachment->store('notification-attachments', 'local')
            : null;

        Announcement::create([
            ...$validated,
            'created_by' => auth()->id(),
            'target_user_id' => $validated['audience'] === 'individual' ? $validated['target_user_id'] : null,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachment?->getClientOriginalName(),
            'drive_url' => $validated['drive_url'] ?? null,
            'published_at' => now(),
        ]);

        return redirect()->route('notifications.index')->with('success', 'Announcement published.');
    }

    public function markRead(Announcement $announcement)
    {
        $user = auth()->user();
        abort_unless($this->accessibleAnnouncements($user)->whereKey($announcement->id)->exists(), 404);

        AnnouncementRead::updateOrCreate(
            ['announcement_id' => $announcement->id, 'user_id' => $user->id],
            ['read_at' => now()]
        );

        return back()->with('success', 'Notification marked as read.');
    }

    public function downloadAttachment(Announcement $announcement)
    {
        $user = auth()->user();
        abort_unless($this->accessibleAnnouncements($user)->whereKey($announcement->id)->exists(), 404);
        abort_unless($announcement->attachment_path, 404);

        if (! Storage::disk('local')->exists($announcement->attachment_path)) {
            abort(404);
        }

        return Storage::disk('local')->download(
            $announcement->attachment_path,
            $announcement->attachment_name ?: 'notification.pdf'
        );
    }

    private function accessibleAnnouncements(User $user)
    {
        $isAdministrator = $user->hasAnyRole(['super-admin', 'admin']);
        $isStudent = $user->hasAnyRole(['student']);
        $audiences = $isAdministrator
            ? ['all', 'students', 'staff']
            : ($isStudent ? ['all', 'students'] : ['all', 'staff']);

        return Announcement::query()
            ->whereNotNull('published_at')
            ->where(function ($query) use ($user, $audiences) {
                $query->where('target_user_id', $user->id)
                    ->orWhere(function ($broadcast) use ($audiences) {
                        $broadcast->whereNull('target_user_id')->whereIn('audience', $audiences);
                    });
            });
    }
}
