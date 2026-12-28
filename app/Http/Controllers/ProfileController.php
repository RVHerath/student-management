<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $user->loadMissing(['roles', 'department', 'student.degreeProgram']);
        $canUpdate = $user->hasPermission('profile.update');

        return view('profile.edit', compact('user', 'canUpdate'));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        abort_unless(
            $user->hasPermission('profile.update'),
            403,
            'You do not have permission to update this profile.'
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        $oldPhotoPath = $user->profile_photo_path;
        $photoPath = $oldPhotoPath;

        if ($request->hasFile('profile_photo')) {
            $storedPath = $request->file('profile_photo')->store('profile-photos', 'public');
            if ($storedPath === false) {
                throw new RuntimeException('The profile photo could not be saved.');
            }

            $photoPath = $storedPath;
        } elseif ($request->boolean('remove_photo')) {
            $photoPath = null;
        }

        $user->fill([
            'name' => $validated['name'],
            'profile_photo_path' => $photoPath,
        ])->save();

        if ($oldPhotoPath && $oldPhotoPath !== $photoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Your profile has been updated.');
    }
}
