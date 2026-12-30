<?php

declare(strict_types=1);

namespace Tests\Unit\Providers;

use App\Providers\AppProvider;
use MonkeysLegion\Framework\Provider\ProviderScanner;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(AppProvider::class)]
final class AppProviderTest extends TestCase
{
    #[Test]
    public function hasNoBindingsByDefault(): void
    {
        $provider = new AppProvider();
        $definitions = $provider->getDefinitions();

        $this->assertSame([], $definitions);
    }

    #[Test]
    public function isDiscoveredWhenTheProviderAttributeIsRequired(): void
    {
        $providers = new ProviderScanner()->scan(dirname(__DIR__, 3) . '/app/Providers', 'App\\Providers');

        $this->assertContains(AppProvider::class, $providers);
    }

    #[Test]
    public function loadsEagerlyInAllContexts(): void
    {
        $provider = new AppProvider();

        $this->assertSame('all', $provider->context());
        $this->assertFalse($provider->isDeferred());
    }
}
