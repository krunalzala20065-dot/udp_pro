<?php

namespace App\Services;

use App\Models\AppNotification;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    public static function notify(
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?int $userId = null,
        ?int $businessId = null
    ): void {
        try {
            if (! Schema::hasTable('app_notifications')) {
                return;
            }

            AppNotification::create([
                'business_id' => $businessId ?? BusinessContext::activeBusinessId(),
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
                'is_read' => false,
            ]);
        } catch (\Throwable) {
            // Never disrupt business operations if notification insertion fails.
        }
    }
}
