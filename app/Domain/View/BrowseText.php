<?php

namespace App\Domain\View;

/**
 * Wording for the public browse pages (category, tag, series and collection), kept in one place
 * so the titles and descriptions read the same way on every type.
 */
class BrowseText
{
    /**
     * "Adventure" becomes "Adventure games". Names that already end in "game" or "games" aren't
     * doubled up: "Card game" becomes "Card games", and "Mini games" stays as it is.
     */
    public static function gamesLabel(string $name): string
    {
        $name = trim($name);

        if (preg_match('/\bgames$/i', $name)) {
            return $name;
        }

        if (preg_match('/\bgame$/i', $name)) {
            return $name.'s';
        }

        return $name.' games';
    }

    /**
     * The meta description for a list page. Escaped here because the layout writes
     * MetaDescription out raw, and names can contain characters such as "&".
     */
    public static function listMetaDescription(string $name): string
    {
        return e('List of Switch '.self::gamesLabel($name).', ranked by review score.');
    }
}
