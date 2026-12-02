<?php

namespace App\Http\Controllers\PublicSite;

use Illuminate\Routing\Controller as Controller;

use App\Domain\View\Breadcrumbs\PublicBreadcrumbs;
use App\Domain\View\PageBuilders\PublicPageBuilder;

use App\Domain\Game\DbQueries as GameDbQueries;

use App\Models\Console;

class AboutController extends Controller
{
    public function __construct(
        private PublicPageBuilder $pageBuilder,
        private GameDbQueries $dbGame,
    )
    {
    }

    public function landing()
    {
        $pageTitle = 'About Switch Scores';
        $topTitleOverride = 'About';
        $bindings = $this->pageBuilder->build($pageTitle, PublicBreadcrumbs::topLevel($pageTitle), topTitleOverride: $topTitleOverride)->bindings;

        // Stats by console
        $switch1Stats = $this->dbGame->siteStatsByConsole(Console::ID_SWITCH_1);
        $switch2Stats = $this->dbGame->siteStatsByConsole(Console::ID_SWITCH_2);
        $bindings['Switch1Stats'] = $switch1Stats[0];
        $bindings['Switch2Stats'] = $switch2Stats[0];

        return view('public.about.landing', $bindings);
    }

    public function changelog()
    {
        $pageTitle = 'Changelog';
        $bindings = $this->pageBuilder->build($pageTitle, PublicBreadcrumbs::topLevel($pageTitle))->bindings;

        return view('public.about.changelog', $bindings);
    }

    public function inviteRequestSuccess()
    {
        $pageTitle = 'Invite request successful';
        $bindings = $this->pageBuilder->build($pageTitle, PublicBreadcrumbs::topLevel($pageTitle))->bindings;

        return view('auth.invite-code-requested', $bindings);
    }

    public function inviteRequestFailure()
    {
        $pageTitle = 'Invite request failed';
        $bindings = $this->pageBuilder->build($pageTitle, PublicBreadcrumbs::topLevel($pageTitle))->bindings;

        return view('auth.invite-code-duplicate', $bindings);
    }
}
