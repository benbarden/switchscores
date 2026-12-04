<?php

namespace App\Domain\ReviewDraft\Repository;

use App\Models\ReviewDraft;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Pending review drafts, split into the ones still to look at and the ones staff have checked and
 * put aside (held), usually because the game isn't in the database yet.
 *
 * Both have no process status. Holding is only a marker on top of that, so the nightly parse and
 * convert commands treat held drafts like any other pending one: once the game is added, the draft
 * matches, becomes a review and leaves the held list on its own.
 */
class HoldingRepository
{
    private function unprocessed(): Builder
    {
        return ReviewDraft::whereNull('process_status');
    }

    public function getPending(): Collection
    {
        return $this->unprocessed()->whereNull('held_at')->orderBy('id', 'asc')->get();
    }

    public function getHeld(): Collection
    {
        return $this->unprocessed()->whereNotNull('held_at')->orderBy('id', 'asc')->get();
    }

    public function countPending(): int
    {
        return $this->unprocessed()->whereNull('held_at')->count();
    }

    public function countHeld(): int
    {
        return $this->unprocessed()->whereNotNull('held_at')->count();
    }

    public function hold(ReviewDraft $reviewDraft): void
    {
        $reviewDraft->held_at = now();
        $reviewDraft->save();
    }

    public function release(ReviewDraft $reviewDraft): void
    {
        $reviewDraft->held_at = null;
        $reviewDraft->save();
    }
}
