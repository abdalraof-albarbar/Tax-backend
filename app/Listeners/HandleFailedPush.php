<?php

namespace App\Listeners;

use App\Models\DeviceToken;
use Illuminate\Notifications\Events\NotificationFailed;
use Kreait\Firebase\Exception\Messaging\NotFound;
use NotificationChannels\Fcm\FcmChannel;

// The Firebase library does not stop when a push fails: it only fires this event
class HandleFailedPush
{
    public function handle(NotificationFailed $event): void
    {
        // without a report the error was already thrown, for example a missing Firebase file
        if ($event->channel !== FcmChannel::class || ! isset($event->data['report'])) {
            return;
        }

        $report = $event->data['report'];

        // the app was removed from the phone: this token will never work again
        if ($report->error() instanceof NotFound) {
            DeviceToken::where('token', $report->target()->value())->delete();

            return;
        }

        // any other error: the worker tries again, then saves the reason in failed_jobs
        throw $report->error();
    }
}
