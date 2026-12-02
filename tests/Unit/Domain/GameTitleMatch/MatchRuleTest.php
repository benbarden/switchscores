<?php

namespace Tests\Unit\Domain\GameTitleMatch;

use Tests\TestCase;

use App\Domain\GameTitleMatch\MatchRule;

class MatchRuleTest extends TestCase
{
    public function testSimple()
    {
        $pattern = "(.*)";
        $index = 0;
        $matchRule = new MatchRule($pattern, $index);

        $expected = "/^(.*)$/";
        $actual = $matchRule->getPattern();

        $this->assertEquals($expected, $actual);
    }

    public function testNLifePattern()
    {
        $pattern = "Review: (.*) - (.*)";
        $index = 1;
        $matchRule = new MatchRule($pattern, $index);

        $expected = "/^Review: (.*) - (.*)$/";
        $actual = $matchRule->getPattern();

        $this->assertEquals($expected, $actual);
    }

    public function testExactMatch()
    {
        $pattern = "(.*)";
        $index = 0;
        $matchRule = new MatchRule($pattern, $index);

        $feedTitle = "Super Mario Odyssey";
        $expected = ["Super Mario Odyssey"];
        $actual = $matchRule->generateMatch($feedTitle);

        $this->assertEquals($expected, $actual);
    }

    public function testRuleMatch()
    {
        $pattern = "(Mini )?Review: (.*) - (.*)";
        $index = 2;
        $matchRule = new MatchRule($pattern, $index);

        $feedTitle = "Review: Super Mario Odyssey - The best Mario game in years";
        $expected = ["Super Mario Odyssey"];
        $actual = $matchRule->generateMatch($feedTitle);

        $this->assertEquals($expected, $actual);
    }

    public function testGetParsedTitle()
    {
        $pattern = "(Mini )?Review: (.*) - (.*)";
        $index = 2;
        $matchRule = new MatchRule($pattern, $index);

        $feedTitle = "Review: Super Mario Odyssey - The best Mario game in years";
        $matchRule->generateMatch($feedTitle);

        $expected = "Super Mario Odyssey";
        $actual = $matchRule->getParsedTitle();

        $this->assertEquals($expected, $actual);
    }

    public function testCurlyQuotes()
    {
        //$pattern = "Review: (.*) - (.*)";
        //$index = 1;
        $pattern = "(Mini )?Review: (.*) - (.*)";
        $index = 2;
        $matchRule = new MatchRule($pattern, $index);

        $feedTitle = "Review: Y’s Origin - Ys-y does it";
        $expected = ["Y’s Origin", "Y's Origin"];
        $actual = $matchRule->generateMatch($feedTitle);

        $this->assertEquals($expected, $actual);
    }

    public function testMiniReviewCloudGardens()
    {
        $feedTitle = "Mini Review: Cloud Gardens - A Low-Key, Rich, And Satisfyingly 'Chill' Game";

        $pattern = "(Mini )?Review: (.*) - (.*)";
        $index = 2;
        $matchRule = new MatchRule($pattern, $index);

        $expected = ["Cloud Gardens"];
        $actual = $matchRule->generateMatch($feedTitle);

        $this->assertEquals($expected, $actual);
    }

    public function testPatternAlreadyWrappedIsLeftAlone()
    {
        $matchRule = new MatchRule("/^Review: (.*) - (.*)$/", 1);

        $this->assertEquals("/^Review: (.*) - (.*)$/", $matchRule->getPattern());
    }

    /**
     * Partners' rules against real feed titles. Moved from the old TitleMatch class's tests when
     * its last caller moved onto this class.
     */
    public static function partnerRules(): array
    {
        // The old test left this one unwrapped, with no "$/" at the end; MatchRule wraps every
        // pattern in /^...$/, so it needs the trailing (.*)
        $switchWatch = "(.*?) ((Nintendo Switch Review)|(Switch Review)|(Review)|(Review &#8211;))(.*)";

        return [
            'Nintendo Life' => ['Review: Mages of Mystralia - A Colourful Spellcasting Adventure That Just Falls Short', "/^Review: (.*) - (.*)$/", 1, 'Mages of Mystralia'],
            'Cubed' => ['BlazBlue: Central Fiction Special Edition (Nintendo Switch)', "/^(.*) \(Nintendo Switch\)$/", 1, 'BlazBlue: Central Fiction Special Edition'],
            'Miketendo' => ['[Review] Unruly Heroes (Nintendo Switch)', "/^\[Review\] (.*) \(Nintendo Switch\)$/", 1, 'Unruly Heroes'],
            'Nindie Spotlight' => ['Review: Airheart - Tales of Broken Wings [Nintendo Switch eShop]', "/^Review: (.*) \[Nintendo Switch eShop\]$/", 1, 'Airheart - Tales of Broken Wings'],
            'Nintendo Insider' => ['Big Crown Showdown Review', "/^(.*) Review$/", 1, 'Big Crown Showdown'],
            'Pure Nintendo' => ['Review: Build a Bridge! (Nintendo Switch)', "/^Review: (.*) \(Nintendo Switch\)$/", 1, 'Build a Bridge!'],
            'Rapid Reviews UK' => ['Clock Simulator', "/^(.*)$/", 1, 'Clock Simulator'],
            'Switch Player' => ['Atelier Meruru: The Apprentice of Arland DX Review', "/^(.*) Review$/", 1, 'Atelier Meruru: The Apprentice of Arland DX'],
            'Switch Watch, Nintendo Switch Review' => ['Pikuniku Nintendo Switch Review', $switchWatch, 1, 'Pikuniku'],
            'Switch Watch, Switch Review' => ['Odium to the Core Switch Review', $switchWatch, 1, 'Odium to the Core'],
            'Switch Watch, Review' => ['Holy Potatoes! We&#8217;re In Space?! Review', $switchWatch, 1, 'Holy Potatoes! We&#8217;re In Space?!'],
            'Switch Watch, Review with dash' => ['Achtung! Cthulhu Tactics Review &#8211; WW2 XCOM on Switch?', $switchWatch, 1, 'Achtung! Cthulhu Tactics'],
            'The Switch Effect' => ['[Review] My Memory of Us &#8211; Nintendo Switch', "/^\[Review\] (.*) &#8211; Nintendo Switch$/", 1, 'My Memory of Us'],
            'Two Beard Gaming' => ['Fight of Gods &#8211; Nintendo Switch', "/^(.*) &#8211; Nintendo Switch$/", 1, 'Fight of Gods'],
            'Video Chums' => ['ACA NeoGeo: Twinkle Star Sprites Review', "/^(.*) Review$/", 1, 'ACA NeoGeo: Twinkle Star Sprites'],
            'Nintendad, entity dash' => ['[Review] Travis Strikes Again &#8211; Nintendo Switch', "/^\[Review\] (.*) (&#8211;|–) Nintendo Switch$/", 1, 'Travis Strikes Again'],
            'Nintendad, en dash' => ['[Review] The Raven Remastered – Nintendo Switch', "/^\[Review\] (.*) (&#8211;|–) Nintendo Switch$/", 1, 'The Raven Remastered'],
            'JPS Switchmania' => ['Game Review #312: Selma and the Wisp (Nintendo Switch)', "/^Game Review #(.*): (.*) \(Nintendo Switch\)$/", 2, 'Selma and the Wisp'],
            'KeenGamer' => ['Redout: Space Assault Review: Prepare for Launch (Switch)', "/^(.*) Review: (.*) \(Switch\)$/", 1, 'Redout: Space Assault'],
        ];
    }

    /**
     * @dataProvider partnerRules
     */
    public function testPartnerRule(string $feedTitle, string $pattern, int $index, string $expected)
    {
        $matchRule = new MatchRule($pattern, $index);

        $this->assertNotNull($matchRule->generateMatch($feedTitle));
        $this->assertSame($expected, $matchRule->getParsedTitle());
    }

    public function testNoMatchGivesNull()
    {
        $matchRule = new MatchRule("/^Review: (.*)$/", 1);

        $this->assertNull($matchRule->generateMatch('Big Crown Showdown'));
        $this->assertNull($matchRule->getParsedTitle());
    }
}
