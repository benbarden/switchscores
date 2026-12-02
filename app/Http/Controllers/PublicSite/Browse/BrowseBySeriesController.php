<?php

namespace App\Http\Controllers\PublicSite\Browse;

use Illuminate\Routing\Controller as Controller;
use Illuminate\Http\Request;

use App\Domain\View\Breadcrumbs\PublicBreadcrumbs;
use App\Domain\View\PageBuilders\PublicPageBuilder;
use App\Domain\View\BrowseText;
use App\Domain\GameSeries\Repository as GameSeriesRepository;
use App\Domain\GameSeries\Repository\GameSeriesBrowseRepository;
use App\Models\Console;

class BrowseBySeriesController extends Controller
{
    public function __construct(
        private PublicPageBuilder $pageBuilder,
        private GameSeriesRepository $repoGameSeries,
        private GameSeriesBrowseRepository $repoGameSeriesBrowse,
    ) {
    }

    private function resolveConsoleId(Request $request): ?int
    {
        return match($request->get('console')) {
            'switch-1' => Console::ID_SWITCH_1,
            'switch-2' => Console::ID_SWITCH_2,
            default    => null,
        };
    }

    public function landing()
    {
        $pageTitle = 'Browse games by series';
        $bindings = $this->pageBuilder->build($pageTitle, PublicBreadcrumbs::browseSeriesLanding())->bindings;

        $bindings['SeriesList'] = $this->repoGameSeriesBrowse->allWithGameCounts();

        return view('public.browse.by-series.landing', $bindings);
    }

    public function page(Request $request, $series)
    {
        $gameSeries = $this->repoGameSeries->getByLinkTitle($series);
        if (!$gameSeries) abort(404);

        $seriesId   = $gameSeries->id;
        $seriesName = $gameSeries->series;
        $consoleId  = $this->resolveConsoleId($request);
        $consoleSlug = $request->get('console');

        $pageTitle = BrowseText::gamesLabel($seriesName);
        $bindings = $this->pageBuilder->build($pageTitle, PublicBreadcrumbs::browseSeriesPage($seriesName))->bindings;

        $bindings['GameSeries']  = $gameSeries;
        $bindings['ConsoleSlug'] = $consoleSlug;
        $bindings['CanonicalUrl'] = route('browse.bySeries.page', ['series' => $gameSeries->link_title]);

        $stats = $this->repoGameSeries->getSnapshotStatsBySeriesMerged($seriesId, $consoleId);

        $bindings['Stats']      = $stats;
        $bindings['TopRated']   = $this->repoGameSeries->rankedBySeriesMerged($seriesId, $consoleId, 12);
        $bindings['HiddenGems'] = $this->repoGameSeries->hiddenGemsBySeriesMerged($seriesId, $consoleId, 12);
        $bindings['MetaNoIndex'] = $stats['total'] === 0;

        if ($gameSeries->meta_description) {
            $bindings['MetaDescription'] = $gameSeries->meta_description;
        }

        return view('public.browse.by-series.page', $bindings);
    }

    public function list(Request $request, $series)
    {
        $gameSeries = $this->repoGameSeries->getByLinkTitle($series);
        if (!$gameSeries) abort(404);

        $seriesId   = $gameSeries->id;
        $seriesName = $gameSeries->series;
        $consoleId  = $this->resolveConsoleId($request);
        $consoleSlug = $request->get('console');

        $pageTitle = 'List of '.BrowseText::gamesLabel($seriesName);
        $bindings = $this->pageBuilder->build($pageTitle, PublicBreadcrumbs::browseSeriesList($seriesName, $gameSeries->link_title))->bindings;

        $bindings['GameSeries']  = $gameSeries;
        $bindings['ConsoleSlug'] = $consoleSlug;
        $bindings['GamesLabel']  = BrowseText::gamesLabel($seriesName);
        $bindings['MetaDescription'] = BrowseText::listMetaDescription($seriesName);

        $allowedFilters = ['ranked', 'hidden', 'noreviews'];
        $filter = $request->get('filter', 'ranked');
        if (!in_array($filter, $allowedFilters)) {
            $filter = 'ranked';
        }
        $defaultSort = $filter == 'noreviews' ? 'release_desc' : 'rating_desc';

        $allowedSorts = ['title_asc', 'title_desc', 'rating_desc', 'rating_asc', 'release_desc', 'release_asc'];
        $sort = $request->get('sort', $defaultSort);
        if (!in_array($sort, $allowedSorts)) {
            $sort = $defaultSort;
        }

        $page    = max((int) $request->get('page', 1), 1);
        $perPage = 36;

        $games = $this->repoGameSeries->listBySeriesMerged($seriesId, $page, $perPage, $filter, $sort, $consoleId);

        $bindings['Games']        = $games;
        $bindings['sort']         = $sort;
        $bindings['filter']       = $filter;
        $bindings['CanonicalUrl'] = route('browse.bySeries.list', ['series' => $gameSeries->link_title]);
        $bindings['MetaNoIndex']  = $games['total'] === 0;

        return view('public.browse.by-series.list', $bindings);
    }
}
