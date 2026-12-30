<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\Feature\FeatureTestCase;

final class ExampleIntegrationTest extends FeatureTestCase
{
    public function testAboutRouteRendersThroughHttpPipeline(): void
    {
        $response = $this->get('/about');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('text/html', $response->getHeaderLine('Content-Type'));
    }
}
