<?php

/**
 * MonKeysLegion Framework — Pest PHP Bootstrap
 *
 * If you install Pest, add the following configuration to this file.
 * PHPUnit remains the default runner and does not load Pest.
 *
 * Usage in tests/Pest.php:
 *   <?php
 *   declare(strict_types=1);
 *
 *   uses(\MonkeysLegion\Testing\TestCase::class);
 *   uses(\MonkeysLegion\Testing\PestAdapter::class);
 *   uses(\MonkeysLegion\Testing\Concerns\RefreshDatabase::class);
 *   uses(\MonkeysLegion\Testing\Concerns\InteractsWithDatabase::class);
 *   uses(\MonkeysLegion\Testing\Concerns\FakesServices::class);
 *
 *   // Architecture testing
 *   arch('it uses strict types in all PHP files')
 *       ->expect('App\\')
 *       ->toUseStrictTypes();
 *
 *   arch('controllers are final')
 *       ->expect('App\\Controller\\')
 *       ->toBeFinal();
 *
 *   arch('entities use strict types')
 *       ->expect('App\\Entity\\')
 *       ->toUseStrictTypes();
 *
 *   // Example test
 *   it('can get homepage', function () {
 *       $this->get('/')->assertOk();
 *   });
 *
 * Inside a test closure, FakesServices exposes $this->fakeQueue(),
 * $this->fakeMail(), and $this->fakeEvents().
 */

declare(strict_types=1);
