<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Visit;

trait LocksStartedVisit
{
    /**
     * Call it inside DB::transaction, before saving a report, a photo or a document.
     * The visit row stays locked until the transaction ends, so a cancel at the same moment waits.
     */
    private function lockStartedVisit(int $visitId): void
    {
        $status = Visit::whereKey($visitId)->lockForUpdate()->value('status');

        abort_if($status !== 'started', 409, 'This visit is not started');
    }
}
