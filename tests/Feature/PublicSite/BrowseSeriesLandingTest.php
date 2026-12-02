<?php

namespace Tests\Feature\PublicSite;

use App\Enums\GameStatus;
use App\Models\Console;
use App\Models\Game;
use App\Models\GameSeries;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * The browse by series landing page. It must count games in the database: loading each series'
 * games to count them grows with the catalogue and can run the page out of memory.
 */
class BrowseSeriesLandingTest extends TestCase
{
    use DatabaseTransactions;

    private function makeSeries(string $name): GameSeries
    {
        return GameSeries::create([
            'series' => $name,
            'link_title' => 'test-browse-series-landing-'.uniqid(),
        ]);
    }

    private function makeGames(GameSeries $series, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $game = new Game();
            $game->title = 'Browse Series Landing Test Game '.uniqid();
            $game->link_title = 'test-browse-series-landing-'.uniqid();
            $game->console_id = Console::ID_SWITCH_1;
            $game->game_status = GameStatus::ACTIVE;
            $game->series_id = $series->id;
            $game->save();
        }
    }

    public function testShowsGameCountsWithoutLoadingGames()
    {
        $series = $this->makeSeries('Browse Series Landing Test With Games');
        $this->makeGames($series, 3);
        $this->makeSeries('Browse Series Landing Test Empty');

        $gamesLoaded = 0;
        Event::listen('eloquent.retrieved: '.Game::class, function () use (&$gamesLoaded) {
            $gamesLoaded++;
        });

        $response = $this->get(route('browse.bySeries.landing'));

        $response->assertStatus(200);
        $response->assertSeeInOrder(['Browse Series Landing Test With Games', '3']);
        $response->assertDontSee('Browse Series Landing Test Empty');
        $this->assertSame(0, $gamesLoaded);
    }
}
