<?php

declare(strict_types=1);

namespace Yatmo\YatmoMap\ViewHelpers;

/**
 * The Yatmo map (iframe plugin) of a property:
 *   <yatmo:map latitude="{property.latitude}" longitude="{property.longitude}" marker="circle" isochrone="right" />
 * Every argument left out follows the extension settings. Reference: https://documentation.yatmo.com/plugins/iframe
 */
final class MapViewHelper extends AbstractYatmoViewHelper
{
    public function initializeArguments(): void
    {
        parent::initializeArguments();
        $this->registerArgument('mode', 'string', 'overlay, overlay-scores, map-top, map, summary, summary-tabs');
        $this->registerArgument('zoom', 'int', '7 to 20');
        $this->registerArgument('mapStyle', 'int', '1 to 7');
        $this->registerArgument('accentColor', 'string', 'Hex colour');
        $this->registerArgument('marker', 'string', 'pin or circle (discreet listing)');
        $this->registerArgument('circleRadius', 'int', 'Circle radius in metres, 50 to 2000');
        $this->registerArgument('rounded', 'int', 'Corner radius in pixels, 0 to 15');
        $this->registerArgument('isochrone', 'string', 'off, left or right');
        $this->registerArgument('routeFrom', 'string', 'off, left, right or popup');
        $this->registerArgument('userId', 'string', 'Stable anonymous id of a logged-in visitor, for the favourite addresses');
        $this->registerArgument('height', 'string', 'CSS height, a bare number is pixels');
        $this->registerArgument('title', 'string', 'Accessible title of the iframe');
    }

    public function render(): string
    {
        $location = $this->location();
        if ($location === null) {
            return '';
        }

        return $this->yatmo->map($location[0], $location[1], $this->arguments);
    }
}
