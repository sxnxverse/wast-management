<?php

namespace App\Http\Controllers\Api\Staff;

use App\Enums\NotificationChannel;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\CollectionRecord;
use App\Models\PickupAssignment;
use App\Services\PickupWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TaskAssignmentController extends Controller
{
    public function __construct(
        protected PickupWorkflowService $workflowService
    ) {}

    /**
     * แสดงรายการงานที่ทีมของเจ้าหน้าที่ได้รับมอบหมาย
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = PickupAssignment::query()
            ->with([
                'team',
                'assignedBy:id,name',
                'pickupRequest.requester:id,name,phone',
                'pickupRequest.address',
                'pickupRequest.category',
                'pickupRequest.images',
                'pickupRequest.collectionRecord',
            ])
            ->orderByDesc('assigned_at')
            ->orderByDesc('id');

        // หากไม่ใช่ Admin ให้เห็นเฉพาะงานของทีมที่ตนเองสังกัดอยู่
        if ($user->role !== UserRole::Admin) {
            $teamIds = $user->teamMemberships()
                ->whereNull('left_at')
                ->pluck('team_id');

            $query->whereIn('team_id', $teamIds);
        }

        if ($request->filled('status')) {
            $status = $request->string('status');
            $query->whereHas('pickupRequest', fn ($q) => $q->where('status', $status));
        }

        $assignments = $query->paginate($request->integer('per_page', 15));

        return response()->json([
            'data' => $assignments->items(),
            'meta' => [
                'current_page' => $assignments->currentPage(),
                'last_page' => $assignments->lastPage(),
                'per_page' => $assignments->perPage(),
                'total' => $assignments->total(),
            ],
        ]);
    }

    /**
     * ดูรายละเอียดงานที่ได้รับมอบหมาย พร้อมข้อมูลสถานที่และรายละเอียดขยะ
     */
    public function show(Request $request, PickupAssignment $pickupAssignment): JsonResponse
    {
        if (! $this->canAccessAssignment($request, $pickupAssignment)) {
            return response()->json(['message' => 'คุณไม่ได้อยู่ในทีมที่ได้รับมอบหมายงานนี้'], 403);
        }

        $pickupAssignment->load([
            'team.members:id,name,phone',
            'assignedBy:id,name',
            'pickupRequest.requester:id,name,phone,email',
            'pickupRequest.address',
            'pickupRequest.category',
            'pickupRequest.images',
            'pickupRequest.collectionRecord.recordedBy:id,name',
            'pickupRequest.statusLogs.changedBy:id,name,role',
        ]);

        return response()->json([
            'data' => $pickupAssignment,
        ]);
    }

    /**
     * ทีมเก็บขยะกดรับงาน (Accept)
     */
    public function accept(Request $request, PickupAssignment $pickupAssignment): JsonResponse
    {
        if (! $this->canAccessAssignment($request, $pickupAssignment)) {
            return response()->json(['message' => 'คุณไม่ได้อยู่ในทีมที่ได้รับมอบหมายงานนี้'], 403);
        }

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $pickupAssignment->update([
            'accepted_at' => $pickupAssignment->accepted_at ?? now(),
            'note' => $validated['note'] ?? $pickupAssignment->note,
        ]);

        return response()->json([
            'message' => 'รับทราบงานที่ได้รับมอบหมายเรียบร้อยแล้ว',
            'data' => $pickupAssignment->fresh(['team', 'pickupRequest']),
        ]);
    }

    /**
     * ทีมเก็บขยะเริ่มปฏิบัติงาน (เปลี่ยนสถานะเป็น collecting และแจ้งเตือนผู้ใช้)
     */
    public function start(Request $request, PickupAssignment $pickupAssignment): JsonResponse
    {
        if (! $this->canAccessAssignment($request, $pickupAssignment)) {
            return response()->json(['message' => 'คุณไม่ได้อยู่ในทีมที่ได้รับมอบหมายงานนี้'], 403);
        }

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $pickupRequest = $pickupAssignment->pickupRequest;

        if (! $pickupRequest) {
            return response()->json(['message' => 'ไม่พบคำขอรับขยะที่เชื่อมโยงกับงานนี้'], 404);
        }

        if (in_array($pickupRequest->status, [RequestStatus::Completed, RequestStatus::Cancelled], true)) {
            return response()->json([
                'message' => 'ไม่สามารถเริ่มงานที่เสร็จสิ้นหรือถูกยกเลิกไปแล้วได้',
            ], 422);
        }

        DB::transaction(function () use ($request, $pickupAssignment, $pickupRequest, $validated) {
            $now = now();

            $pickupAssignment->update([
                'accepted_at' => $pickupAssignment->accepted_at ?? $now,
                'started_at' => $pickupAssignment->started_at ?? $now,
                'note' => $validated['note'] ?? $pickupAssignment->note,
            ]);

            $this->workflowService->changeStatus(
                pickupRequest: $pickupRequest,
                newStatus: RequestStatus::Collecting,
                changedBy: $request->user(),
                note: $validated['note'] ?? 'ทีมเก็บขยะเริ่มออกปฏิบัติงานและกำลังดำเนินการจัดเก็บ'
            );

            $this->workflowService->notifyUser(
                userId: $pickupRequest->requester_id,
                title: "ทีมเก็บขยะกำลังดำเนินการ ({$pickupRequest->request_no})",
                message: 'ทีมเก็บขยะเริ่มปฏิบัติงานสำหรับคำขอของคุณแล้ว',
                pickupRequestId: $pickupRequest->id,
                channels: [NotificationChannel::App]
            );
        });

        return response()->json([
            'message' => 'อัปเดตสถานะเป็นกำลังเก็บขยะ (collecting) สำเร็จ',
            'data' => $pickupAssignment->fresh(['pickupRequest.statusLogs']),
        ]);
    }

    /**
     * บันทึกผลการเก็บขยะเมื่อเสร็จสิ้น (น้ำหนัก/จำนวนจริง, ตำแหน่ง GPS, หมายเหตุ, รูปหลังเก็บ)
     */
    public function complete(Request $request, PickupAssignment $pickupAssignment): JsonResponse
    {
        if (! $this->canAccessAssignment($request, $pickupAssignment)) {
            return response()->json(['message' => 'คุณไม่ได้อยู่ในทีมที่ได้รับมอบหมายงานนี้'], 403);
        }

        $pickupRequest = $pickupAssignment->pickupRequest;

        if (! $pickupRequest) {
            return response()->json(['message' => 'ไม่พบคำขอรับขยะที่เชื่อมโยงกับงานนี้'], 404);
        }

        if ($pickupRequest->status === RequestStatus::Completed) {
            return response()->json([
                'message' => 'คำขอนี้ถูกบันทึกว่าเก็บเสร็จสิ้นไปแล้ว',
            ], 422);
        }

        $validated = $request->validate([
            'collected_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'collected_quantity' => ['nullable', 'numeric', 'min:0'],
            'quantity_unit' => ['nullable', 'string', 'max:30'],
            'collector_note' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'image_type' => ['nullable', 'string', 'in:after,evidence'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['file', 'image', 'max:5120'],
            'image_urls' => ['nullable', 'array', 'max:10'],
            'image_urls.*' => ['string', 'max:500'],
        ]);

        $record = DB::transaction(function () use ($request, $pickupAssignment, $pickupRequest, $validated) {
            $now = now();
            $imageType = $validated['image_type'] ?? 'after';

            $pickupAssignment->update([
                'accepted_at' => $pickupAssignment->accepted_at ?? $now,
                'started_at' => $pickupAssignment->started_at ?? $now,
                'completed_at' => $now,
            ]);

            $record = CollectionRecord::updateOrCreate(
                ['pickup_request_id' => $pickupRequest->id],
                [
                    'collected_weight_kg' => $validated['collected_weight_kg'] ?? null,
                    'collected_quantity' => $validated['collected_quantity'] ?? null,
                    'quantity_unit' => $validated['quantity_unit'] ?? $pickupRequest->quantity_unit,
                    'collector_note' => $validated['collector_note'] ?? null,
                    'latitude' => $validated['latitude'] ?? null,
                    'longitude' => $validated['longitude'] ?? null,
                    'recorded_by' => $request->user()->id,
                    'recorded_at' => $now,
                ]
            );

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $imageFile) {
                    $path = $imageFile->store("pickup-requests/{$imageType}", 'public');
                    if ($path !== false) {
                        $pickupRequest->images()->create([
                            'image_url' => Storage::disk('public')->url($path),
                            'image_type' => $imageType,
                            'uploaded_at' => $now,
                        ]);
                    }
                }
            }

            if (! empty($validated['image_urls'])) {
                foreach ($validated['image_urls'] as $imageUrl) {
                    $pickupRequest->images()->create([
                        'image_url' => $imageUrl,
                        'image_type' => $imageType,
                        'uploaded_at' => $now,
                    ]);
                }
            }

            $this->workflowService->changeStatus(
                pickupRequest: $pickupRequest,
                newStatus: RequestStatus::Completed,
                changedBy: $request->user(),
                note: $validated['collector_note'] ?? 'จัดเก็บขยะเสร็จสิ้นเรียบร้อยแล้ว',
                additionalAttributes: [
                    'completed_at' => $now,
                ]
            );

            $weightText = isset($validated['collected_weight_kg'])
                ? " (น้ำหนักจริง {$validated['collected_weight_kg']} กก.)"
                : '';

            $this->workflowService->notifyUser(
                userId: $pickupRequest->requester_id,
                title: "เก็บขยะเสร็จสิ้นแล้ว ({$pickupRequest->request_no})",
                message: "ทีมเก็บขยะได้ดำเนินการจัดเก็บขยะของคุณเรียบร้อยแล้ว{$weightText}",
                pickupRequestId: $pickupRequest->id,
                channels: [NotificationChannel::App]
            );

            return $record;
        });

        return response()->json([
            'message' => 'บันทึกผลการจัดเก็บขยะเสร็จสมบูรณ์',
            'data' => [
                'collection_record' => $record->load('recordedBy:id,name'),
                'pickup_request' => $pickupRequest->fresh(['images', 'collectionRecord', 'statusLogs.changedBy:id,name,role']),
            ],
        ]);
    }

    protected function canAccessAssignment(Request $request, PickupAssignment $pickupAssignment): bool
    {
        $user = $request->user();

        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $user->teamMemberships()
            ->where('team_id', $pickupAssignment->team_id)
            ->whereNull('left_at')
            ->exists();
    }
}
