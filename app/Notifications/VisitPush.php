<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;

// Rings the inspector's phone. ShouldQueue: the queue worker sends it, so nobody waits for Firebase
class VisitPush extends Notification implements ShouldQueue
{
    use Queueable;

    // the status is saved here as it is now: it may change before the worker sends the push
    public function __construct(
        private int $visitId,
        private string $status,
        private string $change,
    ) {
        $this->onConnection('database');
    }

    public function via(object $notifiable): array
    {
        return [FcmChannel::class];
    }

    // The text shows on the lock screen, so it has no business name and no tax number
    public function toFcm(object $notifiable): FcmMessage
    {
        $data = [
            'change' => $this->change,
            'visit_id' => (string) $this->visitId, // Firebase accepts only strings here
            'status' => $this->status,
        ];

        return FcmMessage::create()
            ->notification(new FcmNotification($this->title(), 'افتح التطبيق لعرض التفاصيل'))
            ->data($data);
    }

    // only the changes that the inspector gets from others
    private function title(): string
    {
        if ($this->change === 'business_changed') {
            return 'تم تغيير محل الزيارة';
        }

        return match ($this->status) {
            'assigned' => 'لديك زيارة جديدة',
            'submitted' => 'تم قبول الزيارة',
            'not_correct' => 'أُعيدت الزيارة إليك للتصحيح',
            'cancelled' => 'تم إلغاء الزيارة',
        };
    }
}
