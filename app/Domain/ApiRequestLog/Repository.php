<?php

namespace App\Domain\ApiRequestLog;

use App\Models\ApiRequestLog;
use Carbon\Carbon;

class Repository
{
    /**
     * Deletes every row logged before $cutoff, and returns how many went.
     */
    public function deleteOlderThan(Carbon $cutoff): int
    {
        return ApiRequestLog::where('created_at', '<', $cutoff)->delete();
    }
}
