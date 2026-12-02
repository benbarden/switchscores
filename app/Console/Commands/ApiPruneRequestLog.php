<?php

namespace App\Console\Commands;

use App\Domain\ApiRequestLog\Repository as ApiRequestLogRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Nightly, in the "site" cron group: deletes API request log rows older than 12 months, so the
 * table doesn't grow forever. Nothing on the site reads the log; a year is kept so usage can
 * still be compared across a year (Ben, 2026-12-02).
 */
class ApiPruneRequestLog extends Command
{
    const KEEP_MONTHS = 12;

    protected $signature = 'api:prune-request-log';

    protected $description = 'Delete API request log rows older than 12 months.';

    public function handle(ApiRequestLogRepository $repoApiRequestLog): int
    {
        $cutoff = now()->subMonths(self::KEEP_MONTHS);

        $deleted = $repoApiRequestLog->deleteOlderThan($cutoff);

        $summary = 'API request log: '.$deleted.' rows older than '.$cutoff->toDateString().' deleted.';
        $this->info($summary);
        Log::channel('cron')->info($summary);

        return self::SUCCESS;
    }
}
