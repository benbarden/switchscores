<?php

namespace App\Domain\Game\Repository;

use App\Models\Game;

/**
 * Counts of games with no category, for the staff dashboards.
 */
class GameCategorisationRepository
{
    /**
     * @return integer
     */
    public function totalNoCategoryExcludingLowQuality()
    {
        return Game::whereNull('category_id')->where('is_low_quality', 0)->count();
    }

    /**
     * @return integer
     */
    public function totalNoCategoryAll()
    {
        return Game::whereNull('category_id')->count();
    }

    /**
     * @return integer
     */
    public function totalNoCategoryWithCollectionId()
    {
        return Game::whereNotNull('collection_id')->whereNull('category_id')->count();
    }

    /**
     * @return integer
     */
    public function totalNoCategoryWithReviews()
    {
        return Game::where('review_count', '>', 0)->whereNull('category_id')->count();
    }
}
