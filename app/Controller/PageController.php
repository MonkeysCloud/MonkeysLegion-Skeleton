<?php
declare(strict_types=1);

namespace App\Controller;

use MonkeysLegion\Router\Attributes\Route;
use MonkeysLegion\Http\Message\Response;

/**
 * Static web pages.
 */
final class PageController
{
    public function __construct(
        private readonly HomeController $welcome,
    ) {}

    #[Route(
        methods: 'GET',
        path: '/about',
        name: 'about',
        summary: 'About page',
        tags: ['Page'],
    )]
    public function about(): Response
    {
        return $this->welcome->renderWelcome('About MonkeysLegion');
    }
}
