<?php

namespace Tests\Feature\Staff;

use App\Domain\ReviewDraft\Repository as ReviewDraftRepository;
use App\Domain\ReviewDraft\Repository\HoldingRepository;
use App\Domain\StaffDashboard\DbQueries as StaffDashboardDbQueries;
use App\Models\ReviewDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Review drafts: Pending and Held tabs. A held draft has been checked and put aside, but it keeps
 * no process status, so the nightly parse still picks it up.
 */
class ReviewDraftHoldingTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): User
    {
        return new User([
            'display_name' => 'Review Draft Holding Test',
            'email' => 'xx.review.draft.holding.'.uniqid().'@switchscores.com',
            'is_staff' => 1,
            'is_owner' => 1,
        ]);
    }

    private function makeDraft(array $fields = []): ReviewDraft
    {
        $draft = new ReviewDraft();
        $draft->source = ReviewDraft::SOURCE_MANUAL;
        $draft->item_url = 'https://example.com/zqx-holding-'.uniqid();
        $draft->item_title = 'Zqx Holding Test '.uniqid();
        $draft->item_date = now()->toDateString();
        foreach ($fields as $field => $value) {
            $draft->$field = $value;
        }
        $draft->save();

        return $draft->fresh();
    }

    public function testHoldMovesADraftToHeldAndReleaseMovesItBack()
    {
        $draft = $this->makeDraft();
        $pendingIds = fn() => app(HoldingRepository::class)->getPending()->pluck('id')->all();
        $heldIds = fn() => app(HoldingRepository::class)->getHeld()->pluck('id')->all();

        $this->assertContains($draft->id, $pendingIds());

        $this->actingAs($this->owner())
            ->post(route('staff.reviews.review-drafts.hold', ['itemId' => $draft->id]))
            ->assertRedirect(route('staff.reviews.review-drafts.showPending'));
        $this->assertNotNull($draft->fresh()->held_at);
        $this->assertNull($draft->fresh()->process_status);
        $this->assertNotContains($draft->id, $pendingIds());
        $this->assertContains($draft->id, $heldIds());

        $this->actingAs($this->owner())
            ->post(route('staff.reviews.review-drafts.release', ['itemId' => $draft->id]))
            ->assertRedirect(route('staff.reviews.review-drafts.showHeld'));
        $this->assertNull($draft->fresh()->held_at);
        $this->assertContains($draft->id, $pendingIds());
        $this->assertNotContains($draft->id, $heldIds());
    }

    public function testHeldDraftsAreStillUnprocessedForTheNightlyParse()
    {
        $held = $this->makeDraft(['held_at' => now()]);

        $this->assertContains($held->id, app(ReviewDraftRepository::class)->getUnprocessed()->pluck('id')->all());
    }

    public function testProcessedDraftsAreOnNeitherTab()
    {
        $done = $this->makeDraft(['held_at' => now(), 'process_status' => ReviewDraft::PROCESS_FAILURE_NOT_IN_DB]);

        $this->assertNotContains($done->id, app(HoldingRepository::class)->getPending()->pluck('id')->all());
        $this->assertNotContains($done->id, app(HoldingRepository::class)->getHeld()->pluck('id')->all());
    }

    public function testTabsShowTheirCounts()
    {
        $this->makeDraft();
        $held = $this->makeDraft(['held_at' => now()]);
        $repo = app(HoldingRepository::class);
        $pendingLabel = 'Pending ('.$repo->countPending().')';
        $heldLabel = 'Held ('.$repo->countHeld().')';

        $this->actingAs($this->owner())
            ->get(route('staff.reviews.review-drafts.showPending'))
            ->assertOk()
            ->assertSee($pendingLabel)
            ->assertSee($heldLabel)
            ->assertSee(route('staff.reviews.review-drafts.hold', ['itemId' => $this->makeDraftIdOnPage()]), false);

        $this->actingAs($this->owner())
            ->get(route('staff.reviews.review-drafts.showHeld'))
            ->assertOk()
            ->assertSee('Held since')
            ->assertSee($held->item_title)
            ->assertSee(route('staff.reviews.review-drafts.release', ['itemId' => $held->id]), false);
    }

    private function makeDraftIdOnPage(): int
    {
        return app(HoldingRepository::class)->getPending()->first()->id;
    }

    public function testCountsAndOldestWaitingLeaveOutHeldDrafts()
    {
        $repo = app(HoldingRepository::class);
        $pendingBefore = $repo->countPending();
        $heldBefore = $repo->countHeld();

        $this->makeDraft(['held_at' => now(), 'created_at' => '2000-01-01 00:00:00']);

        $this->assertSame($pendingBefore, $repo->countPending());
        $this->assertSame($heldBefore + 1, $repo->countHeld());

        // A long-held draft doesn't make the staff home tile look overdue
        $oldest = app(StaffDashboardDbQueries::class)->oldestUnprocessedReviewDraft();
        $this->assertTrue($oldest === null || $oldest->year > 2000);
    }

    public function testSavingAHeldDraftGoesBackToTheHeldTab()
    {
        $held = $this->makeDraft(['held_at' => now()]);

        $this->actingAs($this->owner())
            ->post(route('staff.reviews.review-drafts.edit', ['itemId' => $held->id]), [
                'game_id' => '', 'item_rating' => '', 'process_status' => '',
            ])
            ->assertRedirect(route('staff.reviews.review-drafts.showHeld'));
        $this->assertNull($held->fresh()->process_status);
        $this->assertContains($held->id, app(HoldingRepository::class)->getHeld()->pluck('id')->all());

        // Given a final status, it leaves Held, so the save goes back to Pending
        $this->actingAs($this->owner())
            ->post(route('staff.reviews.review-drafts.edit', ['itemId' => $held->id]), [
                'game_id' => '', 'item_rating' => '', 'process_status' => ReviewDraft::PROCESS_FAILURE_NOT_IN_DB,
            ])
            ->assertRedirect(route('staff.reviews.review-drafts.showPending'));
    }
}
