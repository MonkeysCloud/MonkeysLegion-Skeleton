<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

return (new Config())
    ->setRules(['@PSR12' => true])
    ->setRiskyAllowed(false)
    ->setUsingCache(false)
    ->setFinder(Finder::create()->in([
        __DIR__ . '/app',
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ]));
