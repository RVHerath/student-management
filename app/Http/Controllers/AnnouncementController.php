<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class AnnouncementController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $notifications = Announcement::query()->visibleTo($user)
            ->whereNull('attachment_path')
            ->whereNull('drive_url')
            ->with(['creator', 'reads' => fn ($query) => $query->where('user_id', $user->id)])
            ->latest('published_at')
            ->paginate(15, ['*'], 'notifications_page');

        $lectureNotes = Announcement::query()->visibleTo($user)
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
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp', 'max:20480'],
            'drive_url' => ['nullable', 'url', 'max:2048'],
            'target_user_id' => [
                'nullable',
                'required_if:audience,individual',
                'integer',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],
        ]);

        $uploadedFile = $request->file('attachment');
        $path = null;
        $filename = null;
        if ($uploadedFile) {
            $path = Storage::disk('local')->putFile('announcements', $uploadedFile);
            if (! is_string($path) || $path === '') {
                throw new RuntimeException('The announcement attachment could not be stored.');
            }

            $filename = preg_replace(
                '/[\x00-\x1F\x7F]/',
                '',
                basename(str_replace('\\', '/', $uploadedFile->getClientOriginalName()))
            );
            $filename = mb_substr($filename ?: 'announcement-attachment', 0, 255);
        }

        try {
            Announcement::create([
                'title' => $validated['title'],
                'body' => $validated['body'],
                'audience' => $validated['audience'],
                'created_by' => auth()->id(),
                'target_user_id' => $validated['audience'] === 'individual' ? $validated['target_user_id'] : null,
                'attachment_path' => $path,
                'attachment_name' => $filename,
                'drive_url' => $validated['drive_url'] ?? null,
                'published_at' => now(),
            ]);
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return redirect()->route('notifications.index')->with('success', 'Announcement published.');
    }

    public function attachment(Announcement $announcement)
    {
        $user = auth()->user();
        $accessible = Announcement::query()->visibleTo($user)
            ->whereKey($announcement->id)
            ->first();

        abort_unless(
            $accessible
                && is_string($accessible->attachment_path)
                && Storage::disk('local')->exists($accessible->attachment_path),
            404
        );

        return Storage::disk('local')->download(
            $accessible->attachment_path,
            $accessible->attachment_name ?? 'announcement-attachment'
        );
    }

    public function markRead(Announcement $announcement)
    {
        $user = auth()->user();
        abort_unless(Announcement::query()->visibleTo($user)->whereKey($announcement->id)->exists(), 404);

        AnnouncementRead::updateOrCreate(
            ['announcement_id' => $announcement->id, 'user_id' => $user->id],
            ['read_at' => now()]
        );

        return back()->with('success', 'Notification marked as read.');
    }

}
