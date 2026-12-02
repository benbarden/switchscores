<?php

namespace Tests\Feature\PublicSite;

use Tests\TestCase;

/**
 * Routes that take a year, month or week only match numbers, so junk such as an injection
 * probe gets a 404 rather than reaching the controller (which used to answer with a 500).
 */
class YearRouteValidationTest extends TestCase
{
    public static function junkUrls(): array
    {
        return [
            'console year' => ['/c/switch-1/2025abc'],
            'console year, injection probe' => ["/c/switch-1/2025'%20OR%20EXTRACTVALUE(1,1)--%20-"],
            'console month' => ['/c/switch-1/2025/1x'],
            'console top rated by year' => ['/c/switch-1/top-rated/by-year/20x5'],
            'top rated by year redirect' => ['/top-rated/by-year/20x5'],
            'reviews by year redirect' => ['/reviews/20x5'],
            'database updates week' => ['/news/database-updates/2025/x1'],
            'database updates year' => ['/news/database-updates/20x5/1'],
        ];
    }

    /**
     * @dataProvider junkUrls
     */
    public function testNonNumericGives404(string $url)
    {
        $this->get($url)->assertStatus(404);
    }

    public function testRealYearStillWorks()
    {
        $this->get('/c/switch-1/2025')->assertStatus(200);
        $this->get('/c/switch-1/2025/11')->assertStatus(200);
    }

    public function testRedirectsStillRedirect()
    {
        $this->get('/top-rated/by-year/2025')->assertRedirect('/c/switch-1/top-rated/by-year/2025');
        $this->get('/reviews/2025')->assertRedirect('/c/switch-1/2025');
    }
}
