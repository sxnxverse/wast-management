<?php

namespace App\Http\Controllers\Settings;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        $totalRequests = $user->pickupRequests()->count();
        $completedRequests = $user->pickupRequests()
            ->where('status', RequestStatus::Completed->value)
            ->count();
        $addressesCount = $user->addresses()->count();

        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => false,
            'status' => $request->session()->get('status'),
            'profileStats' => [
                'total_requests' => $totalRequests,
                'completed_requests' => $completedRequests,
                'addresses_count' => $addressesCount,
            ],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if (array_key_exists('phone', $validated)) {
            $user->phone = $validated['phone'];
        }

        if ($request->hasFile('avatar_file')) {
            $this->deleteUploadedAvatar($user->avatar);

            $file = $request->file('avatar_file');
            $uploadDir = public_path('images/uploads/avatars');
            File::ensureDirectoryExists($uploadDir);

            $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $filename = sprintf('avatar_%d_%d_%s.%s', $user->id, time(), Str::lower(Str::random(6)), $extension);
            $file->move($uploadDir, $filename);

            $user->avatar = '/images/uploads/avatars/'.$filename;
        } elseif ($request->boolean('remove_avatar')) {
            $this->deleteUploadedAvatar($user->avatar);
            $user->avatar = null;
        } elseif (! empty($validated['avatar_preset'])) {
            $preset = (string) $validated['avatar_preset'];
            if (
                str_starts_with($preset, '/images/avatars/')
                && ! str_contains($preset, '..')
                && File::exists(public_path(ltrim($preset, '/')))
            ) {
                $this->deleteUploadedAvatar($user->avatar);
                $user->avatar = $preset;
            }
        }

        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'บันทึกข้อมูลโปรไฟล์เรียบร้อยแล้ว']);

        $refererPath = (string) parse_url((string) $request->headers->get('referer', ''), PHP_URL_PATH);
        if (in_array($refererPath, ['/user/profile', '/staff/profile', '/admin/profile'], true)) {
            return redirect()->to($refererPath);
        }

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        $this->deleteUploadedAvatar($user->avatar);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function deleteUploadedAvatar(?string $avatarPath): void
    {
        if (! $avatarPath || ! str_starts_with($avatarPath, '/images/uploads/avatars/')) {
            return;
        }

        $fullPath = public_path(ltrim($avatarPath, '/'));
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
