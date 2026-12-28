<?php

namespace App\Notifications;

use App\Models\User;
use App\Models\Visit;
use Illuminate\Notifications\Notification;

// $change is "status_changed" or "business_changed"
class VisitChanged extends Notification
{
    public function __construct(
        private Visit $visit,
        private string $change,
        private User $changedBy,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // saved in notifications.data
    public function toArray(object $notifiable): array
    {
        return [
            'change' => $this->change,
            'visit_id' => $this->visit->visit_id,
            'status' => $this->visit->status,
            'changed_by' => $this->changedBy->name,
            'changed_by_role' => $this->changedBy->role,
        ];
    }
}
