<?php

namespace App\Domain\GameSeries\Repository;

use App\Models\GameSeries;
use Illuminate\Database\Eloquent\Collection;

/**
 * Series for the public browse pages.
 */
class GameSeriesBrowseRepository
{
    /**
     * All series with a games_count. The counts come from the database rather than loading each
     * series' games, which grows with the catalogue and can run the landing page out of memory.
     */
    public function allWithGameCounts(): Collection
    {
        return GameSeries::withCount('games')
            ->orderBy('series', 'asc')
            ->get();
    }
}
