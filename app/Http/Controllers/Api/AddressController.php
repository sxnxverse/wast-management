<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    /**
     * แสดงรายการที่อยู่รับขยะของผู้ใช้
     */
    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $addresses,
        ]);
    }

    /**
     * บันทึกที่อยู่รับขยะใหม่ (เช่น บ้าน, คอนโด, ร้านค้า)
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'address_line' => ['required', 'string', 'max:255'],
            'subdistrict' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();

        $address = DB::transaction(function () use ($user, $validated) {
            $hasExisting = $user->addresses()->exists();
            $isDefault = $validated['is_default'] ?? ! $hasExisting;

            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            return $user->addresses()->create([
                ...$validated,
                'is_default' => $isDefault,
            ]);
        });

        return response()->json([
            'message' => 'บันทึกที่อยู่สำเร็จ',
            'data' => $address,
        ], 201);
    }

    /**
     * แก้ไขที่อยู่รับขยะ
     */
    public function update(Request $request, Address $address): JsonResponse
    {
        if ($address->user_id !== $request->user()->id) {
            return response()->json(['message' => 'คุณไม่มีสิทธิ์แก้ไขที่อยู่นี้'], 403);
        }

        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'address_line' => ['sometimes', 'required', 'string', 'max:255'],
            'subdistrict' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $address, $validated) {
            if (! empty($validated['is_default'])) {
                $request->user()->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }

            $address->update($validated);
        });

        return response()->json([
            'message' => 'อัปเดตที่อยู่สำเร็จ',
            'data' => $address->fresh(),
        ]);
    }

    /**
     * ลบที่อยู่รับขยะ
     */
    public function destroy(Request $request, Address $address): JsonResponse
    {
        if ($address->user_id !== $request->user()->id) {
            return response()->json(['message' => 'คุณไม่มีสิทธิ์ลบที่อยู่นี้'], 403);
        }

        if ($address->pickupRequests()->exists()) {
            return response()->json([
                'message' => 'ไม่สามารถลบที่อยู่นี้ได้ เนื่องจากมีประวัติคำขอรับขยะผูกอยู่',
            ], 422);
        }

        $address->delete();

        return response()->json([
            'message' => 'ลบที่อยู่สำเร็จ',
        ]);
    }
}
