<?php

namespace Tests\Feature\Staff;

use App\Models\Console;
use App\Models\Game;
use App\Models\GscPageSnapshot;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Staff Insights, Games table: like the other tables, the name goes to the snapshot history,
 * and View goes to the game (staff game detail).
 */
class InsightsGamesTableTest extends TestCase
{
    use DatabaseTransactions;

    public function testGameNameLinksToHistoryAndViewLinksToGameDetail()
    {
        $game = new Game();
        $game->title = 'Zqx Insights Games Table';
        $game->link_title = 'test-insights-games-'.uniqid();
        $game->console_id = Console::ID_SWITCH_1;
        $game->save();

        $pageUrl = 'https://www.switchscores.com/games/'.$game->id.'/'.$game->link_title;
        // A date after any real snapshot, so this is the latest
        GscPageSnapshot::create([
            'page_url' => $pageUrl,
            'page_type' => 'game',
            'game_id' => $game->id,
            'snapshot_date' => '2031-01-10',
            'window_days' => 28,
            'clicks' => 1,
            'impressions' => 900000,
            'avg_position' => 5.5,
            'query_count' => 1,
            'top_queries' => [],
        ]);

        $historyUrl = route('staff.insights.page', ['url' => $pageUrl]);

        $this->actingAs(new User(['display_name' => 'Insights Test', 'is_staff' => 1]))
            ->get(route('staff.insights.index'))
            ->assertStatus(200)
            ->assertSee('<a href="'.e($historyUrl).'">Zqx Insights Games Table</a>', false)
            ->assertSee('<a href="/staff/games/detail/'.$game->id.'">View</a>', false);
    }
}
