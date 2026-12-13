<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\FileStorage;
use App\Service\LearningService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

/**
 * Himoyalangan fayllar: har bir yuklab olishda huquq tekshiriladi.
 */
#[Route('/api/files', requirements: ['id' => Requirement::DIGITS])]
final class FileController extends ApiController
{
    public function __construct(
        private readonly LearningService $learning,
        private readonly FileStorage $files,
    ) {
    }

    #[Route('/material/{id}', methods: ['GET'])]
    public function material(int $id): Response
    {
        $m = $this->row(
            'SELECT m.asl_fayl_nomi, m.saqlangan_manzil, d.kurs_id, d.holat FROM dars_materiallari m
             INNER JOIN darslar d ON d.id = m.dars_id WHERE m.id = ?',
            [$id],
            'Material topilmadi.',
        );
        $this->assertCourseAccess((int) $m['kurs_id'], $m['holat'] === 'published');

        return $this->files->download($m['saqlangan_manzil'], $m['asl_fayl_nomi']);
    }

    #[Route('/video/{name}', requirements: ['name' => '[A-Za-z0-9]+\.(mp4|webm|ogg)'], methods: ['GET'])]
    public function video(string $name): Response
    {
        $lesson = $this->db->fetchAssociative('SELECT kurs_id, holat FROM darslar WHERE video_manzili = ?', ['fayl:' . $name]);
        if (!$lesson) {
            throw new AccessDeniedHttpException('Video topilmadi.');
        }
        $this->assertCourseAccess((int) $lesson['kurs_id'], $lesson['holat'] === 'published');

        // BinaryFileResponse Range so'rovlarini qo'llab-quvvatlaydi — video oldinga suriladi.
        return $this->files->download('videos/' . $name, $name, true);
    }

    #[Route('/submission/{id}', methods: ['GET'])]
    public function submission(int $id): Response
    {
        $s = $this->row(
            'SELECT j.fayl_manzili, j.talaba_id, v.kurs_id, v.nomi FROM topshiriq_javoblari j
             INNER JOIN vazifalar v ON v.id = j.vazifa_id WHERE j.id = ? AND j.fayl_manzili IS NOT NULL',
            [$id],
            'Fayl topilmadi.',
        );
        $own = (int) $s['talaba_id'] === $this->uid();
        if (!$own && !($this->isGranted('ROLE_TEACHER') && $this->learning->teacherCanManage($this->uid(), (int) $s['kurs_id'])) && !$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedHttpException('Bu faylni ko‘rish huquqingiz yo‘q.');
        }
        $ext = pathinfo($s['fayl_manzili'], PATHINFO_EXTENSION);

        return $this->files->download($s['fayl_manzili'], 'javob-' . $id . '.' . $ext);
    }

    /** @param bool $published yashirin dars fayllarini talabalar ko'rmaydi */
    private function assertCourseAccess(int $courseId, bool $published = true): void
    {
        $uid = $this->uid();
        if ($this->isGranted('ROLE_ADMIN')
            || ($published && $this->learning->isEnrolled($uid, $courseId))
            ||($this->isGranted('ROLE_TEACHER') && $this->learning->teacherCanManage($uid, $courseId))) {
            return;
        }

        throw new AccessDeniedHttpException('Bu kurs materiallariga kirish huquqingiz yo‘q.');
    }
}
