<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $user = auth()->user();
        $announcements = $this->accessibleAnnouncements($user)
            ->with(['creator', 'reads' => fn ($query) => $query->where('user_id', $user->id)])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like) {
                    $query->where('title', 'like', $like)
                        ->orWhere('body', 'like', $like)
                        ->orWhere('audience', 'like', $like)
                        ->orWhereHas('creator', fn ($creatorQuery) => $creatorQuery
                            ->where('name', 'like', $like));
                });
            })
            ->latest('published_at')
            ->paginate(15)
            ->withQueryString();

        return view('announcements.index', [
            'announcements' => $announcements,
            'search' => $search,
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
            'target_user_id' => [
                'nullable',
                'required_if:audience,individual',
                'integer',
                Rule::exists('users', 'id')->where('status', 'active'),
            ],
        ]);

        Announcement::create([
            ...$validated,
            'created_by' => auth()->id(),
            'target_user_id' => $validated['audience'] === 'individual' ? $validated['target_user_id'] : null,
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
