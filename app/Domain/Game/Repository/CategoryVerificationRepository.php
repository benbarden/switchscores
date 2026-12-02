<?php

namespace App\Domain\Game\Repository;

use App\Models\Game;

use Illuminate\Support\Collection;

class CategoryVerificationRepository
{
    public function getOldestUnverifiedGames(int $limit = 15): Collection
    {
        return Game::query()
            ->where('category_verification', Game::VERIF_UNVERIFIED)
            ->where('is_low_quality', 0)
            ->active()
            ->orderBy('id', 'asc')
            ->limit($limit)
            ->get();
    }

    public function totalCategoryUnverified()
    {
        return Game::where('category_verification', Game::VERIF_UNVERIFIED)->count();
    }

    public function totalCategoryVerified()
    {
        return Game::where('category_verification', Game::VERIF_VERIFIED)->count();
    }

    public function totalCategoryNeedsReview()
    {
        return Game::where('category_verification', Game::VERIF_NEEDS_REVIEW)->count();
    }
}