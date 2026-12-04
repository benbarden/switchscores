<?php

use Illuminate\Support\Facades\Route;

// *************** Staff: REVIEWS *************** //
Route::group(['middleware' => ['auth.staff', 'check.user.role:'. \App\Models\UserRole::ROLE_REVIEWS_MANAGER]], function() {

    Route::get('/staff/reviews/dashboard', 'Staff\Reviews\DashboardController@show')->name('staff.reviews.dashboard');

    // Review sites
    Route::get('/staff/reviews/review-sites', 'Staff\Reviews\ReviewSiteController@index')->name('staff.reviews.reviewSites.index');
    Route::match(['get', 'post'], '/staff/reviews/review-sites/add', 'Staff\Reviews\ReviewSiteController@add')->name('staff.reviews.reviewSites.add');
    Route::match(['get', 'post'], '/staff/reviews/review-sites/edit/{reviewSite}', 'Staff\Reviews\ReviewSiteController@edit')->name('staff.reviews.reviewSites.edit');
    Route::get('/staff/reviews/review-sites/{siteId}/stats', 'Staff\Reviews\ReviewSiteStatsController@site')->name('staff.reviews.reviewSites.stats');

    // Review site stats (moved from the retired Stats section, #20)
    Route::get('/staff/reviews/review-site-stats', 'Staff\Reviews\ReviewSiteStatsController@index')->name('staff.reviews.reviewSiteStats');

    // Feed links
    Route::get('/staff/reviews/feed-links', 'Staff\Reviews\FeedLinksController@index')->name('staff.reviews.feedLinks.index');
    Route::match(['get', 'post'], '/staff/reviews/feed-links/add', 'Staff\Reviews\FeedLinksController@add')->name('staff.reviews.feedLinks.add');
    Route::match(['get', 'post'], '/staff/reviews/feed-links/edit/{linkId}', 'Staff\Reviews\FeedLinksController@edit')->name('staff.reviews.feedLinks.edit');
    Route::get('/staff/reviews/feed-links/runs/{linkId}', 'Staff\Reviews\FeedLinksController@runs')->name('staff.reviews.feedLinks.runs');
    Route::get('/staff/reviews/feed-links/probe', 'Staff\Reviews\FeedLinkProbeController@show')->name('staff.reviews.feedLinks.probe');
    Route::post('/staff/reviews/feed-links/probe/run', 'Staff\Reviews\FeedLinkProbeController@run')->name('staff.reviews.feedLinks.probe.run');
    Route::post('/staff/reviews/feed-links/probe/create', 'Staff\Reviews\FeedLinkProbeController@create')->name('staff.reviews.feedLinks.probe.create');
    Route::get('/staff/reviews/feed-links/test-title-rule/{linkId}', 'Staff\Reviews\FeedLinkTitleRuleController@show')->name('staff.reviews.feedLinks.testTitleRule');
    Route::post('/staff/reviews/feed-links/test-title-rule/{linkId}/preview', 'Staff\Reviews\FeedLinkTitleRuleController@preview')->name('staff.reviews.feedLinks.testTitleRule.preview');
    Route::post('/staff/reviews/feed-links/test-title-rule/{linkId}/save', 'Staff\Reviews\FeedLinkTitleRuleController@save')->name('staff.reviews.feedLinks.testTitleRule.save');

    // Review links
    Route::match(['get', 'post'], '/staff/reviews/link/add', 'Staff\Reviews\ReviewLinkController@add')->name('staff.reviews.link.add');
    Route::match(['get', 'post'], '/staff/reviews/link/edit/{linkId}', 'Staff\Reviews\ReviewLinkController@edit')->name('staff.reviews.link.edit');
    Route::match(['get', 'post'], '/staff/reviews/link/delete/{linkId}', 'Staff\Reviews\ReviewLinkController@delete')->name('staff.reviews.link.delete');
    Route::match(['get', 'post'], '/staff/reviews/link/import', 'Staff\Reviews\ReviewLinkController@import')->name('staff.reviews.link.import');
    Route::get('/staff/reviews/link/{report?}', 'Staff\Reviews\ReviewLinkController@showList')->name('staff.reviews.link.list');

    // Quick reviews
    Route::post('/staff/reviews/quick-reviews/approve/{reviewId}', 'Staff\Reviews\QuickReviewController@approve')->name('staff.reviews.quick-reviews.approve');
    Route::post('/staff/reviews/quick-reviews/reject/{reviewId}', 'Staff\Reviews\QuickReviewController@reject')->name('staff.reviews.quick-reviews.reject');
    Route::match(['get', 'post'], '/staff/reviews/quick-reviews/delete/{reviewId}', 'Staff\Reviews\QuickReviewController@delete')->name('staff.reviews.quick-reviews.delete');
    Route::get('/staff/reviews/quick-reviews/{report?}', 'Staff\Reviews\QuickReviewController@showList')->name('staff.reviews.quick-reviews.list');

    // Review drafts
    Route::get('/staff/reviews/review-drafts/pending', 'Staff\Reviews\ReviewDraftsController@showPending')->name('staff.reviews.review-drafts.showPending');
    Route::get('/staff/reviews/review-drafts/held', 'Staff\Reviews\ReviewDraftsController@showHeld')->name('staff.reviews.review-drafts.showHeld');
    Route::post('/staff/reviews/review-drafts/{itemId}/hold', 'Staff\Reviews\ReviewDraftsController@hold')->name('staff.reviews.review-drafts.hold');
    Route::post('/staff/reviews/review-drafts/{itemId}/release', 'Staff\Reviews\ReviewDraftsController@release')->name('staff.reviews.review-drafts.release');
    Route::get('/staff/reviews/review-drafts/by-process-status/{status}', 'Staff\Reviews\ReviewDraftsController@byProcessStatus')->name('staff.reviews.review-drafts.by-process-status');
    Route::match(['get', 'post'], '/staff/reviews/review-drafts/edit/{itemId}', 'Staff\Reviews\ReviewDraftsController@edit')->name('staff.reviews.review-drafts.edit');

    // Review campaigns
    Route::get('/staff/reviews/campaigns', 'Staff\Reviews\CampaignsController@show')->name('staff.reviews.campaigns');
    Route::match(['get', 'post'], '/staff/reviews/campaigns/add', 'Staff\Reviews\CampaignsController@add')->name('staff.reviews.campaigns.add');
    Route::match(['get', 'post'], '/staff/reviews/campaigns/edit/{campaignId}', 'Staff\Reviews\CampaignsController@edit')->name('staff.reviews.campaigns.edit');
    Route::match(['get', 'post'], '/staff/reviews/campaigns/edit-games/{campaignId}', 'Staff\Reviews\CampaignsController@editGames')->name('staff.reviews.campaigns.editGames');

    // Steam links
    Route::get('/staff/reviews/steam-links', 'Staff\Reviews\SteamLinksController@index')->name('staff.reviews.steam-links.index');
    Route::post('/staff/reviews/steam-links/{gameId}/link', 'Staff\Reviews\SteamLinksController@link')->name('staff.reviews.steam-links.link');
    Route::post('/staff/reviews/steam-links/{gameId}/not-on-steam', 'Staff\Reviews\SteamLinksController@notOnSteam')->name('staff.reviews.steam-links.notOnSteam');
    Route::post('/staff/reviews/steam-links/{gameId}/reset', 'Staff\Reviews\SteamLinksController@reset')->name('staff.reviews.steam-links.reset');

    // Unranked lists
    Route::get('/staff/reviews/unranked/review-count', 'Staff\Reviews\UnrankedController@reviewCountLanding')->name('staff.reviews.unranked.review-count-landing');
    Route::get('/staff/reviews/unranked/review-count/{reviewCount}/list', 'Staff\Reviews\UnrankedController@reviewCountList')->name('staff.reviews.unranked.review-count-list');
    Route::get('/staff/reviews/unranked/release-year', 'Staff\Reviews\UnrankedController@releaseYearLanding')->name('staff.reviews.unranked.release-year-landing');
    Route::get('/staff/reviews/unranked/release-year/{releaseYear}/list', 'Staff\Reviews\UnrankedController@releaseYearList')->name('staff.reviews.unranked.release-year-list');

});
