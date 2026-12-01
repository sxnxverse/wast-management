<?php

namespace App\Http\Controllers\Api;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\PickupRequest;
use App\Models\RequestStatusLog;
use App\Services\PickupWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PickupRequestController extends Controller
{
    public function __construct(
        protected PickupWorkflowService $workflowService
    ) {}

    /**
     * แสดงรายการคำขอรับขยะของผู้ขอรับบริการ
     */
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()
            ->pickupRequests()
            ->with([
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

        $pickupRequests = $query->paginate($request->integer('per_page', 15));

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
     * สร้างคำขอรับขยะใหม่ พร้อมแนบรูปภาพก่อนเก็บ (before)
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer', 'exists:addresses,id'],
            'category_id' => ['required', 'integer', 'exists:waste_categories,id'],
            'description' => ['nullable', 'string'],
            'estimated_quantity' => ['nullable', 'numeric', 'min:0'],
            'quantity_unit' => ['nullable', 'string', 'max:30'],
            'preferred_pickup_date' => ['nullable', 'date'],
            'preferred_time_start' => ['nullable', 'date_format:H:i'],
            'preferred_time_end' => ['nullable', 'date_format:H:i', 'after_or_equal:preferred_time_start'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['file', 'image', 'max:5120'],
            'image_urls' => ['nullable', 'array', 'max:10'],
            'image_urls.*' => ['string', 'max:500'],
        ]);

        $user = $request->user();

        $ownsAddress = $user->addresses()->where('id', $validated['address_id'])->exists();
        if (! $ownsAddress) {
            return response()->json([
                'message' => 'ที่อยู่ที่เลือกไม่ถูกต้องหรือไม่ใช่ที่อยู่ของคุณ',
            ], 422);
        }

        $pickupRequest = DB::transaction(function () use ($request, $user, $validated) {
            $requestNo = 'REQ-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));

            $pickupRequest = PickupRequest::create([
                'request_no' => $requestNo,
                'requester_id' => $user->id,
                'address_id' => $validated['address_id'],
                'category_id' => $validated['category_id'],
                'status' => RequestStatus::Pending,
                'description' => $validated['description'] ?? null,
                'estimated_quantity' => $validated['estimated_quantity'] ?? null,
                'quantity_unit' => $validated['quantity_unit'] ?? null,
                'preferred_pickup_date' => $validated['preferred_pickup_date'] ?? null,
                'preferred_time_start' => $validated['preferred_time_start'] ?? null,
                'preferred_time_end' => $validated['preferred_time_end'] ?? null,
            ]);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $imageFile) {
                    $path = $imageFile->store('pickup-requests/before', 'public');
                    if ($path !== false) {
                        $pickupRequest->images()->create([
                            'image_url' => Storage::disk('public')->url($path),
                            'image_type' => 'before',
                            'uploaded_at' => now(),
                        ]);
                    }
                }
            }

            if (! empty($validated['image_urls'])) {
                foreach ($validated['image_urls'] as $imageUrl) {
                    $pickupRequest->images()->create([
                        'image_url' => $imageUrl,
                        'image_type' => 'before',
                        'uploaded_at' => now(),
                    ]);
                }
            }

            RequestStatusLog::create([
                'pickup_request_id' => $pickupRequest->id,
                'old_status' => null,
                'new_status' => RequestStatus::Pending,
                'changed_by' => $user->id,
                'note' => 'ผู้ขอรับบริการสร้างคำขอรับขยะใหม่',
                'created_at' => now(),
            ]);

            return $pickupRequest;
        });

        return response()->json([
            'message' => 'สร้างคำขอรับขยะสำเร็จ',
            'data' => $pickupRequest->load(['address', 'category', 'images', 'statusLogs.changedBy:id,name,role']),
        ], 201);
    }

    /**
     * ดูรายละเอียดคำขอรับขยะและประวัติการเปลี่ยนสถานะ
     */
    public function show(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        if ($pickupRequest->requester_id !== $request->user()->id) {
            return response()->json(['message' => 'คุณไม่มีสิทธิ์ดูคำขอนี้'], 403);
        }

        $pickupRequest->load([
            'address',
            'category',
            'images',
            'assignments.team',
            'collectionRecord.recordedBy:id,name',
            'statusLogs' => fn ($q) => $q->with('changedBy:id,name,role')->orderBy('created_at')->orderBy('id'),
        ]);

        return response()->json([
            'data' => $pickupRequest,
        ]);
    }

    /**
     * แก้ไขคำขอหรือส่งข้อมูลเพิ่มเติมเมื่อเจ้าหน้าที่ขอข้อมูลเพิ่ม (needs_information)
     */
    public function update(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        if ($pickupRequest->requester_id !== $request->user()->id) {
            return response()->json(['message' => 'คุณไม่มีสิทธิ์แก้ไขคำขอนี้'], 403);
        }

        if (! in_array($pickupRequest->status, [RequestStatus::Pending, RequestStatus::NeedsInformation], true)) {
            return response()->json([
                'message' => 'สามารถแก้ไขคำขอได้เฉพาะสถานะ รอตรวจสอบ (pending) หรือ ขอข้อมูลเพิ่มเติม (needs_information) เท่านั้น',
            ], 422);
        }

        $validated = $request->validate([
            'address_id' => ['sometimes', 'required', 'integer', 'exists:addresses,id'],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:waste_categories,id'],
            'description' => ['nullable', 'string'],
            'estimated_quantity' => ['nullable', 'numeric', 'min:0'],
            'quantity_unit' => ['nullable', 'string', 'max:30'],
            'preferred_pickup_date' => ['nullable', 'date'],
            'preferred_time_start' => ['nullable', 'date_format:H:i'],
            'preferred_time_end' => ['nullable', 'date_format:H:i', 'after_or_equal:preferred_time_start'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['file', 'image', 'max:5120'],
            'image_urls' => ['nullable', 'array', 'max:10'],
            'image_urls.*' => ['string', 'max:500'],
            'note' => ['nullable', 'string'],
        ]);

        if (isset($validated['address_id'])) {
            $ownsAddress = $request->user()->addresses()->where('id', $validated['address_id'])->exists();
            if (! $ownsAddress) {
                return response()->json([
                    'message' => 'ที่อยู่ที่เลือกไม่ถูกต้องหรือไม่ใช่ที่อยู่ของคุณ',
                ], 422);
            }
        }

        DB::transaction(function () use ($request, $pickupRequest, $validated) {
            $wasNeedsInfo = $pickupRequest->status === RequestStatus::NeedsInformation;

            $pickupRequest->fill(Arr::except($validated, ['images', 'image_urls', 'note']));
            $pickupRequest->save();

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $imageFile) {
                    $path = $imageFile->store('pickup-requests/before', 'public');
                    if ($path !== false) {
                        $pickupRequest->images()->create([
                            'image_url' => Storage::disk('public')->url($path),
                            'image_type' => 'before',
                            'uploaded_at' => now(),
                        ]);
                    }
                }
            }

            if (! empty($validated['image_urls'])) {
                foreach ($validated['image_urls'] as $imageUrl) {
                    $pickupRequest->images()->create([
                        'image_url' => $imageUrl,
                        'image_type' => 'before',
                        'uploaded_at' => now(),
                    ]);
                }
            }

            if ($wasNeedsInfo) {
                $this->workflowService->changeStatus(
                    pickupRequest: $pickupRequest,
                    newStatus: RequestStatus::Pending,
                    changedBy: $request->user(),
                    note: $validated['note'] ?? 'ผู้ขอรับบริการแก้ไขและส่งข้อมูลเพิ่มเติมแล้ว'
                );
            }
        });

        return response()->json([
            'message' => 'อัปเดตข้อมูลคำขอสำเร็จ',
            'data' => $pickupRequest->fresh(['address', 'category', 'images', 'statusLogs.changedBy:id,name,role']),
        ]);
    }

    /**
     * ผู้ขอรับบริการยกเลิกคำขอรับขยะ
     */
    public function cancel(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        if ($pickupRequest->requester_id !== $request->user()->id) {
            return response()->json(['message' => 'คุณไม่มีสิทธิ์ยกเลิกคำขอนี้'], 403);
        }

        if (in_array($pickupRequest->status, [RequestStatus::Collecting, RequestStatus::Completed, RequestStatus::Cancelled], true)) {
            return response()->json([
                'message' => 'ไม่สามารถยกเลิกคำขอที่กำลังจัดเก็บ เสร็จสิ้น หรือถูกยกเลิกไปแล้วได้',
            ], 422);
        }

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:1000'],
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
        });

        return response()->json([
            'message' => 'ยกเลิกคำขอสำเร็จ',
            'data' => $pickupRequest->fresh(['statusLogs.changedBy:id,name,role']),
        ]);
    }

    /**
     * ผู้ขอรับบริการลบคำขอรับขยะของตนเอง (Delete)
     */
    public function destroy(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        if ($pickupRequest->requester_id !== $request->user()->id) {
            return response()->json(['message' => 'คุณไม่มีสิทธิ์ลบคำขอนี้'], 403);
        }

        if (in_array($pickupRequest->status, [RequestStatus::Collecting, RequestStatus::Completed], true)) {
            return response()->json([
                'message' => 'ไม่สามารถลบคำขอที่กำลังจัดเก็บหรือจัดเก็บเสร็จสิ้นแล้วได้',
            ], 422);
        }

        $pickupRequest->delete();

        return response()->json([
            'message' => 'ลบคำขอรับขยะสำเร็จ',
        ]);
    }
}
