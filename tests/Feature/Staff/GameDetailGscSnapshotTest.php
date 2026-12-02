<?php

namespace Tests\Feature\Staff;

use App\Models\Console;
use App\Models\Game;
use App\Models\GscPageSnapshot;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * The GSC snapshot tab on staff game detail says how old its figures are, and marks them stale
 * once the latest snapshot is more than a week old.
 */
class GameDetailGscSnapshotTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): User
    {
        return new User([
            'display_name' => 'GSC Snapshot Test',
            'email' => 'xx.gsc.snapshot.test.'.uniqid().'@switchscores.com',
            'is_staff' => 1,
            'is_owner' => 1,
        ]);
    }

    private function gameWithSnapshot(\DateTimeInterface $snapshotDate): Game
    {
        $game = new Game();
        $game->title = 'Zqx GSC Snapshot Game';
        $game->link_title = 'test-gsc-snapshot-'.uniqid();
        $game->console_id = Console::ID_SWITCH_1;
        $game->save();

        GscPageSnapshot::create([
            'page_url' => 'https://www.switchscores.com/games/'.$game->id.'/'.$game->link_title,
            'page_type' => 'game',
            'game_id' => $game->id,
            'snapshot_date' => $snapshotDate,
            'window_days' => 28,
            'clicks' => 3,
            'impressions' => 100,
            'avg_position' => 12.5,
            'query_count' => 4,
            'top_queries' => [],
        ]);

        return $game;
    }

    public function testRecentSnapshotIsNotStale()
    {
        $game = $this->gameWithSnapshot(now()->subDays(2));

        $this->actingAs($this->owner())
            ->get('/staff/games/detail/'.$game->id)
            ->assertStatus(200)
            ->assertSee('As of '.now()->subDays(2)->format('j F Y'))
            ->assertDontSee('figures are out of date');
    }

    public function testOldSnapshotIsMarkedStale()
    {
        $game = $this->gameWithSnapshot(now()->subDays(40));

        $this->actingAs($this->owner())
            ->get('/staff/games/detail/'.$game->id)
            ->assertStatus(200)
            ->assertSee('As of '.now()->subDays(40)->format('j F Y'))
            ->assertSee('Stale')
            ->assertSee('figures are out of date');
    }
}
