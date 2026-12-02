<?php

namespace App\Http\Controllers\Staff\Games;

use Illuminate\Routing\Controller as Controller;

use App\Domain\AffiliateCodes\TopRatedGaps;
use App\Domain\AffiliateCodes\UsLinkCheckSummary;
use App\Domain\View\Breadcrumbs\StaffBreadcrumbs;
use App\Domain\View\PageBuilders\StaffPageBuilder;

use App\Domain\Game\Repository as GameRepository;
use App\Domain\Game\DbQueries as GameDbQueries;
use App\Domain\Game\Repository\CategoryVerificationRepository;
use App\Domain\Game\Repository\GameStatsRepository;
use App\Domain\GameLists\Repository as GameListsRepository;
use App\Domain\Game\Repository\GameAffiliateRepository;
use App\Models\Console;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(
        private StaffPageBuilder $pageBuilder,
        private GameStatsRepository $repoGameStats,
        private CategoryVerificationRepository $repoCategoryVerification,
        private GameDbQueries $dbGame,
        private GameListsRepository $repoGameLists,
        private GameAffiliateRepository $repoGameAffiliate,
        private GameRepository $repoGame,
        private TopRatedGaps $topRatedGaps,
        private UsLinkCheckSummary $usLinkCheck,
    )
    {
    }

    public function show()
    {
        $pageTitle = 'Games dashboard';
        $bindings = $this->pageBuilder->build($pageTitle, StaffBreadcrumbs::gamesDashboard())->bindings;

        // Games to release
        $bindings['GamesForReleaseCount'] = $this->repoGameStats->totalToBeReleased();

        // Missing data
        $bindings['NoNintendoCoUkLinkCount'] = $this->repoGameLists->noNintendoCoUkLink()->count();
        $bindings['BrokenNintendoCoUkLinkCount'] = $this->repoGameLists->brokenNintendoCoUkLink()->count();
        $bindings['NoPriceCount'] = $this->repoGameStats->totalNoPrice();
        $bindings['MissingVideoTypeCount'] = $this->repoGameStats->totalNoVideoType();
        $bindings['MissingPlayersCount'] = DB::table('games')
            ->whereNull('players')
            ->where('game_status', 'active')
            ->count();

        // Game stats by status
        $bindings['TotalGameCount'] = $this->repoGameStats->grandTotal();
        $bindings['ActiveGameCount'] = $this->repoGameStats->totalActive();
        $bindings['DelistedGameCount'] = $this->repoGameStats->totalDelisted();
        $bindings['SoftDeletedGameCount'] = $this->repoGameStats->totalSoftDeleted();

        // Verification
        $bindings['CategoryVerified'] = $this->repoCategoryVerification->totalCategoryVerified();
        $bindings['CategoryUnverified'] = $this->repoCategoryVerification->totalCategoryUnverified();
        $bindings['CategoryNeedsReview'] = $this->repoCategoryVerification->totalCategoryNeedsReview();

        // Crawl lifecycle stats (active games only)
        $bindings['CrawlNotYetCrawled'] = DB::table('games')
            ->whereNull('last_crawled_at')
            ->where('game_status', 'active')
            ->count();
        $bindings['CrawlStatus200'] = DB::table('games')
            ->where('last_crawl_status', 200)
            ->where('game_status', 'active')
            ->count();
        $bindings['CrawlStatus404'] = DB::table('games')
            ->where('last_crawl_status', 404)
            ->where('game_status', 'active')
            ->count();
        $bindings['CrawlStatus410'] = DB::table('games')
            ->where('last_crawl_status', 410)
            ->where('game_status', 'active')
            ->count();
        $bindings['CrawlStatusRedirect'] = DB::table('games')
            ->whereBetween('last_crawl_status', [300, 399])
            ->where('game_status', 'active')
            ->count();
        $bindings['CrawlStatusError'] = DB::table('games')
            ->where('last_crawl_status', '>=', 500)
            ->where('game_status', 'active')
            ->count();

        return view('staff.games.dashboard', $bindings);
    }

    public function stats()
    {
        $pageTitle = 'Games stats';
        $bindings = $this->pageBuilder->build($pageTitle, StaffBreadcrumbs::gamesSubpage($pageTitle))->bindings;

        // Game stats by status
        $bindings['TotalGameCount'] = $this->repoGameStats->grandTotal();
        $bindings['ActiveGameCount'] = $this->repoGameStats->totalActive();
        $bindings['DelistedGameCount'] = $this->repoGameStats->totalDelisted();
        $bindings['SoftDeletedGameCount'] = $this->repoGameStats->totalSoftDeleted();

        // Format stats
        $bindings['FormatDigital'] = $this->dbGame->getFormatDigital();
        $bindings['FormatPhysical'] = $this->dbGame->getFormatPhysical();
        $bindings['FormatDLC'] = $this->dbGame->getFormatDLC();
        $bindings['FormatDemo'] = $this->dbGame->getFormatDemo();

        return view('staff.games.stats', $bindings);
    }

    /**
     * Amazon affiliate counts, moved off the dashboard to their own subpage (#189).
     */
    public function affiliates()
    {
        $pageTitle = 'Affiliates';
        $bindings = $this->pageBuilder->build($pageTitle, StaffBreadcrumbs::gamesSubpage($pageTitle))->bindings;

        $bindings['AmazonUSUncheckedCount'] = $this->repoGameAffiliate->countUnchecked('us');
        $bindings['AmazonUSLinkedCount'] = $this->repoGameAffiliate->countLinked('us');
        $bindings['AmazonUSNoProductCount'] = $this->repoGameAffiliate->countNoProduct('us');
        $bindings['AmazonUSIgnoredCount'] = $this->repoGameAffiliate->countIgnored('us');
        $bindings['AmazonUKUncheckedCount'] = $this->repoGameAffiliate->countUnchecked('uk');
        $bindings['AmazonUKLinkedCount'] = $this->repoGameAffiliate->countLinked('uk');
        $bindings['AmazonUKNoProductCount'] = $this->repoGameAffiliate->countNoProduct('uk');
        $bindings['AmazonUKIgnoredCount'] = $this->repoGameAffiliate->countIgnored('uk');

        $bindings['GapConsoles'] = Console::orderBy('id')->get();
        $bindings['GapOverviewUs'] = $this->topRatedGaps->overview('us');
        $bindings['GapOverviewUk'] = $this->topRatedGaps->overview('uk');
        $bindings['GapProgressUs'] = $this->topRatedGaps->progress('us');
        $bindings['GapProgressUk'] = $this->topRatedGaps->progress('uk');

        $bindings['LinkCheck'] = $this->usLinkCheck->build();
        $bindings['LinkCheckGroups'] = UsLinkCheckSummary::GROUPS;

        return view('staff.games.affiliates', $bindings);
    }

    /**
     * "Go to game ID" on the dashboard: straight to that game's detail page (#189).
     */
    public function goToGame()
    {
        $gameId = trim((string) request()->input('game_id'));

        if (ctype_digit($gameId) && $this->repoGame->findWithoutCache($gameId)) {
            return redirect()->route('staff.games.detail', ['gameId' => $gameId]);
        }

        return redirect()->route('staff.games.dashboard')
            ->with('goToGameError', 'No game with ID '.$gameId.'.');
    }
}
