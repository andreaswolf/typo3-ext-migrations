<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Migrations',
    'description' => 'Doctrine migrations integration for TYPO3 CMS',
    'category' => 'service',
    'state' => 'alpha',
    'version' => '0.14.0',
    'author' => 'Kay Strobach',
    'author_email' => 'typo3@kay-strobach.de',
    'constraints' => [
        'depends' => [
            'php' => '8.2.0-8.6.99',
            'typo3' => '13.4.0-14.3.99',
        ],
        'conflicts' => [
        ],
        'suggests' => [
        ],
    ],
];
