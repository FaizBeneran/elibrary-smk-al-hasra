<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $user = $request->user();
        $oldPath = $user->profile_photo_path;
        $newPath = $validated['photo']->store("profile-photos/{$user->id}", 'public');

        if (! $newPath) {
            return back()->withErrors(['photo' => 'Foto profil gagal disimpan. Silakan coba lagi.']);
        }

        $user->profile_photo_path = $newPath;

        try {
            $user->save();
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newPath);
            throw $exception;
        }

        $this->deleteProfilePhoto($oldPath, (int) $user->id);

        return Redirect::route('profile.edit')->with('status', 'profile-photo-updated');
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        $oldPath = $user->profile_photo_path;
        $user->profile_photo_path = null;
        $user->save();

        $this->deleteProfilePhoto($oldPath, (int) $user->id);

        return Redirect::route('profile.edit')->with('status', 'profile-photo-deleted');
    }

    private function deleteProfilePhoto(?string $path, int $userId): void
    {
        if ($path && str_starts_with($path, "profile-photos/{$userId}/")) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->peminjamans()->exists()) {
            return Redirect::back()->withErrors([
                'password' => 'Akun tidak dapat dihapus karena memiliki riwayat peminjaman.',
            ], 'userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
