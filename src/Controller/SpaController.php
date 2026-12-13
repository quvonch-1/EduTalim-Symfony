<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Vue.js ilovasi (frontend/ papkasidan `npm run build` bilan public/app ga yig'iladi).
 * /api dan boshqa barcha manzillar SPA'ga uzatiladi, marshrutlarni Vue Router boshqaradi.
 */
final class SpaController extends AbstractController
{
    #[Route('/{path}', name: 'spa', requirements: ['path' => '(?!api/|_profiler|_wdt|app/).*'], defaults: ['path' => ''], methods: ['GET'], priority: -100)]
    public function __invoke(#[Autowire('%kernel.project_dir%/public/app/index.html')] string $index): Response
    {
        if (!is_file($index)) {
            return new Response(
                '<h1>Frontend hali yig‘ilmagan</h1><p><code>cd frontend && npm install && npm run build</code> buyrug‘ini bajaring yoki <code>npm run dev</code> bilan ishlating.</p>',
                503,
            );
        }

        return new Response((string) file_get_contents($index));
    }
}
