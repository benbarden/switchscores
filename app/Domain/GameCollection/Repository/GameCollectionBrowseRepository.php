<?php

namespace App\Domain\GameCollection\Repository;

use App\Models\GameCollection;
use Illuminate\Database\Eloquent\Collection;

/**
 * Collections for the public browse pages.
 */
class GameCollectionBrowseRepository
{
    /**
     * All collections with a games_count. The counts come from the database rather than loading
     * each collection's games, which grows with the catalogue and can run the landing page out
     * of memory.
     */
    public function allWithGameCounts(): Collection
    {
        return GameCollection::withCount('games')
            ->orderBy('name', 'asc')
            ->get();
    }
}
