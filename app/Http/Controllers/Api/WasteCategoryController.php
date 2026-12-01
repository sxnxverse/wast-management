<?php

namespace App\Http\Controllers\Api;

use App\Enums\WasteCondition;
use App\Http\Controllers\Controller;
use App\Models\WasteCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WasteCategoryController extends Controller
{
    /**
     * แสดงรายการประเภทขยะทั้งหมด
     */
    public function index(Request $request): JsonResponse
    {
        $query = WasteCategory::query()->orderBy('id');

        if (! $request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        if ($request->filled('condition')) {
            $query->where('condition', $request->string('condition'));
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    /**
     * (Admin) เพิ่มประเภทขยะใหม่
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:waste_categories,name'],
            'description' => ['nullable', 'string'],
            'condition' => ['required', Rule::enum(WasteCondition::class)],
            'requires_special_handling' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $category = WasteCategory::create([
            ...$validated,
            'requires_special_handling' => $validated['requires_special_handling'] ?? false,
            'is_active' => $validated['is_active'] ?? true,
            'created_at' => now(),
        ]);

        return response()->json([
            'message' => 'สร้างประเภทขยะสำเร็จ',
            'data' => $category,
        ], 201);
    }

    /**
     * (Admin) แก้ไขประเภทขยะ
     */
    public function update(Request $request, WasteCategory $wasteCategory): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('waste_categories', 'name')->ignore($wasteCategory->id)],
            'description' => ['nullable', 'string'],
            'condition' => ['sometimes', 'required', Rule::enum(WasteCondition::class)],
            'requires_special_handling' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $wasteCategory->update($validated);

        return response()->json([
            'message' => 'อัปเดตประเภทขยะสำเร็จ',
            'data' => $wasteCategory,
        ]);
    }

    /**
     * (Admin) ลบหรือปิดใช้งานประเภทขยะ
     */
    public function destroy(WasteCategory $wasteCategory): JsonResponse
    {
        if ($wasteCategory->pickupRequests()->exists()) {
            $wasteCategory->update(['is_active' => false]);

            return response()->json([
                'message' => 'ประเภทขยะนี้มีคำขออ้างอิงอยู่ ระบบจึงเปลี่ยนสถานะเป็นปิดใช้งาน (Inactive) แทนการลบ',
                'data' => $wasteCategory,
            ]);
        }

        $wasteCategory->delete();

        return response()->json([
            'message' => 'ลบประเภทขยะสำเร็จ',
        ]);
    }
}
