<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * สมัครสมาชิกสำหรับผู้ขอรับบริการ (Resident)
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required_without:full_name', 'nullable', 'string', 'max:150'],
            'full_name' => ['required_without:name', 'nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'unique:users,phone'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create([
            'name' => $validated['full_name'] ?? $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => UserRole::Resident,
            'is_active' => true,
        ]);

        Auth::login($user);

        return response()->json([
            'message' => 'สมัครสมาชิกสำเร็จ',
            'data' => $user,
        ], 201);
    }

    /**
     * เข้าสู่ระบบด้วยอีเมลหรือเบอร์โทรศัพท์
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => ['required_without_all:email,phone', 'nullable', 'string'],
            'email' => ['required_without_all:login,phone', 'nullable', 'string'],
            'phone' => ['required_without_all:login,email', 'nullable', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = $validated['login'] ?? $validated['email'] ?? $validated['phone'];

        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'อีเมล/เบอร์โทรศัพท์ หรือรหัสผ่านไม่ถูกต้อง',
            ], 422);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'บัญชีผู้ใช้งานนี้ถูกระงับการใช้งาน',
            ], 403);
        }

        Auth::login($user, $request->boolean('remember'));

        return response()->json([
            'message' => 'เข้าสู่ระบบสำเร็จ',
            'data' => $user->load('addresses'),
        ]);
    }

    /**
     * ดูข้อมูลโปรไฟล์ของผู้ใช้ที่เข้าสู่ระบบอยู่
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['addresses', 'collectionTeams']);

        return response()->json([
            'data' => $user,
        ]);
    }

    /**
     * ออกจากระบบ
     */
    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'message' => 'ออกจากระบบสำเร็จ',
        ]);
    }
}
