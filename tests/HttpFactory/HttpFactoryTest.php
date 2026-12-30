<?php

declare(strict_types=1);

namespace Tests\HttpFactory;

use MonkeysLegion\Http\Factory\HttpFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class HttpFactoryTest extends TestCase
{
    public function testCreatesAnEmptyOkResponseByDefault(): void
    {
        $response = (new HttpFactory())->createResponse();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('OK', $response->getReasonPhrase());
        self::assertSame('', (string) $response->getBody());
    }

    #[DataProvider('statusCodes')]
    public function testCreatesResponseWithRequestedStatus(int $status): void
    {
        $response = (new HttpFactory())->createResponse($status);

        self::assertInstanceOf(ResponseInterface::class, $response);
        self::assertSame($status, $response->getStatusCode());
    }

    /** @return iterable<string, array{int}> */
    public static function statusCodes(): iterable
    {
        yield 'success' => [200];
        yield 'redirect' => [301];
        yield 'client error' => [404];
        yield 'server error' => [500];
    }

    public function testPreservesACustomReasonPhrase(): void
    {
        $response = (new HttpFactory())->createResponse(201, 'Resource Created');

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('Resource Created', $response->getReasonPhrase());
    }
}
