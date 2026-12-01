<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\NotificationChannel;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\CollectionRecord;
use App\Models\CollectionTeam;
use App\Models\PickupAssignment;
use App\Models\PickupRequest;
use App\Services\PickupWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PickupManagementController extends Controller
{
    public function __construct(
        protected PickupWorkflowService $workflowService
    ) {}

    /**
     * ภาพรวมคำขอ สถานะ และประสิทธิภาพการเก็บขยะ (Dashboard)
     */
    public function dashboard(): JsonResponse
    {
        $statusCounts = PickupRequest::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $summaryByStatus = [];
        foreach (RequestStatus::cases() as $statusCase) {
            $summaryByStatus[$statusCase->value] = (int) ($statusCounts[$statusCase->value] ?? 0);
        }

        $totalWeightKg = (float) CollectionRecord::query()->sum('collected_weight_kg');
        $totalCompleted = $summaryByStatus[RequestStatus::Completed->value];

        $byCategory = PickupRequest::query()
            ->join('waste_categories', 'pickup_requests.category_id', '=', 'waste_categories.id')
            ->leftJoin('collection_records', 'pickup_requests.id', '=', 'collection_records.pickup_request_id')
            ->selectRaw('
                waste_categories.id,
                waste_categories.name,
                waste_categories.condition,
                waste_categories.requires_special_handling,
                count(pickup_requests.id) as total_requests,
                sum(case when pickup_requests.status = "completed" then 1 else 0 end) as completed_requests,
                coalesce(sum(collection_records.collected_weight_kg), 0) as total_weight_kg
            ')
            ->groupBy(
                'waste_categories.id',
                'waste_categories.name',
                'waste_categories.condition',
                'waste_categories.requires_special_handling'
            )
            ->get();

        $teamPerformance = CollectionTeam::query()
            ->withCount([
                'assignments as total_assigned',
                'assignments as completed_assignments_count' => fn ($q) => $q->whereNotNull('completed_at'),
            ])
            ->get();

        return response()->json([
            'data' => [
                'total_requests' => array_sum($summaryByStatus),
                'status_breakdown' => $summaryByStatus,
                'collection_efficiency' => [
                    'completed_requests' => $totalCompleted,
                    'total_collected_weight_kg' => round($totalWeightKg, 2),
                ],
                'by_category' => $byCategory,
                'team_performance' => $teamPerformance,
            ],
        ]);
    }

    /**
     * แสดงรายการคำขอรับขยะทั้งหมดพร้อมตัวกรองสำหรับแอดมิน
     */
    public function index(Request $request): JsonResponse
    {
        $query = PickupRequest::query()
            ->with([
                'requester:id,name,phone,email',
                'address',
                'category',
                'images',
                'assignments.team',
                'collectionRecord',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('preferred_pickup_date')) {
            $query->whereDate('preferred_pickup_date', $request->string('preferred_pickup_date'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('request_no', 'like', "%{$search}%")
                    ->orWhereHas('requester', fn ($rq) => $rq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        $pickupRequests = $query->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => $pickupRequests->items(),
            'meta' => [
                'current_page' => $pickupRequests->currentPage(),
                'last_page' => $pickupRequests->lastPage(),
                'per_page' => $pickupRequests->perPage(),
                'total' => $pickupRequests->total(),
            ],
        ]);
    }

    /**
     * ดูรายละเอียดคำขอรับขยะเชิงลึกสำหรับแอดมิน
     */
    public function show(PickupRequest $pickupRequest): JsonResponse
    {
        $pickupRequest->load([
            'requester:id,name,phone,email',
            'address',
            'category',
            'cancelledBy:id,name,role',
            'images',
            'assignments.team.members:id,name,phone',
            'assignments.assignedBy:id,name',
            'collectionRecord.recordedBy:id,name,phone',
            'statusLogs' => fn ($q) => $q->with('changedBy:id,name,role')->orderBy('created_at')->orderBy('id'),
        ]);

        return response()->json([
            'data' => $pickupRequest,
        ]);
    }

    /**
     * ขอข้อมูลเพิ่มเติมจากผู้ขอรับบริการ (needs_information)
     */
    public function requestInformation(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        $validated = $request->validate([
            'information_request_note' => ['required', 'string', 'max:1000'],
            'channels' => ['nullable', 'array'],
            'channels.*' => [Rule::enum(NotificationChannel::class)],
        ]);

        DB::transaction(function () use ($request, $pickupRequest, $validated) {
            $this->workflowService->changeStatus(
                pickupRequest: $pickupRequest,
                newStatus: RequestStatus::NeedsInformation,
                changedBy: $request->user(),
                note: $validated['information_request_note'],
                additionalAttributes: [
                    'information_request_note' => $validated['information_request_note'],
                ]
            );

            $this->workflowService->notifyUser(
                userId: $pickupRequest->requester_id,
                title: "คำขอ {$pickupRequest->request_no} ต้องการข้อมูลเพิ่มเติม",
                message: $validated['information_request_note'],
                pickupRequestId: $pickupRequest->id,
                channels: $validated['channels'] ?? [NotificationChannel::App]
            );
        });

        return response()->json([
            'message' => 'ส่งคำขอข้อมูลเพิ่มเติมไปยังผู้ใช้เรียบร้อยแล้ว',
            'data' => $pickupRequest->fresh(['statusLogs.changedBy:id,name,role']),
        ]);
    }

    /**
     * อนุมัติคำขอรับขยะ (approved)
     */
    public function approve(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
            'scheduled_pickup_at' => ['nullable', 'date'],
            'channels' => ['nullable', 'array'],
            'channels.*' => [Rule::enum(NotificationChannel::class)],
        ]);

        DB::transaction(function () use ($request, $pickupRequest, $validated) {
            $additional = [];
            if (! empty($validated['scheduled_pickup_at'])) {
                $additional['scheduled_pickup_at'] = $validated['scheduled_pickup_at'];
            }

            $this->workflowService->changeStatus(
                pickupRequest: $pickupRequest,
                newStatus: RequestStatus::Approved,
                changedBy: $request->user(),
                note: $validated['note'] ?? 'เจ้าหน้าที่อนุมัติคำขอรับขยะแล้ว',
                additionalAttributes: $additional
            );

            $this->workflowService->notifyUser(
                userId: $pickupRequest->requester_id,
                title: "คำขอ {$pickupRequest->request_no} ได้รับการอนุมัติแล้ว",
                message: $validated['note'] ?? 'คำขอรับขยะของคุณได้รับการอนุมัติแล้ว เจ้าหน้าที่กำลังจัดตารางวันรับขยะ',
                pickupRequestId: $pickupRequest->id,
                channels: $validated['channels'] ?? [NotificationChannel::App]
            );
        });

        return response()->json([
            'message' => 'อนุมัติคำขอรับขยะสำเร็จ',
            'data' => $pickupRequest->fresh(['statusLogs.changedBy:id,name,role']),
        ]);
    }

    /**
     * จัดตารางวันและเวลารับขยะ (scheduled)
     */
    public function schedule(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        $validated = $request->validate([
            'scheduled_pickup_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
            'channels' => ['nullable', 'array'],
            'channels.*' => [Rule::enum(NotificationChannel::class)],
        ]);

        DB::transaction(function () use ($request, $pickupRequest, $validated) {
            $this->workflowService->changeStatus(
                pickupRequest: $pickupRequest,
                newStatus: RequestStatus::Scheduled,
                changedBy: $request->user(),
                note: $validated['note'] ?? "นัดหมายวันรับขยะเป็น {$validated['scheduled_pickup_at']}",
                additionalAttributes: [
                    'scheduled_pickup_at' => $validated['scheduled_pickup_at'],
                ]
            );

            $this->workflowService->notifyUser(
                userId: $pickupRequest->requester_id,
                title: "แจ้งวันนัดหมายรับขยะ ({$pickupRequest->request_no})",
                message: "กำหนดการรับขยะของคุณคือ {$validated['scheduled_pickup_at']}".(! empty($validated['note']) ? " ({$validated['note']})" : ''),
                pickupRequestId: $pickupRequest->id,
                channels: $validated['channels'] ?? [NotificationChannel::App]
            );
        });

        return response()->json([
            'message' => 'จัดตารางนัดหมายวันรับขยะสำเร็จ',
            'data' => $pickupRequest->fresh(['statusLogs.changedBy:id,name,role']),
        ]);
    }

    /**
     * มอบหมายคำขอให้ทีมเก็บขยะ (assigned)
     */
    public function assignTeam(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        $validated = $request->validate([
            'team_id' => ['required', 'integer', 'exists:collection_teams,id'],
            'scheduled_pickup_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
            'channels' => ['nullable', 'array'],
            'channels.*' => [Rule::enum(NotificationChannel::class)],
        ]);

        $team = CollectionTeam::with(['members' => fn ($q) => $q->wherePivotNull('left_at')])
            ->findOrFail((int) $validated['team_id']);

        if (! $team->is_active) {
            return response()->json([
                'message' => 'ทีมเก็บขยะที่เลือกไม่ได้เปิดใช้งานอยู่ในขณะนี้',
            ], 422);
        }

        $assignment = DB::transaction(function () use ($request, $pickupRequest, $team, $validated) {
            $assignment = PickupAssignment::create([
                'pickup_request_id' => $pickupRequest->id,
                'team_id' => $team->id,
                'assigned_by' => $request->user()->id,
                'assigned_at' => now(),
                'note' => $validated['note'] ?? null,
            ]);

            $additional = [];
            if (! empty($validated['scheduled_pickup_at'])) {
                $additional['scheduled_pickup_at'] = $validated['scheduled_pickup_at'];
            }

            $this->workflowService->changeStatus(
                pickupRequest: $pickupRequest,
                newStatus: RequestStatus::Assigned,
                changedBy: $request->user(),
                note: $validated['note'] ?? "มอบหมายงานให้ทีม {$team->team_name}",
                additionalAttributes: $additional
            );

            // แจ้งเตือนผู้ขอรับบริการ
            $this->workflowService->notifyUser(
                userId: $pickupRequest->requester_id,
                title: "มอบหมายทีมรับขยะแล้ว ({$pickupRequest->request_no})",
                message: "คำขอของคุณได้รับมอบหมายให้ทีม {$team->team_name} ดำเนินการ",
                pickupRequestId: $pickupRequest->id,
                channels: $validated['channels'] ?? [NotificationChannel::App]
            );

            // แจ้งเตือนสมาชิกในทีมเก็บขยะทุกคนที่ยังอยู่ในทีม
            foreach ($team->members as $member) {
                $this->workflowService->notifyUser(
                    userId: $member->id,
                    title: "งานมอบหมายใหม่ {$pickupRequest->request_no}",
                    message: "ทีม {$team->team_name} ได้รับมอบหมายงานรับขยะหมายเลข {$pickupRequest->request_no}",
                    pickupRequestId: $pickupRequest->id,
                    channels: [NotificationChannel::App]
                );
            }

            return $assignment;
        });

        return response()->json([
            'message' => 'มอบหมายงานให้ทีมเก็บขยะสำเร็จ',
            'data' => [
                'assignment' => $assignment->load('team'),
                'pickup_request' => $pickupRequest->fresh(['assignments.team', 'statusLogs.changedBy:id,name,role']),
            ],
        ]);
    }

    /**
     * แอดมินยกเลิกคำขอรับขยะ
     */
    public function cancel(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:1000'],
            'channels' => ['nullable', 'array'],
            'channels.*' => [Rule::enum(NotificationChannel::class)],
        ]);

        DB::transaction(function () use ($request, $pickupRequest, $validated) {
            $this->workflowService->changeStatus(
                pickupRequest: $pickupRequest,
                newStatus: RequestStatus::Cancelled,
                changedBy: $request->user(),
                note: $validated['cancellation_reason'],
                additionalAttributes: [
                    'cancelled_by' => $request->user()->id,
                    'cancelled_at' => now(),
                    'cancellation_reason' => $validated['cancellation_reason'],
                ]
            );

            $this->workflowService->notifyUser(
                userId: $pickupRequest->requester_id,
                title: "คำขอ {$pickupRequest->request_no} ถูกยกเลิก",
                message: "เหตุผล: {$validated['cancellation_reason']}",
                pickupRequestId: $pickupRequest->id,
                channels: $validated['channels'] ?? [NotificationChannel::App]
            );
        });

        return response()->json([
            'message' => 'ยกเลิกคำขอรับขยะเรียบร้อยแล้ว',
            'data' => $pickupRequest->fresh(['statusLogs.changedBy:id,name,role']),
        ]);
    }

    /**
     * แอดมินสร้างคำขอรับขยะใหม่แทนผู้ขอรับบริการ (Create)
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'requester_id' => ['required', 'integer', 'exists:users,id'],
            'address_id' => ['required', 'integer', 'exists:addresses,id'],
            'category_id' => ['required', 'integer', 'exists:waste_categories,id'],
            'description' => ['nullable', 'string'],
            'estimated_quantity' => ['nullable', 'numeric', 'min:0'],
            'quantity_unit' => ['nullable', 'string', 'max:30'],
            'preferred_pickup_date' => ['nullable', 'date'],
            'preferred_time_start' => ['nullable', 'date_format:H:i'],
            'preferred_time_end' => ['nullable', 'date_format:H:i'],
            'image_urls' => ['nullable', 'array', 'max:10'],
            'image_urls.*' => ['string', 'max:500'],
        ]);

        $pickupRequest = DB::transaction(function () use ($request, $validated) {
            $requestNo = 'REQ-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -5));

            $pickupRequest = PickupRequest::create([
                'request_no' => $requestNo,
                'requester_id' => $validated['requester_id'],
                'address_id' => $validated['address_id'],
                'category_id' => $validated['category_id'],
                'status' => RequestStatus::Pending,
                'description' => $validated['description'] ?? null,
                'estimated_quantity' => $validated['estimated_quantity'] ?? null,
                'quantity_unit' => $validated['quantity_unit'] ?? 'กก.',
                'preferred_pickup_date' => $validated['preferred_pickup_date'] ?? null,
                'preferred_time_start' => $validated['preferred_time_start'] ?? null,
                'preferred_time_end' => $validated['preferred_time_end'] ?? null,
            ]);

            if (! empty($validated['image_urls'])) {
                foreach ($validated['image_urls'] as $imageUrl) {
                    $pickupRequest->images()->create([
                        'image_url' => $imageUrl,
                        'image_type' => 'before',
                        'uploaded_at' => now(),
                    ]);
                }
            }

            $pickupRequest->statusLogs()->create([
                'old_status' => null,
                'new_status' => RequestStatus::Pending,
                'changed_by' => $request->user()->id,
                'note' => 'เจ้าหน้าที่แอดมินสร้างคำขอรับขยะเข้าสู่ระบบ',
                'created_at' => now(),
            ]);

            return $pickupRequest;
        });

        return response()->json([
            'message' => 'สร้างคำขอรับขยะสำเร็จ',
            'data' => $pickupRequest->load(['requester:id,name,phone,email', 'address', 'category']),
        ], 201);
    }

    /**
     * แอดมินแก้ไขข้อมูลคำขอรับขยะ (Update)
     */
    public function update(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['sometimes', 'required', 'integer', 'exists:waste_categories,id'],
            'address_id' => ['sometimes', 'required', 'integer', 'exists:addresses,id'],
            'description' => ['nullable', 'string'],
            'estimated_quantity' => ['nullable', 'numeric', 'min:0'],
            'quantity_unit' => ['nullable', 'string', 'max:30'],
            'preferred_pickup_date' => ['nullable', 'date'],
            'preferred_time_start' => ['nullable', 'string', 'max:10'],
            'preferred_time_end' => ['nullable', 'string', 'max:10'],
        ]);

        $pickupRequest->update($validated);

        return response()->json([
            'message' => 'อัปเดตข้อมูลคำขอรับขยะสำเร็จ',
            'data' => $pickupRequest->fresh(['requester:id,name,phone,email', 'address', 'category']),
        ]);
    }

    /**
     * แอดมินลบคำขอรับขยะออกจากระบบ (Delete)
     */
    public function destroy(PickupRequest $pickupRequest): JsonResponse
    {
        $pickupRequest->delete();

        return response()->json([
            'message' => 'ลบคำขอรับขยะออกจากระบบสำเร็จ',
        ]);
    }
}
