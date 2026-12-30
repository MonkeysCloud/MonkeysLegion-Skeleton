<?php

declare(strict_types=1);

namespace Tests\Performance\Benchmarks;

use MonkeysLegion\Http\Message\Response;
use MonkeysLegion\Http\Message\ServerRequest;
use MonkeysLegion\Http\Message\Stream;
use MonkeysLegion\Http\Message\Uri;

/**
 * Benchmark HTTP message creation and serialization.
 */
final class HttpBench
{
    /** @var array{data: list<array{id: int, name: string}>, meta: array{total: int, page: int}} */
    private array $jsonPayload;

    public function __construct()
    {
        $this->jsonPayload = [
            'data' => array_map(static fn (int $i) => ['id' => $i, 'name' => "Item {$i}"], range(1, 50)),
            'meta' => ['total' => 50, 'page' => 1],
        ];
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchCreateJsonResponse(): void
    {
        Response::json(['data' => ['id' => 1, 'name' => 'Test']]);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchCreateHtmlResponse(): void
    {
        Response::html('<html><body><h1>Hello</h1></body></html>');
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchCreateRequest(): void
    {
        new ServerRequest(
            'GET',
            new Uri('http://localhost:8080/api/users/42'),
            Stream::empty(),
            ['Accept' => 'application/json'],
        );
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchCreateLargeJsonResponse(): void
    {
        Response::json($this->jsonPayload);
    }

    /**
     * @Revs(100)
     * @Iterations(10)
     * @Warmup(2)
     */
    public function benchCreateStream(): void
    {
        Stream::createFromString(str_repeat('x', 4096));
    }
}
