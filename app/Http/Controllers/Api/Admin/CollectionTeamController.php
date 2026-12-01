<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CollectionTeam;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CollectionTeamController extends Controller
{
    /**
     * แสดงรายการทีมเก็บขยะทั้งหมดพร้อมสมาชิกในทีม
     */
    public function index(): JsonResponse
    {
        $teams = CollectionTeam::query()
            ->with(['members' => fn ($q) => $q->select('users.id', 'users.name', 'users.phone', 'users.email', 'users.role')])
            ->withCount('assignments')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $teams,
        ]);
    }

    /**
     * สร้างทีมเก็บขยะใหม่
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'team_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'vehicle_plate' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $team = CollectionTeam::create([
            ...$validated,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'สร้างทีมเก็บขยะสำเร็จ',
            'data' => $team,
        ], 201);
    }

    /**
     * แก้ไขข้อมูลทีมเก็บขยะ
     */
    public function update(Request $request, CollectionTeam $collectionTeam): JsonResponse
    {
        $validated = $request->validate([
            'team_name' => ['sometimes', 'required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'vehicle_plate' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $collectionTeam->update($validated);

        return response()->json([
            'message' => 'อัปเดตข้อมูลทีมเก็บขยะสำเร็จ',
            'data' => $collectionTeam->load('members:id,name,phone,role'),
        ]);
    }

    /**
     * เพิ่มเจ้าหน้าที่เข้าสู่ทีมเก็บขยะ
     */
    public function addMember(Request $request, CollectionTeam $collectionTeam): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $membership = TeamMember::query()->updateOrCreate(
            [
                'team_id' => $collectionTeam->id,
                'user_id' => $validated['user_id'],
            ],
            [
                'joined_at' => now(),
                'left_at' => null,
            ]
        );

        return response()->json([
            'message' => 'เพิ่มสมาชิกเข้าสู่ทีมสำเร็จ',
            'data' => $membership->load(['team', 'user:id,name,phone,role']),
        ]);
    }

    /**
     * นำสมาชิกออกจากทีมเก็บขยะ (บันทึก left_at)
     */
    public function removeMember(CollectionTeam $collectionTeam, User $user): JsonResponse
    {
        $membership = TeamMember::query()
            ->where('team_id', $collectionTeam->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $membership->update([
            'left_at' => now(),
        ]);

        return response()->json([
            'message' => 'นำสมาชิกออกจากทีมเรียบร้อยแล้ว',
            'data' => $membership,
        ]);
    }

    /**
     * ลบทีมเก็บขยะ (Delete)
     */
    public function destroy(CollectionTeam $collectionTeam): JsonResponse
    {
        if ($collectionTeam->assignments()->exists()) {
            $collectionTeam->update(['is_active' => false]);

            return response()->json([
                'message' => 'ทีมเก็บขยะนี้มีประวัติงานมอบหมายอยู่ ระบบจึงเปลี่ยนสถานะเป็นปิดใช้งาน (Inactive) แทนการลบ',
                'data' => $collectionTeam,
            ]);
        }

        $collectionTeam->delete();

        return response()->json([
            'message' => 'ลบทีมเก็บขยะสำเร็จ',
        ]);
    }
}
