<?php

namespace App\Http\Controllers\PublicSite\Browse;

use Illuminate\Routing\Controller as Controller;
use Illuminate\Http\Request;

use App\Domain\View\Breadcrumbs\PublicBreadcrumbs;
use App\Domain\View\PageBuilders\PublicPageBuilder;
use App\Domain\View\BrowseText;
use App\Domain\Category\Repository as CategoryRepository;
use App\Domain\Category\Repository\CategoryBrowseRepository;
use App\Models\Console;

class BrowseByCategoryController extends Controller
{
    public function __construct(
        private PublicPageBuilder $pageBuilder,
        private CategoryRepository $repoCategory,
        private CategoryBrowseRepository $repoCategoryBrowse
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
        $pageTitle = 'Browse games by category';
        $bindings = $this->pageBuilder->build($pageTitle, PublicBreadcrumbs::browseCategoryLanding())->bindings;

        $bindings['CategoryList'] = $this->repoCategoryBrowse->topLevelWithGameCounts();

        return view('public.browse.by-category.landing', $bindings);
    }

    public function page(Request $request, $category)
    {
        $category = $this->repoCategory->getByLinkTitle($category);
        if (!$category) abort(404);

        $categoryId   = $category->id;
        $categoryName = $category->name;
        $consoleId    = $this->resolveConsoleId($request);
        $consoleSlug  = $request->get('console');

        $pageTitle = BrowseText::gamesLabel($categoryName);

        if ($category->parent_id) {
            $categoryParent = $this->repoCategory->find($category->parent_id);
            $bindings = $this->pageBuilder->build($pageTitle, PublicBreadcrumbs::browseCategoryPage($categoryName, $categoryParent))->bindings;
        } else {
            $bindings = $this->pageBuilder->build($pageTitle, PublicBreadcrumbs::browseCategoryPage($categoryName))->bindings;
        }

        $bindings['Category']    = $category;
        $bindings['ConsoleSlug'] = $consoleSlug;
        $bindings['CanonicalUrl'] = route('browse.byCategory.page', ['category' => $category->link_title]);

        $stats = $this->repoCategory->getSnapshotStatsMerged($category, $consoleId);

        $bindings['Stats']      = $stats;
        $bindings['TopRated']   = $this->repoCategory->rankedByCategoryMerged($categoryId, $consoleId, 12);
        $bindings['HiddenGems'] = $this->repoCategory->hiddenGemsByCategoryMerged($categoryId, $consoleId, 12);
        // Same reasoning as the list view: a console with no games in this category is a valid
        // but empty page, and serving it as an indexable 200 is a soft 404.
        $bindings['MetaNoIndex'] = $stats['total'] === 0;

        if ($category->meta_description) {
            $bindings['MetaDescription'] = $category->meta_description;
        }

        return view('public.browse.by-category.page', $bindings);
    }

    public function list(Request $request, $category)
    {
        $category = $this->repoCategory->getByLinkTitle($category);
        if (!$category) abort(404);

        $categoryId   = $category->id;
        $categoryName = $category->name;
        $consoleId    = $this->resolveConsoleId($request);
        $consoleSlug  = $request->get('console');

        $pageTitle = 'List of '.BrowseText::gamesLabel($categoryName);

        if ($category->parent_id) {
            $categoryParent = $this->repoCategory->find($category->parent_id);
            $bindings = $this->pageBuilder->build($pageTitle, PublicBreadcrumbs::browseCategoryList('List', $category, $categoryParent))->bindings;
        } else {
            $bindings = $this->pageBuilder->build($pageTitle, PublicBreadcrumbs::browseCategoryList('List', $category))->bindings;
        }

        $bindings['Category']    = $category;
        $bindings['ConsoleSlug'] = $consoleSlug;
        $bindings['GamesLabel']  = BrowseText::gamesLabel($categoryName);
        $bindings['MetaDescription'] = BrowseText::listMetaDescription($categoryName);

        // Filters
        $allowedFilters = ['ranked', 'hidden', 'noreviews'];
        $filter = $request->get('filter', 'ranked');
        if (!in_array($filter, $allowedFilters)) {
            $filter = 'ranked';
        }
        $defaultSort = $filter == 'noreviews' ? 'release_desc' : 'rating_desc';

        // Sorting
        $allowedSorts = ['title_asc', 'title_desc', 'rating_desc', 'rating_asc', 'release_desc', 'release_asc'];
        $sort = $request->get('sort', $defaultSort);
        if (!in_array($sort, $allowedSorts)) {
            $sort = $defaultSort;
        }

        // Pagination
        $page    = max((int) $request->get('page', 1), 1);
        $perPage = 36;

        $games = $this->repoCategory->listByCategoryMerged($categoryId, $page, $perPage, $filter, $sort, $consoleId);

        $bindings['Games']        = $games;
        $bindings['sort']         = $sort;
        $bindings['filter']       = $filter;
        $bindings['CanonicalUrl'] = route('browse.byCategory.list', ['category' => $category->link_title]);
        // A console/filter combination with no games is a valid view but an empty one. Serving it
        // as an indexable 200 is what Search Console reports as a soft 404, so keep it out of the
        // index while leaving it usable and crawlable.
        $bindings['MetaNoIndex']  = $games['total'] === 0;

        return view('public.browse.by-category.list', $bindings);
    }
}
