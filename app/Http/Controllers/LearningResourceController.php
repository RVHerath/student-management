<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\CourseOffering;
use App\Models\LearningResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class LearningResourceController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $canManage = $user->hasPermission('resources.manage');

        $resources = LearningResource::with(['courseOffering.course', 'creator'])
            ->where(function ($query) use ($canManage, $user) {
                $query->where('status', 'published');
                if ($canManage) {
                    $query->orWhere(function ($drafts) use ($user) {
                        $drafts->where('status', 'draft')
                            ->where('created_by', $user->id);
                    });
                }
            })
            ->when($canManage, fn ($query) => $query->when(
                ! $user->hasPermission('course_offerings.manage'),
                fn ($scopedQuery) => $scopedQuery->whereHas(
                    'courseOffering',
                    fn ($offeringQuery) => $offeringQuery->where('lecturer_user_id', $user->id)
                )
            ))
            ->when(! $canManage && $user->hasAnyRole(['student']), function ($query) use ($user) {
                $student = $user->student;
                $query->whereHas('courseOffering', function ($offeringQuery) use ($student) {
                    $offeringQuery->where('degree_program_id', $student?->degree_program_id)
                        ->orWhereHas('enrollments', function ($enrollmentQuery) use ($student) {
                            $enrollmentQuery->where('student_id', $student?->id)
                                ->where('status', 'enrolled');
                        });
                });
            })
            ->when(! $canManage && ! $user->hasAnyRole(['student']), fn ($query) => $query
                ->whereHas('courseOffering', fn ($offeringQuery) => $offeringQuery
                    ->where('lecturer_user_id', $user->id)))
            ->latest()
            ->paginate(12);

        if ($user->hasAnyRole(['student'])) {
            abort_unless($user->student, 403, 'No student profile is linked to this account.');
        }

        return view('learning-resources.index', compact('resources', 'canManage'));
    }

    public function create()
    {
        return view('learning-resources.create', [
            'offerings' => $this->accessibleOfferings()
                ->with(['course', 'degreeProgram'])
                ->orderByDesc('academic_year')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'course_offering_id' => ['required', 'integer', 'exists:course_offerings,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'resource_type' => ['required', Rule::in(['file', 'link'])],
            'file' => [
                'nullable',
                'required_if:resource_type,file',
                'prohibited_unless:resource_type,file',
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp',
                'max:20480',
            ],
            'external_url' => [
                'nullable',
                'required_if:resource_type,link',
                'prohibited_unless:resource_type,link',
                'url',
                'regex:/\\Ahttps:\\/\\//i',
                'max:2048',
            ],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);

        $offering = $this->accessibleOfferings()
            ->whereKey($validated['course_offering_id'])
            ->first();
        abort_unless($offering, 403, 'You cannot add resources to this course offering.');

        $uploadedFile = $request->file('file');
        $path = null;
        $originalFilename = null;
        $disk = 'local';
        if ($uploadedFile) {
            $mimeType = $uploadedFile->getMimeType();
            $disk = is_string($mimeType) && str_starts_with($mimeType, 'image/')
                ? 'public'
                : 'local';
            $path = Storage::disk($disk)->putFile('learning-resources', $uploadedFile);
            if (! is_string($path) || $path === '') {
                throw new RuntimeException('The learning resource could not be stored.');
            }

            $originalFilename = preg_replace(
                '/[\x00-\x1F\x7F]/',
                '',
                basename(str_replace('\\', '/', $uploadedFile->getClientOriginalName()))
            );
            $originalFilename = mb_substr($originalFilename ?: 'learning-resource', 0, 255);
        }

        try {
            DB::transaction(function () use ($validated, $uploadedFile, $path, $originalFilename): void {
                LearningResource::create([
                    'course_offering_id' => $validated['course_offering_id'],
                    'created_by' => auth()->id(),
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'resource_type' => $validated['resource_type'],
                    'file_path' => $path,
                    'original_filename' => $originalFilename,
                    'mime_type' => $uploadedFile?->getMimeType(),
                    'file_size' => $uploadedFile?->getSize(),
                    'external_url' => $validated['external_url'] ?? null,
                    'status' => $validated['status'],
                ]);
            });
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk($disk)->delete($path);
            }

            throw $exception;
        }

        return redirect()->route('learning-resources.index')
            ->with('success', 'Learning resource saved successfully.');
    }

    public function file(LearningResource $learningResource)
    {
        $this->authorizeResourceAccess($learningResource);
        $disk = $this->imageResourceDisk($learningResource);

        abort_unless(
            $learningResource->resource_type === 'file'
                && is_string($learningResource->file_path)
                && Storage::disk($disk)->exists($learningResource->file_path),
            404
        );

        return Storage::disk($disk)->download(
            $learningResource->file_path,
            $learningResource->original_filename ?? 'learning-resource'
        );
    }

    public function preview(LearningResource $learningResource)
    {
        $user = auth()->user();
        abort_unless($user, 401);
        $this->authorizeResourceAccess($learningResource);
        abort_unless($learningResource->status === 'published', 404);
        $disk = $this->imageResourceDisk($learningResource);
        abort_unless(
            $learningResource->resource_type === 'file'
                && is_string($learningResource->file_path)
                && $this->isPreviewableMimeType($learningResource->mime_type)
                && Storage::disk($disk)->exists($learningResource->file_path),
            404
        );

        return response()->file(Storage::disk($disk)->path($learningResource->file_path), [
            'Content-Type' => $learningResource->mime_type,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function imageResourceDisk(LearningResource $learningResource): string
    {
        if (! is_string($learningResource->file_path)
            || ! is_string($learningResource->mime_type)
            || ! str_starts_with($learningResource->mime_type, 'image/')) {
            return 'local';
        }

        return Storage::disk('public')->exists($learningResource->file_path)
            ? 'public'
            : 'local';
    }

    private function isPreviewableMimeType(?string $mimeType): bool
    {
        return is_string($mimeType)
            && (str_starts_with($mimeType, 'image/') || $mimeType === 'application/pdf');
    }

    public function publish(LearningResource $learningResource)
    {
        abort_unless(auth()->user()->hasPermission('resources.manage'), 403);
        abort_unless(
            $this->accessibleOfferings()->whereKey($learningResource->course_offering_id)->exists(),
            404
        );
        abort_unless($learningResource->status === 'draft', 404);

        $learningResource->update(['status' => 'published']);

        Announcement::notifyOfferingStudents(
            $learningResource->courseOffering,
            'Learning resource published: '.$learningResource->title,
            'A new learning resource is available for '.$learningResource->courseOffering->course->name.'.'
        );

        return redirect()->route('learning-resources.index')
            ->with('success', 'Learning resource published for enrolled students.');
    }

    private function accessibleOfferings()
    {
        $user = auth()->user();

        return CourseOffering::query()
            ->when(
                ! $user->hasPermission('course_offerings.manage'),
                fn ($query) => $query->where('lecturer_user_id', $user->id)
            );
    }

    private function authorizeResourceAccess(LearningResource $resource): void
    {
        $user = auth()->user();
        abort_unless($resource->status === 'published', 404);

        if ($user->hasPermission('course_offerings.manage')) {
            return;
        }

        if ($user->hasAnyRole(['student'])) {
            abort_unless($user->student, 403, 'No student profile is linked to this account.');
            abort_unless(
                $resource->courseOffering->degree_program_id === $user->student->degree_program_id
                || $resource->courseOffering->enrollments()
                    ->where('student_id', $user->student->id)
                    ->where('status', 'enrolled')
                    ->exists(),
                404
            );

            return;
        }

        abort_unless($resource->courseOffering->lecturer_user_id === $user->id, 404);
    }
}
