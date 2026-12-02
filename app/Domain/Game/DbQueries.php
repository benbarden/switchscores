<?php

namespace App\Domain\Game;

use App\Enums\GameStatus;
use Illuminate\Support\Facades\DB;

class DbQueries
{
    public function getAll()
    {
        return DB::table('games')->select('games.*')->orderBy('games.title', 'asc')->get();
    }

    /**
     * Total, ranked, released and low quality counts for one console, in a single pass.
     */
    public function siteStatsByConsole($consoleId)
    {
        return DB::select("
            SELECT SUM(if(eu_is_released and game_status = ?, 1, 0)) as total_count,
            SUM(if(game_rank is not null and game_status = ?, 1, 0)) as ranked_count,
            SUM(if(eu_is_released = 1 and game_status = ?, 1, 0)) as released_count,
            SUM(if(is_low_quality = 1 and game_status = ?, 1, 0)) as low_quality_count
            from games
            where console_id = ?
        ", [GameStatus::ACTIVE->value, GameStatus::ACTIVE->value, GameStatus::ACTIVE->value, GameStatus::ACTIVE->value, $consoleId]);
    }

    public function getFormatDigital()
    {
        return DB::select("
            SELECT format_digital AS format_desc, count(*) AS count
            FROM games
            GROUP BY format_digital
            ORDER BY format_digital
        ");
    }

    public function getFormatPhysical()
    {
        return DB::select("
            SELECT format_physical AS format_desc, count(*) AS count
            FROM games
            GROUP BY format_physical
            ORDER BY format_physical
        ");
    }

    public function getFormatDLC()
    {
        return DB::select("
            SELECT format_dlc AS format_desc, count(*) AS count
            FROM games
            GROUP BY format_dlc
            ORDER BY format_dlc
        ");
    }

    public function getFormatDemo()
    {
        return DB::select("
            SELECT format_demo AS format_desc, count(*) AS count
            FROM games
            GROUP BY format_demo
            ORDER BY format_demo
        ");
    }
}
