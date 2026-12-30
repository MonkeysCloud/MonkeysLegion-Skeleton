<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;

/**
 * Feature test for the home page.
 *
 * Validates that the real HTTP pipeline renders the welcome page.
 */
final class HomePageTest extends FeatureTestCase
{
    #[Test]
    public function homePageReturnsValidResponse(): void
    {
        $response = $this->get('/');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Welcome', (string) $response->getBody());
    }

    #[Test]
    public function homePageHasContentTypeHeader(): void
    {
        $response = $this->get('/');

        // The response should always include a Content-Type header
        $contentType = $response->getHeaderLine('Content-Type');
        self::assertStringStartsWith('text/html', $contentType);
    }
}
