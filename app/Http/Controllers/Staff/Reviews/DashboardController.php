<?php

namespace App\Http\Controllers\Staff\Reviews;

use Illuminate\Routing\Controller as Controller;

use App\Domain\View\Breadcrumbs\StaffBreadcrumbs;
use App\Domain\View\PageBuilders\StaffPageBuilder;

use App\Domain\QuickReview\Repository as QuickReviewRepository;
use App\Domain\Game\Repository\GameStatsRepository;
use App\Domain\ReviewDraft\Repository\HoldingRepository as ReviewDraftHoldingRepository;
use App\Domain\ReviewDraft\Stats as ReviewDraftStats;
use App\Domain\Unranked\Repository as UnrankedRepository;
use App\Domain\ReviewLink\Stats as ReviewLinkStats;
use App\Domain\Steam\Repository as SteamRepository;

use App\Enums\SteamStatus;
use App\Models\QuickReview;

class DashboardController extends Controller
{
    public function __construct(
        private StaffPageBuilder $pageBuilder,
        private GameStatsRepository $repoGameStats,
        private ReviewDraftHoldingRepository $repoReviewDraftHolding,
        private QuickReviewRepository $repoQuickReview,
        private ReviewDraftStats $statsReviewDraft,
        private UnrankedRepository $repoUnranked,
        private ReviewLinkStats $statsReviewLink,
        private SteamRepository $repoSteam
    )
    {
    }

    public function show()
    {
        $pageTitle = 'Reviews dashboard';
        $bindings = $this->pageBuilder->build($pageTitle, StaffBreadcrumbs::reviewsDashboard())->bindings;

        $allowedYears = resolve('Domain\GameCalendar\AllowedDates')->releaseYears();

        // Action lists
        $bindings['ReviewDraftUnprocessedCount'] = $this->repoReviewDraftHolding->countPending();
        $pendingQuickReview = $this->repoQuickReview->byStatus(QuickReview::STATUS_PENDING);
        $bindings['PendingQuickReviewCount'] = count($pendingQuickReview);

        // Stats
        $bindings['ReviewLinkCount'] = $this->statsReviewLink->totalOverall();
        $bindings['RankedGameCount'] = $this->repoGameStats->totalRanked();
        $bindings['UnrankedGameCount'] = $this->repoUnranked->totalUnranked();

        // Unranked breakdown
        $bindings['UnrankedReviews2'] = $this->repoUnranked->totalByReviewCount(2);
        $bindings['UnrankedReviews1'] = $this->repoUnranked->totalByReviewCount(1);
        $bindings['UnrankedReviews0'] = $this->repoUnranked->totalByReviewCount(0);
        foreach ($allowedYears as $year) {
            $bindings['UnrankedYear'.$year] = $this->repoUnranked->totalByYear($year);
        }
        $bindings['UnrankedLowQuality'] = $this->repoUnranked->totalLowQuality();
        $bindings['AllowedYears'] = $allowedYears;

        $bindings['ProcessStatusStats'] = $this->statsReviewDraft->getProcessStatusStats();

        // Steam coverage
        $bindings['SteamCountLinked']           = $this->repoSteam->countByStatus(SteamStatus::LINKED);
        $bindings['SteamCountNotOnSteam']       = $this->repoSteam->countByStatus(SteamStatus::NOT_ON_STEAM);
        $bindings['SteamCountNotChecked']       = $this->repoSteam->countByStatus(SteamStatus::NOT_CHECKED);
        $bindings['SteamCountUnrankedNotChecked'] = $this->repoSteam->countUnrankedNotChecked();

        return view('staff.reviews.dashboard', $bindings);
    }
}
