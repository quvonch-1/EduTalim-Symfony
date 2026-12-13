<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\PaymentService;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Click SHOP API callbacklari. Click kabinetida ikkala manzilni ko'rsating:
 *   Prepare URL:  https://SAYT/api/click/prepare
 *   Complete URL: https://SAYT/api/click/complete
 * So'rovlar imzo (sign_string) orqali tekshiriladi, sessiya ishlatilmaydi.
 */
#[Route('/api/click')]
final class ClickController extends \Symfony\Bundle\FrameworkBundle\Controller\AbstractController
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/prepare', name: 'click_prepare', methods: ['POST'], defaults: ['action' => '0'])]
    #[Route('/complete', name: 'click_complete', methods: ['POST'], defaults: ['action' => '1'])]
    public function __invoke(Request $request, string $action): JsonResponse
    {
        $data = $request->request->all();
        // Prepare manziliga Complete (yoki aksincha) kelib qolsa — rad etiladi.
        if (($data['action'] ?? null) !== $action) {
            $data['action'] = 'noto‘g‘ri';
        }

        $result = $this->payments->handleClick($data);
        $this->logger->info('Click callback', ['action' => $action, 'order' => $data['merchant_trans_id'] ?? null, 'error' => $result['error']]);

        return new JsonResponse($result);
    }
}
