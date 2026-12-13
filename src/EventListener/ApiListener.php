<?php

declare(strict_types=1);

namespace App\EventListener;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Http\Event\LogoutEvent;

/**
 * /api so'rovlaridagi xatolar foydalanuvchiga tushunarli JSON ko'rinishida qaytariladi.
 */
final class ApiListener
{
    public function __construct(
        private readonly LoggerInterface $logger,
        #[Autowire('%kernel.debug%')] private readonly bool $debug,
    ) {
    }

    #[AsEventListener(event: KernelEvents::EXCEPTION, priority: -10)]
    public function onException(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api')) {
            return;
        }

        $e = $event->getThrowable();
        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            $message = $e->getMessage() !== '' ? $e->getMessage() : 'So‘rovni bajarib bo‘lmadi.';
            if ($status === 404 && str_starts_with($message, 'No route')) {
                $message = 'Manzil topilmadi.';
            }
        } else {
            $status = 500;
            $this->logger->error($e->getMessage(), ['exception' => $e]);
            $message = $this->debug ? $e->getMessage() : 'Serverda xatolik yuz berdi. Keyinroq urinib ko‘ring.';
        }

        $event->setResponse(new JsonResponse(['error' => $message], $status));
    }

    #[AsEventListener(event: LogoutEvent::class)]
    public function onLogout(LogoutEvent $event): void
    {
        $event->setResponse(new JsonResponse(['ok' => true]));
    }
}
