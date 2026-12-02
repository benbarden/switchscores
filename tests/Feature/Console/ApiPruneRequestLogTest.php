<?php

namespace Tests\Feature\Console;

use App\Models\ApiRequestLog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * The API request log keeps 12 months of rows.
 */
class ApiPruneRequestLogTest extends TestCase
{
    use DatabaseTransactions;

    private function logRow(string $path, \DateTimeInterface $at): ApiRequestLog
    {
        $row = ApiRequestLog::create([
            'api_version' => ApiRequestLog::VERSION_V1,
            'method' => 'GET',
            'path' => $path,
            'status_code' => 200,
            'duration_ms' => 1,
        ]);
        $row->created_at = $at;
        $row->save();

        return $row;
    }

    public function testRowsOlderThan12MonthsAreDeleted()
    {
        $old = $this->logRow('zqx/prune/old', now()->subMonths(12)->subDay());
        $kept = $this->logRow('zqx/prune/kept', now()->subMonths(12)->addDay());
        $recent = $this->logRow('zqx/prune/recent', now()->subDay());

        $this->assertSame(0, Artisan::call('api:prune-request-log'));

        $this->assertNull(ApiRequestLog::find($old->id));
        $this->assertNotNull(ApiRequestLog::find($kept->id));
        $this->assertNotNull(ApiRequestLog::find($recent->id));
        $this->assertStringContainsString('rows older than', Artisan::output());
    }
}
