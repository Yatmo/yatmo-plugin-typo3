<?php

declare(strict_types=1);

namespace Yatmo\YatmoMap\Rendering;

/**
 * Renders the answer of /Summary/text (every language at once) as HTML: a heading and a paragraph per
 * paragraph, the [STRONG] markers turned into <strong>. Pure PHP, no TYPO3 dependency, unit tested.
 */
final class TextRenderer
{
    public const PARAGRAPHS = ['education', 'shopping', 'publictransports', 'transports', 'tourism', 'cities'];

    /**
     * @param array<string, mixed> $summary The API answer
     * @param string[] $paragraphs Icon ids to keep, empty = all
     */
    public static function html(array $summary, string $language, array $paragraphs = [], string $heading = 'h3', string $titles = 'street-city', string $class = ''): string
    {
        $wanted = array_values(array_filter(array_map(fn ($p) => strtolower(trim((string) $p)), $paragraphs)));
        $heading = in_array(strtolower($heading), ['h2', 'h3', 'h4', 'h5', 'h6'], true) ? strtolower($heading) : 'h3';
        $html = '';
        $shown = 0;
        foreach ((array) ($summary['Paragraphs'] ?? []) as $paragraph) {
            $iconId = strtolower((string) ($paragraph['IconId'] ?? ''));
            if ($iconId === '' || ($wanted !== [] && !in_array($iconId, $wanted, true))) {
                continue;
            }
            $lang = self::pickLanguage((array) ($paragraph['Title'] ?? []), strtoupper($language));
            if ($lang === '') {
                continue;
            }
            $titleKey = 'Title';
            if ($shown === 0 && $titles === 'street-city' && !empty($paragraph['TitleBis'][$lang])) {
                $titleKey = 'TitleBis';
            } elseif (($shown === 1 && $titles === 'street-city' || $shown === 0 && $titles === 'city') && !empty($paragraph['TitleTer'][$lang])) {
                $titleKey = 'TitleTer';
            }
            $sentences = [];
            foreach ((array) ($paragraph['Sentences'] ?? []) as $sentence) {
                if (is_array($sentence) && !empty($sentence[$lang])) {
                    $sentences[] = self::sentence((string) $sentence[$lang]);
                }
            }
            $items = [];
            foreach ((array) ($paragraph['List'] ?? []) as $item) {
                if (is_array($item) && !empty($item[$lang])) {
                    $items[] = '<li>' . self::sentence((string) $item[$lang]) . '</li>';
                }
            }
            if ($sentences === [] && $items === []) {
                continue;
            }
            $html .= sprintf('<%1$s>%2$s</%1$s>', $heading, self::escape((string) ($paragraph[$titleKey][$lang] ?? $paragraph['Title'][$lang] ?? '')));
            $html .= $sentences !== [] ? '<p>' . implode(' ', $sentences) . '</p>' : '';
            $html .= $items !== [] ? '<ul>' . implode('', $items) . '</ul>' : '';
            $shown++;
        }
        if ($html === '') {
            return '';
        }

        return '<div class="' . self::escape(trim('yatmo-text ' . $class)) . '">' . $html . '</div>';
    }

    /** Requested language when the text exists in it, else English, else the first one. */
    public static function pickLanguage(array $titles, string $language): string
    {
        if ($titles === []) {
            return '';
        }
        foreach ([$language, 'EN'] as $candidate) {
            if (!empty($titles[$candidate])) {
                return $candidate;
            }
        }

        return (string) array_key_first($titles);
    }

    /** Escapes a sentence and turns the [STRONG] markers of Yatmo into <strong>. */
    public static function sentence(string $sentence): string
    {
        return str_replace(['[STRONG]', '[/STRONG]'], ['<strong>', '</strong>'], self::escape(trim($sentence)));
    }

    public static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
