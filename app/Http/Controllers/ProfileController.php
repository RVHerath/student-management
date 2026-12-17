<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'photo' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
                'dimensions:min_width=96,min_height=96,max_width=4096,max_height=4096',
            ],
        ]);

        $user = $request->user();
        $newPath = $validated['photo']->store('profile-photos/'.$user->getKey(), 'local');

        if (! \is_string($newPath)) {
            throw new RuntimeException('Unable to store the uploaded profile photo.');
        }

        $oldPath = $user->getAttribute('profile_photo_path');
        $user->forceFill(['profile_photo_path' => $newPath])->save();

        if ($oldPath && $oldPath !== $newPath && ! Storage::disk('local')->delete($oldPath)) {
            throw new RuntimeException('Unable to remove the previous profile photo.');
        }

        return redirect()->route('profile.edit')->with('success', 'Profile photo updated.');
    }

    public function destroyPhoto(Request $request)
    {
        $user = $request->user();
        $oldPath = $user->getAttribute('profile_photo_path');
        $user->forceFill(['profile_photo_path' => null])->save();

        if ($oldPath && ! Storage::disk('local')->delete($oldPath)) {
            throw new RuntimeException('Unable to remove the previous profile photo.');
        }

        return redirect()->route('profile.edit')->with('success', 'Profile photo removed.');
    }

    public function showPhoto(Request $request, User $user)
    {
        $viewer = $request->user();

        abort_unless(
            $viewer->is($user) || $viewer->hasPermission('users.view'),
            404
        );

        $path = $user->getAttribute('profile_photo_path');
        $expectedDirectory = 'profile-photos/'.$user->getKey().'/';

        abort_unless(
            \is_string($path)
                && \str_starts_with($path, $expectedDirectory)
                && Storage::disk('local')->exists($path),
            404
        );

        $disk = Storage::disk('local');
        $stream = $disk->readStream($path);

        abort_unless(\is_resource($stream), 404);

        $mimeType = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };

        return response()->stream(function () use ($stream) {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
