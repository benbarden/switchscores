<?php

namespace App\Domain\BuyersGuide;

use Carbon\Carbon;

/**
 * The buyer's guide "Updated ..." date: when config/buyers-guide.php last changed.
 *
 * Every part of the guide (deals, hardware, picks) is in that file, and a deploy's git pull only
 * rewrites a file that changed, so its modified time is when the last change went live. Typing
 * the date by hand meant it went stale when the guide changed and nobody remembered.
 *
 * Any edit counts, a comment included. A fresh clone sets the date to the clone time.
 */
class UpdatedDate
{
    public function __construct(private ?string $path = null)
    {
    }

    public function get(): ?Carbon
    {
        $path = $this->path ?? config_path('buyers-guide.php');

        $modified = @filemtime($path);
        if ($modified === false) {
            return null;
        }

        return Carbon::createFromTimestamp($modified, config('app.timezone'));
    }
}
