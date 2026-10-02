<?php

declare(strict_types=1);

namespace Yatmo\YatmoMap\Rendering;

/**
 * Renders the answer of /summary as headings and lists: the nearest places by sub-category with the
 * distance and travel time of one mode. Pure PHP, unit tested.
 */
final class PoisRenderer
{
    public const CATEGORIES = ['education' => 1, 'transport' => 2, 'shopping' => 3, 'tourism' => 7];
    public const MODES = ['driving' => 1, 'walking' => 2, 'bicycling' => 3, 'transit' => 4];

    /**
     * @param array<string, mixed> $summary The API answer
     * @param string[] $categories Among education, transport, shopping, tourism; empty = all
     */
    public static function html(array $summary, array $categories = [], string $mode = 'walking', int $limit = 1, string $heading = 'h3', string $class = ''): string
    {
        $types = array_values(array_filter(array_map(fn ($c) => self::CATEGORIES[strtolower(trim((string) $c))] ?? null, $categories)));
        $modeCode = self::MODES[strtolower($mode)] ?? 2;
        $heading = in_array(strtolower($heading), ['h2', 'h3', 'h4', 'h5', 'h6'], true) ? strtolower($heading) : 'h3';
        $limit = max(1, $limit);
        $e = [TextRenderer::class, 'escape'];
        $html = '';
        foreach ((array) ($summary['AvailableCategoriesAroundPosition'] ?? []) as $category) {
            if ($types !== [] && !in_array((int) ($category['ct'] ?? 0), $types, true)) {
                continue;
            }
            foreach ((array) ($category['sc'] ?? []) as $sub) {
                $places = array_slice((array) ($sub['d'] ?? []), 0, $limit);
                if ($places === []) {
                    continue;
                }
                $label = count($places) === 1 && !empty($sub['lb']) ? $sub['lb'] : ($sub['l'] ?? '');
                $items = '';
                foreach ($places as $place) {
                    $travel = self::travel((array) ($place['td'] ?? []), $modeCode);
                    $detail = $travel ? ' (' . implode(', ', array_filter([$travel['ptdsl'] ?? null, $travel['ttsl'] ?? null])) . ')' : '';
                    $items .= '<li>' . $e((string) ($place['n'] ?? '')) . $e($detail) . '</li>';
                }
                $html .= sprintf('<div class="yatmo-pois-group"><%1$s>%2$s</%1$s><ul>%3$s</ul></div>', $heading, $e((string) $label), $items);
            }
        }
        if ($html === '') {
            return '';
        }

        return '<div class="' . $e(trim('yatmo-pois ' . $class)) . '">' . $html . '</div>';
    }

    /** The travel data of a mode, else the first computed mode (an airport has no walking time). */
    private static function travel(array $travelData, int $modeCode): ?array
    {
        foreach ($travelData as $t) {
            if ((int) ($t['tm'] ?? 0) === $modeCode && !empty($t['hti'])) {
                return $t;
            }
        }
        foreach ($travelData as $t) {
            if (!empty($t['hti'])) {
                return $t;
            }
        }

        return null;
    }
}
