<?php

declare(strict_types=1);

namespace Yatmo\YatmoMap\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yatmo\YatmoMap\Rendering\IframeUrl;
use Yatmo\YatmoMap\Rendering\PoisRenderer;
use Yatmo\YatmoMap\Rendering\TextRenderer;

/** Pure PHP: the renderers and the iframe parameters, no TYPO3 needed. */
final class RenderingTest extends TestCase
{
    private const TEXT = ['Paragraphs' => [
        ['IconId' => 'shopping', 'Title' => ['FR' => 'Commerces', 'EN' => 'Shops'], 'TitleBis' => ['FR' => 'Commerces près de la Rue de la Loi'], 'TitleTer' => ['FR' => 'Commerces à Bruxelles'],
            'Sentences' => [['FR' => 'Un [STRONG]Carrefour[/STRONG] à 3 minutes.', 'EN' => 'A [STRONG]Carrefour[/STRONG] 3 minutes away.']], 'List' => []],
        ['IconId' => 'education', 'Title' => ['FR' => 'Écoles', 'EN' => 'Schools'], 'TitleTer' => ['FR' => 'Écoles à Bruxelles'], 'Sentences' => [['FR' => 'Deux écoles <b>& plus</b>.']], 'List' => [['FR' => 'Athénée']]],
        ['IconId' => 'cities', 'Title' => ['FR' => 'Villes'], 'Sentences' => [], 'List' => []],
    ]];
    private const SUMMARY = ['AvailableCategoriesAroundPosition' => [
        ['ct' => 1, 'l' => 'Education', 'sc' => [['st' => 4, 'l' => 'Nurseries', 'lb' => 'Nursery', 'd' => [['n' => 'Little Bears', 'la' => 50.84, 'lo' => 4.36, 'td' => [['hti' => true, 'tm' => 2, 'ptdsl' => '300 m', 'ttsl' => "4'"]]]]]]],
        ['ct' => 2, 'l' => 'Transport', 'sc' => [['st' => 20, 'l' => 'Airports', 'lb' => 'Airport', 'd' => [['n' => 'Brussels Airport', 'la' => 50.9, 'lo' => 4.48, 'td' => [['hti' => false, 'tm' => 2], ['hti' => true, 'tm' => 1, 'ptdsl' => '12 km', 'ttsl' => '14 min']]]]]]],
        ['ct' => 3, 'l' => 'Shopping', 'sc' => [['st' => 9, 'l' => 'Supermarkets', 'lb' => 'Supermarket', 'd' => [['n' => 'Carrefour', 'la' => 50.84, 'lo' => 4.36, 'td' => []], ['n' => 'Delhaize', 'la' => 50.84, 'lo' => 4.36, 'td' => []]]]]],
    ]];

    public function testTextHtml(): void
    {
        self::assertSame(
            '<div class="yatmo-text"><h3>Commerces près de la Rue de la Loi</h3><p>Un <strong>Carrefour</strong> à 3 minutes.</p><h3>Écoles à Bruxelles</h3><p>Deux écoles &lt;b&gt;&amp; plus&lt;/b&gt;.</p><ul><li>Athénée</li></ul></div>',
            TextRenderer::html(self::TEXT, 'FR')
        );
        self::assertSame('<div class="yatmo-text mine"><h2>Écoles à Bruxelles</h2><p>Deux écoles &lt;b&gt;&amp; plus&lt;/b&gt;.</p><ul><li>Athénée</li></ul></div>', TextRenderer::html(self::TEXT, 'fr', ['education'], 'h2', 'city', 'mine'));
        self::assertSame('<div class="yatmo-text"><h3>Commerces</h3><p>Un <strong>Carrefour</strong> à 3 minutes.</p></div>', TextRenderer::html(self::TEXT, 'FR', ['shopping'], 'h3', 'generic'));
        self::assertStringContainsString('<h3>Shops</h3><p>A <strong>Carrefour</strong> 3 minutes away.</p>', TextRenderer::html(self::TEXT, 'EN'));
        self::assertSame('', TextRenderer::html(self::TEXT, 'FR', ['tourism']));
        self::assertSame('', TextRenderer::html([], 'FR'));
    }

    public function testPoisHtml(): void
    {
        self::assertSame('<div class="yatmo-pois"><div class="yatmo-pois-group"><h4>Supermarkets</h4><ul><li>Carrefour</li><li>Delhaize</li></ul></div></div>', PoisRenderer::html(self::SUMMARY, ['shopping'], 'walking', 2, 'h4'));
        $walk = PoisRenderer::html(self::SUMMARY, ['education', 'transport']);
        self::assertStringContainsString("<h3>Nursery</h3><ul><li>Little Bears (300 m, 4&#039;)</li></ul>", $walk);
        self::assertStringContainsString('<li>Brussels Airport (12 km, 14 min)</li>', $walk, 'falls back to the first computed mode');
        self::assertSame('', PoisRenderer::html([]));
    }

    public function testIframeParams(): void
    {
        $settings = ['licenseKey' => 'key123', 'country' => 'BE', 'language' => 'FR', 'mode' => 'overlay', 'zoom' => '15', 'mapStyle' => '1', 'accentColor' => '#428BFF', 'marker' => 'pin', 'isochrone' => 'left', 'routeFrom' => 'off'];
        $params = IframeUrl::params(50.8461, 4.3664, $settings);
        self::assertSame(['licenseKey' => 'key123', 'country' => 'BE', 'language' => 'FR', 'latitude' => '50.8461000', 'longitude' => '4.3664000', 'mode' => 'overlay', 'zoom' => '15', 'mapStyle' => '1', 'accentColor' => '#428BFF', 'marker' => 'pin', 'isochrone' => 'left'], $params);
        $params = IframeUrl::params(50.8461, 4.3664, $settings, ['mode' => 'map-top', 'zoom' => 99, 'marker' => 'circle', 'circleRadius' => 10, 'rounded' => 8, 'isochrone' => 'off', 'routeFrom' => 'popup', 'accentColor' => 'red', 'language' => 'nl']);
        self::assertSame('map-top', $params['mode']);
        self::assertSame('20', $params['zoom']);
        self::assertSame('50', $params['circleRadiusInMeters']);
        self::assertSame('8px', $params['rounded']);
        self::assertArrayNotHasKey('isochrone', $params, '"off" in the template beats the setting');
        self::assertSame('popup', $params['routeFrom']);
        self::assertSame('#428BFF', $params['accentColor']);
        self::assertSame('NL', $params['language']);
        $html = IframeUrl::html(IframeUrl::url($params), '400', 'Map', 'mine');
        self::assertStringContainsString('class="yatmo-map mine"', $html);
        self::assertStringContainsString('height:400px', $html);
        self::assertStringContainsString('src="https://map.yatmo.com/plugin.html?licenseKey=key123&amp;country=BE&amp;language=NL&amp;latitude=50.8461000', $html);
    }
}
