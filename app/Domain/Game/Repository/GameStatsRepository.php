<?php

namespace App\Domain\Game\Repository;

use App\Domain\Repository\AbstractRepository;
use App\Enums\CacheDuration;
use App\Enums\GameStatus;
use App\Models\Game;
use Illuminate\Support\Facades\DB;

/**
 * Counts and totals over games: site totals, rank counts and the staff dashboard counts.
 * Category counts are in GameCategorisationRepository and CategoryVerificationRepository;
 * the raw SQL group-bys are in App\Domain\Game\DbQueries.
 */
class GameStatsRepository extends AbstractRepository
{
    protected function getCachePrefix(): string
    {
        return "gamestats";
    }

    /**
     * @return integer
     */
    public function grandTotal()
    {
        return Game::orderBy('title', 'asc')->count();
    }

    /**
     * @return integer
     */
    public function totalReleased()
    {
        return Game::where('eu_is_released', 1)->active()->count();
    }

    /**
     * @return integer
     */
    public function totalRanked()
    {
        return Game::whereNotNull('game_rank')->active()->count();
    }

    public function clearCacheTotalRanked($consoleId)
    {
        $cacheKey = $this->buildCacheKey("$consoleId-total-ranked");
        $this->clearCache($cacheKey);
    }

    public function totalRankedByConsole($consoleId)
    {
        $cacheKey = $this->buildCacheKey("$consoleId-total-ranked");
        return $this->rememberCache($cacheKey, CacheDuration::ONE_DAY, function() use ($consoleId) {
            return Game::where('console_id', $consoleId)->whereNotNull('game_rank')->active()->count();
        });
    }

    /**
     * @return integer
     */
    public function totalActive()
    {
        return Game::active()->count();
    }

    /**
     * @return integer
     */
    public function totalDelisted()
    {
        return Game::delisted()->count();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getDelisted()
    {
        return Game::delisted()->orderBy('title', 'asc')->get();
    }

    /**
     * @return integer
     */
    public function totalSoftDeleted()
    {
        return Game::where('game_status', GameStatus::SOFT_DELETED)->count();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getSoftDeleted()
    {
        return Game::where('game_status', GameStatus::SOFT_DELETED)
            ->orderBy('title', 'asc')
            ->get();
    }

    /**
     * @return integer
     */
    public function totalToBeReleased()
    {
        return Game::where('eu_is_released', 0)
            ->whereRaw('DATE(games.eu_release_date) <= CURDATE()')
            ->count();
    }

    /**
     * @return integer
     */
    public function totalNoVideoType()
    {
        return Game::whereNull('video_type')->count();
    }

    /**
     * @return integer
     */
    public function totalNoPrice()
    {
        return Game::whereNull('price_eshop')->count();
    }

    /**
     * @return integer
     */
    public function totalYearWeekStandardQuality($year, $week)
    {
        // fix: week needs to be -1 as MySQL is zero-indexed?
        $week--;

        if ($week < 10) {
            $week = str_pad($week, 2, '0', STR_PAD_LEFT);
        }
        return Game::where('eu_is_released', 1)
            ->where(DB::raw('YEARWEEK(eu_release_date)'), $year.$week)
            ->where('is_low_quality', 0)
            ->orderBy('games.eu_release_date')
            ->orderBy('games.title')
            ->count();
    }

    /**
     * @return integer
     */
    public function totalYearWeekLowQuality($year, $week)
    {
        // fix: week needs to be -1 as MySQL is zero-indexed?
        $week--;

        if ($week < 10) {
            $week = str_pad($week, 2, '0', STR_PAD_LEFT);
        }
        return Game::where('eu_is_released', 1)
            ->where(DB::raw('YEARWEEK(eu_release_date)'), $year.$week)
            ->where('is_low_quality', 1)
            ->orderBy('games.eu_release_date')
            ->orderBy('games.title')
            ->count();
    }
}
