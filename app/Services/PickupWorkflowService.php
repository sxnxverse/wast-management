<?php

namespace App\Services;

use App\Enums\NotificationChannel;
use App\Enums\RequestStatus;
use App\Models\Notification;
use App\Models\PickupRequest;
use App\Models\RequestStatusLog;
use App\Models\User;

class PickupWorkflowService
{
    /**
     * Change the status of a pickup request and record the status log.
     *
     * @param  array<string, mixed>  $additionalAttributes
     */
    public function changeStatus(
        PickupRequest $pickupRequest,
        RequestStatus $newStatus,
        ?User $changedBy = null,
        ?string $note = null,
        array $additionalAttributes = []
    ): PickupRequest {
        $oldStatus = $pickupRequest->status;

        $pickupRequest->fill([
            ...$additionalAttributes,
            'status' => $newStatus,
        ]);
        $pickupRequest->save();

        RequestStatusLog::create([
            'pickup_request_id' => $pickupRequest->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'changed_by' => $changedBy?->id,
            'note' => $note,
            'created_at' => now(),
        ]);

        return $pickupRequest;
    }

    /**
     * Send a notification to a user across one or more channels.
     *
     * @param  array<int, NotificationChannel|string>  $channels
     */
    public function notifyUser(
        int $userId,
        string $title,
        string $message,
        ?int $pickupRequestId = null,
        array $channels = [NotificationChannel::App]
    ): void {
        foreach ($channels as $channel) {
            $channelEnum = $channel instanceof NotificationChannel
                ? $channel
                : NotificationChannel::from($channel);

            Notification::create([
                'user_id' => $userId,
                'pickup_request_id' => $pickupRequestId,
                'channel' => $channelEnum,
                'title' => $title,
                'message' => $message,
                'is_read' => false,
                'sent_at' => now(),
            ]);
        }
    }
}
