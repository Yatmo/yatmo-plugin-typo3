<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Yatmo neighbourhood map',
    'description' => 'Real estate map, points of interest with travel times and an indexable neighbourhood text on property pages, from Yatmo: Fluid ViewHelpers yatmo:map, yatmo:pois and yatmo:text, settings for the key and defaults, caching.',
    'category' => 'fe',
    'author' => 'Yatmo',
    'author_email' => 'support@yatmo.com',
    'author_company' => 'Yatmo',
    'state' => 'stable',
    'version' => '1.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '12.4.0-14.99.99',
            'fluid' => '12.4.0-14.99.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
