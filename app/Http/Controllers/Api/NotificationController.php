<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * แสดงรายการแจ้งเตือนของผู้ใช้ปัจจุบัน
     */
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()
            ->pickupNotifications()
            ->with('pickupRequest:id,request_no,status')
            ->orderByDesc('sent_at')
            ->orderByDesc('id');

        if ($request->boolean('unread_only')) {
            $query->where('is_read', false);
        }

        $notifications = $query->paginate($request->integer('per_page', 20));

        return response()->json([
            'unread_count' => $request->user()->pickupNotifications()->where('is_read', false)->count(),
            'data' => $notifications->items(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    /**
     * ทำเครื่องหมายว่าอ่านแจ้งเตือนแล้ว
     */
    public function markAsRead(Request $request, Notification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return response()->json(['message' => 'คุณไม่มีสิทธิ์เข้าถึงการแจ้งเตือนนี้'], 403);
        }

        if (! $notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return response()->json([
            'message' => 'ทำเครื่องหมายว่าอ่านแล้ว',
            'data' => $notification,
        ]);
    }

    /**
     * ทำเครื่องหมายว่าอ่านแจ้งเตือนทั้งหมดแล้ว
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()
            ->pickupNotifications()
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'message' => 'ทำเครื่องหมายว่าอ่านทั้งหมดแล้ว',
        ]);
    }
}
