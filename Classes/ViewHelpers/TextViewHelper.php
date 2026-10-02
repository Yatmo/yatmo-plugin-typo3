<?php

declare(strict_types=1);

namespace Yatmo\YatmoMap\ViewHelpers;

/**
 * The neighbourhood text of a property, rendered on the server (indexable) and cached:
 *   <yatmo:text latitude="{property.latitude}" longitude="{property.longitude}" titles="city" paragraphs="education,shopping" />
 */
final class TextViewHelper extends AbstractYatmoViewHelper
{
    public function initializeArguments(): void
    {
        parent::initializeArguments();
        $this->registerArgument('paragraphs', 'string', 'Comma-separated among education, shopping, publictransports, transports, tourism, cities; empty = all', false, '');
        $this->registerArgument('heading', 'string', 'Heading tag, h2 to h6; default the setting');
        $this->registerArgument('titles', 'string', 'street-city (default), city (discreet listing) or generic');
    }

    public function render(): string
    {
        $location = $this->location();
        if ($location === null) {
            return '';
        }
        $paragraphs = array_filter(array_map('trim', explode(',', (string) $this->arguments['paragraphs'])));

        return $this->yatmo->text($location[0], $location[1], $paragraphs, $this->arguments['heading'] ?? null, $this->arguments['titles'] ?? null, $this->arguments['language'] ?? null, (string) $this->arguments['class']);
    }
}
