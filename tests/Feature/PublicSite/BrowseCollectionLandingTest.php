<?php

namespace Tests\Feature\PublicSite;

use App\Enums\GameStatus;
use App\Models\Console;
use App\Models\Game;
use App\Models\GameCollection;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * The browse by collection landing page. It must count games in the database: loading each
 * collection's games to count them grows with the catalogue and can run the page out of memory.
 */
class BrowseCollectionLandingTest extends TestCase
{
    use DatabaseTransactions;

    private function makeCollection(string $name): GameCollection
    {
        return GameCollection::create([
            'name' => $name,
            'link_title' => 'test-browse-collection-landing-'.uniqid(),
        ]);
    }

    private function makeGames(GameCollection $collection, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $game = new Game();
            $game->title = 'Browse Collection Landing Test Game '.uniqid();
            $game->link_title = 'test-browse-collection-landing-'.uniqid();
            $game->console_id = Console::ID_SWITCH_1;
            $game->game_status = GameStatus::ACTIVE;
            $game->collection_id = $collection->id;
            $game->save();
        }
    }

    public function testShowsGameCountsWithoutLoadingGames()
    {
        $collection = $this->makeCollection('Browse Collection Landing Test With Games');
        $this->makeGames($collection, 3);
        $this->makeCollection('Browse Collection Landing Test Empty');

        $gamesLoaded = 0;
        Event::listen('eloquent.retrieved: '.Game::class, function () use (&$gamesLoaded) {
            $gamesLoaded++;
        });

        $response = $this->get(route('browse.byCollection.landing'));

        $response->assertStatus(200);
        $response->assertSeeInOrder(['Browse Collection Landing Test With Games', '3']);
        $response->assertDontSee('Browse Collection Landing Test Empty');
        $this->assertSame(0, $gamesLoaded);
    }
}
