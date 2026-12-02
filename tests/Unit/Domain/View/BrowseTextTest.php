<?php

namespace Tests\Unit\Domain\View;

use App\Domain\View\BrowseText;
use PHPUnit\Framework\TestCase;

/**
 * Wording for the browse pages: names that already end in "game" or "games" mustn't read as
 * "Card game games".
 */
class BrowseTextTest extends TestCase
{
    public static function names(): array
    {
        return [
            ['Adventure', 'Adventure games'],
            ['Card game', 'Card games'],
            ['Word game', 'Word games'],
            ['Mini games', 'Mini games'],
            ['Game creation', 'Game creation games'],
            ['Pixel Game Maker', 'Pixel Game Maker games'],
            ['Flight simulator', 'Flight simulator games'],
            ['Endgame', 'Endgame games'],
        ];
    }

    /**
     * @dataProvider names
     */
    public function testGamesLabel(string $name, string $expected)
    {
        $this->assertSame($expected, BrowseText::gamesLabel($name));
    }

    public function testListMetaDescription()
    {
        $this->assertSame(
            'List of Switch Card games, ranked by review score.',
            BrowseText::listMetaDescription('Card game')
        );
    }

    public function testListMetaDescriptionIsEscaped()
    {
        $this->assertSame(
            'List of Switch Asterix &amp; Obelix games, ranked by review score.',
            BrowseText::listMetaDescription('Asterix & Obelix')
        );
    }
}
