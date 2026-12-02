<?php

namespace Tests\Feature\PublicSite;

use App\Models\Category;
use App\Models\GameCollection;
use App\Models\GameSeries;
use App\Models\Tag;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * The browse list pages (category, tag, series and collection) have a generated meta description
 * and a title that doesn't double up "games", and link up to their main page.
 */
class BrowseListMetaTest extends TestCase
{
    use DatabaseTransactions;

    private function slug(): string
    {
        return 'test-browse-list-meta-'.uniqid();
    }

    private function assertListPage(string $url, string $pageUrl, string $label, string $metaName)
    {
        $response = $this->get($url);

        $response->assertStatus(200);
        $response->assertSee(
            '<meta name="description" content="List of Switch '.$metaName.', ranked by review score." />',
            false
        );
        $response->assertSee('<title>List of '.$label, false);
        $response->assertSee($pageUrl, false);
    }

    public function testCategoryList()
    {
        $category = Category::create(['name' => 'Browse List Meta Card game', 'link_title' => $this->slug()]);

        $this->assertListPage(
            route('browse.byCategory.list', ['category' => $category->link_title]),
            route('browse.byCategory.page', ['category' => $category->link_title]),
            'Browse List Meta Card games',
            'Browse List Meta Card games'
        );
    }

    public function testTagList()
    {
        $tag = Tag::create(['tag_name' => 'Browse List Meta Mini games', 'link_title' => $this->slug()]);

        $this->assertListPage(
            route('browse.byTag.list', ['tag' => $tag->link_title]),
            route('browse.byTag.page', ['tag' => $tag->link_title]),
            'Browse List Meta Mini games',
            'Browse List Meta Mini games'
        );
    }

    public function testSeriesList()
    {
        $series = GameSeries::create(['series' => 'Browse List Meta Asterix & Obelix', 'link_title' => $this->slug()]);

        $this->assertListPage(
            route('browse.bySeries.list', ['series' => $series->link_title]),
            route('browse.bySeries.page', ['series' => $series->link_title]),
            'Browse List Meta Asterix &amp; Obelix games',
            'Browse List Meta Asterix &amp; Obelix games'
        );
    }

    public function testCollectionList()
    {
        $collection = GameCollection::create(['name' => 'Browse List Meta Arcade', 'link_title' => $this->slug()]);

        $this->assertListPage(
            route('browse.byCollection.list', ['collection' => $collection->link_title]),
            route('browse.byCollection.page', ['collection' => $collection->link_title]),
            'Browse List Meta Arcade games',
            'Browse List Meta Arcade games'
        );
    }
}
