<?php

defined('TYPO3') || die();

// A dedicated cache for the API answers: the neighbourhood text and the places of a position.
$GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['yatmo_map'] ??= [
    'frontend' => \TYPO3\CMS\Core\Cache\Frontend\VariableFrontend::class,
    'backend' => \TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend::class,
    'options' => ['defaultLifetime' => 2592000],
    'groups' => ['pages'],
];

// Global Fluid namespace: <yatmo:map />, <yatmo:text />, <yatmo:pois /> work in every template without a declaration.
$GLOBALS['TYPO3_CONF_VARS']['SYS']['fluid']['namespaces']['yatmo'] = ['Yatmo\YatmoMap\ViewHelpers'];
