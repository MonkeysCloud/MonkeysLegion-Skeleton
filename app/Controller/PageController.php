<?php

declare(strict_types=1);

namespace App\Controller;

use MonkeysLegion\Router\Attributes\Route;
use MonkeysLegion\Http\Message\Response;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Static web pages.
 */
final class PageController
{
    public function __construct(
        private readonly HomeController $home,
    ) {
    }

    #[Route(
        methods: 'GET',
        path: '/about',
        name: 'about',
        summary: 'About page',
        tags: ['Page'],
    )]
    public function about(ServerRequestInterface $request): Response
    {
        return $this->home->renderWelcome($request, 'About MonkeysLegion');
    }
}
