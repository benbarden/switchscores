<?php

namespace Tests\Page\Staff;

use App\Models\User;
use Tests\TestCase;

/**
 * Staff dashboards and stats pages that read game counts, the data source differences and the
 * data quality dashboard. They load as the owner so every page is allowed; a missing class or
 * binding behind any of them shows up here as a failure.
 */
class AsOwnerDashboardsTest extends TestCase
{
    private User $userOwner;

    public function setUp(): void
    {
        parent::setUp();

        $this->userOwner = new User([
            'display_name' => 'Olive the Owner',
            'email' => 'xx.tester.owner.dashboards@switchscores.com',
            'is_owner' => '1',
        ]);
    }

    public function tearDown(): void
    {
        User::where('email', $this->userOwner->email)->delete();
        unset($this->userOwner);
        parent::tearDown();
    }

    private function doPageTest($url)
    {
        $this->be($this->userOwner);
        $response = $this->get($url);
        $response->assertStatus(200);
    }

    public function testDashboards()
    {
        $this->doPageTest('/staff');
        $this->doPageTest('/staff/games/stats');
        $this->doPageTest('/staff/games/images');
        $this->doPageTest('/staff/categorisation/dashboard');
        $this->doPageTest('/staff/reviews/dashboard');
        $this->doPageTest('/staff/reviews/review-site-stats');
        $this->doPageTest('/staff/data-quality/dashboard');
    }

    public function testDataSourceDifferences()
    {
        $this->doPageTest('/staff/data-sources/dashboard');
        $this->doPageTest('/staff/data-sources/differences/nintendo-co-uk/eu-release-date');
        $this->doPageTest('/staff/data-sources/differences/nintendo-co-uk/price');
        $this->doPageTest('/staff/data-sources/differences/nintendo-co-uk/players');
        $this->doPageTest('/staff/data-sources/differences/nintendo-co-uk/publishers');
    }

    public function testRetiredDataQualityPagesAreGone()
    {
        $this->be($this->userOwner);
        $this->get('/staff/data-quality/duplicate-reviews')->assertStatus(404);
        $this->get('/staff/data-quality/category/dashboard')->assertStatus(404);
    }
}
