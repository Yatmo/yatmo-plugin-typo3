<?php

declare(strict_types=1);

namespace Yatmo\YatmoMap\ViewHelpers;

use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;
use Yatmo\YatmoMap\Service\YatmoService;

/** Shared arguments: the location of the property as coordinates or as an address. Output is HTML, not escaped. */
abstract class AbstractYatmoViewHelper extends AbstractViewHelper
{
    protected $escapeOutput = false;

    public function __construct(protected readonly YatmoService $yatmo)
    {
    }

    public function initializeArguments(): void
    {
        $this->registerArgument('latitude', 'float', 'Latitude of the property');
        $this->registerArgument('longitude', 'float', 'Longitude of the property');
        $this->registerArgument('address', 'string', 'Address of the property, located by Yatmo in the country when there are no coordinates');
        $this->registerArgument('country', 'string', 'Country code, default the extension setting');
        $this->registerArgument('language', 'string', 'Language code, default the setting, then the site language');
        $this->registerArgument('class', 'string', 'Extra CSS class', false, '');
    }

    /** @return array{0: float, 1: float}|null */
    protected function location(): ?array
    {
        $lat = $this->arguments['latitude'] ?? null;
        $lng = $this->arguments['longitude'] ?? null;
        if (is_numeric($lat) && is_numeric($lng)) {
            return [(float) $lat, (float) $lng];
        }
        $found = $this->yatmo->geocode((string) ($this->arguments['address'] ?? ''), $this->arguments['country'] ?? null);

        return $found ? [$found['lat'], $found['lng']] : null;
    }
}
