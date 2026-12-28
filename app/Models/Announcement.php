<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Announcement extends Model
{
    protected $fillable = [
        'created_by',
        'target_user_id',
        'title',
        'body',
        'attachment_path',
        'attachment_name',
        'drive_url',
        'audience',
        'published_at',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Announcement $announcement) {
            if ($announcement->attachment_path) {
                Storage::disk('local')->delete($announcement->attachment_path);
            }
        });
    }

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $isAdministrator = $user->hasAnyRole(['super-admin', 'admin']);
        $isStudent = $user->hasAnyRole(['student']);
        $audiences = $isAdministrator
            ? ['all', 'students', 'staff']
            : ($isStudent ? ['all', 'students'] : ['all', 'staff']);

        return $query
            ->whereNotNull('published_at')
            ->where(function (Builder $query) use ($user, $audiences) {
                $query->where('target_user_id', $user->id)
                    ->orWhere(function (Builder $broadcast) use ($audiences) {
                        $broadcast->whereNull('target_user_id')->whereIn('audience', $audiences);
                    });
            });
    }

    public static function notifyOfferingStudents(CourseOffering $offering, string $title, string $body): void
    {
        $userIds = $offering->enrollments()
            ->where('status', 'enrolled')
            ->with('student')
            ->get()
            ->pluck('student.user_id')
            ->filter()
            ->unique();

        foreach ($userIds as $userId) {
            self::create([
                'created_by' => auth()->id(),
                'target_user_id' => $userId,
                'title' => $title,
                'body' => $body,
                'audience' => 'individual',
                'published_at' => now(),
            ]);
        }
    }
}
