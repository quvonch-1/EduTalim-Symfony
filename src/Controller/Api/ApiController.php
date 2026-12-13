<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * Barcha API controllerlar uchun umumiy yordamchilar.
 * Bazaga Doctrine DBAL orqali tayyorlangan (prepared) so'rovlar bilan murojaat qilinadi.
 */
abstract class ApiController extends AbstractController
{
    protected Connection $db;

    #[Required]
    public function setConnection(Connection $db): void
    {
        $this->db = $db;
    }

    protected function me(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedHttpException('Avval tizimga kiring.');
        }

        return $user;
    }

    protected function uid(): int
    {
        return (int) $this->me()->getId();
    }

    /** JSON yoki form-data so'rov tanasini massiv ko'rinishida oladi. */
    protected function input(Request $request): array
    {
        if (str_contains((string) $request->headers->get('Content-Type'), 'json')) {
            try {
                return $request->toArray();
            } catch (\Throwable) {
                throw new BadRequestHttpException('So‘rov formati noto‘g‘ri.');
            }
        }

        return $request->request->all();
    }

    protected function str(array $data, string $key, int $max = 190, bool $required = true, string $label = 'Maydon'): ?string
    {
        $value = trim((string) ($data[$key] ?? ''));
        if ($value === '') {
            if ($required) {
                throw new BadRequestHttpException("{$label} to‘ldirilishi shart.");
            }

            return null;
        }
        if (mb_strlen($value) > $max) {
            throw new BadRequestHttpException("{$label} {$max} belgidan oshmasligi kerak.");
        }

        return $value;
    }

    protected function oneOf(mixed $value, array $allowed, string $default): string
    {
        return in_array($value, $allowed, true) ? $value : $default;
    }

    protected function row(string $sql, array $params = [], string $notFound = 'Ma’lumot topilmadi.'): array
    {
        $row = $this->db->fetchAssociative($sql, $params);
        if ($row === false) {
            throw new NotFoundHttpException($notFound);
        }

        return $row;
    }

    protected function rows(string $sql, array $params = [], array $types = []): array
    {
        return $this->db->fetchAllAssociative($sql, $params, $types);
    }

    protected function ok(array $extra = [], int $status = 200): JsonResponse
    {
        return $this->json(['ok' => true] + $extra, $status);
    }

    /** Raqamli satrlarni (DECIMAL, COUNT) sonlarga aylantiradi. */
    protected static function num(array $rows, array $intKeys = [], array $floatKeys = []): array
    {
        $isList = array_is_list($rows) && isset($rows[0]) && is_array($rows[0]);
        $list = $isList ? $rows : [$rows];
        foreach ($list as &$r) {
            foreach ($intKeys as $k) {
                if (array_key_exists($k, $r) && $r[$k] !== null) {
                    $r[$k] = (int) $r[$k];
                }
            }
            foreach ($floatKeys as $k) {
                if (array_key_exists($k, $r) && $r[$k] !== null) {
                    $r[$k] = (float) $r[$k];
                }
            }
        }
        unset($r);

        return $isList ? $list : $list[0];
    }
}
