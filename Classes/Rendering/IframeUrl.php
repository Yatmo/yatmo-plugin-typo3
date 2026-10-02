<?php

declare(strict_types=1);

namespace Yatmo\YatmoMap\Rendering;

/** The URL and the HTML of the Yatmo iframe plugin, from the settings and the ViewHelper arguments. Pure PHP. */
final class IframeUrl
{
    public const URL = 'https://map.yatmo.com/plugin.html';
    public const MODES = ['overlay', 'overlay-scores', 'map-top', 'map', 'summary', 'summary-tabs'];

    /**
     * @param array<string, mixed> $settings Extension settings (licenseKey, country, language, mode, zoom, mapStyle, accentColor, marker, isochrone, routeFrom)
     * @param array<string, mixed> $arguments ViewHelper arguments overriding them
     * @return array<string, string>
     */
    public static function params(float $latitude, float $longitude, array $settings, array $arguments = []): array
    {
        $pick = fn (string $key, $default = '') => ($arguments[$key] ?? null) !== null && $arguments[$key] !== '' ? $arguments[$key] : ($settings[$key] ?? $default);
        $mode = strtolower((string) $pick('mode', 'overlay'));
        $params = [
            'licenseKey' => (string) $pick('key', $settings['licenseKey'] ?? ''),
            'country' => strtoupper((string) $pick('country', 'BE')),
            'language' => strtoupper((string) $pick('language', 'EN')),
            'latitude' => number_format($latitude, 7, '.', ''),
            'longitude' => number_format($longitude, 7, '.', ''),
            'mode' => in_array($mode, self::MODES, true) ? $mode : 'overlay',
            'zoom' => (string) max(7, min(20, (int) $pick('zoom', 15))),
            'mapStyle' => (string) max(1, min(7, (int) $pick('mapStyle', 1))),
            'accentColor' => preg_match('/^#[0-9a-f]{6}$/i', (string) $pick('accentColor', '#428BFF')) ? (string) $pick('accentColor', '#428BFF') : '#428BFF',
        ];
        $marker = strtolower((string) $pick('marker', 'pin'));
        $params['marker'] = $marker === 'circle' ? 'circle' : 'pin';
        if ($marker === 'circle') {
            $params['circleRadiusInMeters'] = (string) max(50, min(2000, (int) $pick('circleRadius', 500)));
        }
        $rounded = (int) $pick('rounded', 0);
        if ($rounded > 0) {
            $params['rounded'] = min(15, $rounded) . 'px';
        }
        foreach (['isochrone' => ['left', 'right'], 'routeFrom' => ['left', 'right', 'popup']] as $name => $allowed) {
            $value = strtolower((string) $pick($name, 'off'));
            if (in_array($value, $allowed, true)) {
                $params[$name] = $value;
            }
        }
        if (!empty($arguments['userId'])) {
            $params['userId'] = (string) $arguments['userId'];
        }

        return $params;
    }

    /** @param array<string, string> $params */
    public static function url(array $params): string
    {
        return self::URL . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public static function html(string $url, string $height, string $title, string $class = ''): string
    {
        $height = trim($height);
        $height = preg_match('/^\d+$/', $height) ? $height . 'px' : ($height ?: '560px');
        $e = [TextRenderer::class, 'escape'];

        return sprintf(
            '<iframe class="%s" src="%s" title="%s" loading="lazy" allow="fullscreen" style="display:block;width:100%%;height:%s;border:0"></iframe>',
            $e(trim('yatmo-map ' . $class)), $e($url), $e($title), $e($height)
        );
    }
}
