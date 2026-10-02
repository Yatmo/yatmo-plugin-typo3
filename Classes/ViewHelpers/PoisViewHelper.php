<?php

declare(strict_types=1);

namespace Yatmo\YatmoMap\ViewHelpers;

/**
 * The nearest places by category with travel times, as headings and lists styled by your CSS:
 *   <yatmo:pois latitude="{property.latitude}" longitude="{property.longitude}" categories="education,transport,shopping" mode="walking" />
 */
final class PoisViewHelper extends AbstractYatmoViewHelper
{
    public function initializeArguments(): void
    {
        parent::initializeArguments();
        $this->registerArgument('categories', 'string', 'Comma-separated among education, transport, shopping, tourism; empty = all', false, '');
        $this->registerArgument('mode', 'string', 'Travel time shown: walking, bicycling, driving, transit', false, 'walking');
        $this->registerArgument('limit', 'int', 'Places per sub-category', false, 1);
        $this->registerArgument('heading', 'string', 'Heading tag of each group', false, 'h3');
    }

    public function render(): string
    {
        $location = $this->location();
        if ($location === null) {
            return '';
        }
        $categories = array_filter(array_map('trim', explode(',', (string) $this->arguments['categories'])));

        return $this->yatmo->pois($location[0], $location[1], $categories, (string) $this->arguments['mode'], (int) $this->arguments['limit'], (string) $this->arguments['heading'], $this->arguments['language'] ?? null, (string) $this->arguments['class']);
    }
}
