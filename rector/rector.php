<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/../*.php',
        __DIR__ . '/../Classes/',
        __DIR__ . '/../Configuration/',
        __DIR__ . '/../Tests/',
    ])
    ->withSkip([
        __DIR__,
        __DIR__ . '/../vendor/',
    ])
    ->withPhpSets(php81: true)
    ->withAttributesSets(symfony: true, phpunit: true)
    ->withTypeCoverageLevel(0);
