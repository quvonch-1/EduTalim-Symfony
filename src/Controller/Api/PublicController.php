<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Service\FileStorage;
use App\Service\LearningService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route('/api/public')]
final class PublicController extends ApiController
{
    public function __construct(
        private readonly LearningService $learning,
        private readonly FileStorage $files,
    ) {
    }

    #[Route('/stats', methods: ['GET'])]
    public function stats(): JsonResponse
    {
        $s = $this->db->fetchAssociative(
            "SELECT
                (SELECT COUNT(*) FROM kurslar WHERE holat = 'approved') AS kurslar,
                (SELECT COUNT(*) FROM darslar WHERE holat = 'published') AS darslar,
                (SELECT COUNT(*) FROM testlar WHERE holat = 'published') AS testlar,
                (SELECT COUNT(*) FROM foydalanuvchilar WHERE rol = 'student') AS talabalar,
                (SELECT COUNT(*) FROM foydalanuvchilar WHERE rol = 'teacher' AND holat = 'active') AS oqituvchilar,
                (SELECT COUNT(*) FROM test_savollari) AS savollar"
        );

        return $this->json(array_map('intval', $s));
    }

    #[Route('/courses', methods: ['GET'])]
    public function courses(Request $request): JsonResponse
    {
        $q = trim((string) $request->query->get('q', ''));
        $toifa = trim((string) $request->query->get('toifa', ''));
        $sql = "SELECT c.id, c.nomi, c.tavsif, c.toifa, c.narx, c.yaratilgan_vaqt,
                       CONCAT(u.ism, ' ', u.familiya) AS oqituvchi,
                       (SELECT COUNT(*) FROM darslar d WHERE d.kurs_id = c.id AND d.holat = 'published') AS darslar_soni,
                       (SELECT COUNT(*) FROM testlar t WHERE t.kurs_id = c.id AND t.holat = 'published') AS testlar_soni,
                       (SELECT COUNT(*) FROM kursga_yozilishlar e WHERE e.kurs_id = c.id AND e.holat IN ('active','completed')) AS talabalar_soni
                FROM kurslar c INNER JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id
                WHERE c.holat = 'approved'";
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (c.nomi LIKE :q OR c.tavsif LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if ($toifa !== '') {
            $sql .= ' AND c.toifa = :toifa';
            $params['toifa'] = $toifa;
        }
        $sql .= ' ORDER BY c.yaratilgan_vaqt DESC';

        $courses = self::num($this->rows($sql, $params), ['id', 'darslar_soni', 'testlar_soni', 'talabalar_soni'], ['narx']);
        $categories = $this->db->fetchFirstColumn("SELECT DISTINCT toifa FROM kurslar WHERE holat = 'approved' AND toifa IS NOT NULL ORDER BY toifa");

        return $this->json(['courses' => $courses, 'categories' => $categories]);
    }

    #[Route('/courses/{id}', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function course(int $id): JsonResponse
    {
        $course = $this->row(
            "SELECT c.id, c.nomi, c.tavsif, c.toifa, c.narx, c.yaratilgan_vaqt, c.oqituvchi_id,
                    CONCAT(u.ism, ' ', u.familiya) AS oqituvchi,
                    (SELECT COUNT(*) FROM kursga_yozilishlar e WHERE e.kurs_id = c.id AND e.holat IN ('active','completed')) AS talabalar_soni,
                    (SELECT COUNT(*) FROM vazifalar v WHERE v.kurs_id = c.id) AS vazifalar_soni
             FROM kurslar c INNER JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id
             WHERE c.id = ? AND c.holat = 'approved'",
            [$id],
            'Kurs topilmadi.',
        );
        $course = self::num($course, ['id', 'oqituvchi_id', 'talabalar_soni', 'vazifalar_soni'], ['narx']);

        $lessons = self::num($this->rows(
            "SELECT d.id, d.nomi, d.tartib_raqami,
                    (SELECT COUNT(*) FROM testlar t WHERE t.dars_id = d.id AND t.holat = 'published') AS testlar
             FROM darslar d WHERE d.kurs_id = ? AND d.holat = 'published'
             ORDER BY d.tartib_raqami, d.id",
            [$id],
        ), ['id', 'tartib_raqami', 'testlar']);

        $teachers = $this->db->fetchFirstColumn(
            "SELECT CONCAT(u.ism, ' ', u.familiya) FROM kurs_oqituvchilari ko
             INNER JOIN foydalanuvchilar u ON u.id = ko.oqituvchi_id WHERE ko.kurs_id = ?",
            [$id],
        );

        // Birinchi mavzu hamma uchun bepul ochiq: kursni sinab ko'rish imkoni.
        foreach ($lessons as $i => &$l) {
            $l['preview'] = $i === 0;
        }
        unset($l);

        $enrollment = null;
        $canManage = false;
        $user = $this->getUser();
        if ($user instanceof User) {
            $enrollment = $this->db->fetchOne(
                'SELECT holat FROM kursga_yozilishlar WHERE talaba_id = ? AND kurs_id = ?',
                [$user->getId(), $id],
            ) ?: null;
            $canManage = $this->isGranted('ROLE_ADMIN') || ($user->getRol() === 'teacher' && $this->learning->teacherCanManage((int) $user->getId(), $id));
        }

        return $this->json([
            'course' => $course,
            'lessons' => $lessons,
            'teachers' => $teachers,
            'enrollment' => $enrollment,
            'canManage' => $canManage,
        ]);
    }

    /** Kursning birinchi mavzusi — ro'yxatdan o'tmagan mehmon ham ko'ra oladi. */
    #[Route('/lessons/{id}/preview', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function lessonPreview(int $id): JsonResponse
    {
        $lesson = $this->row(
            "SELECT d.id, d.kurs_id, d.nomi, d.tavsif, d.video_manzili, d.mazmun_fayli, c.nomi AS kurs
             FROM darslar d INNER JOIN kurslar c ON c.id = d.kurs_id
             WHERE d.id = ? AND d.holat = 'published' AND c.holat = 'approved'",
            [$id],
            'Dars topilmadi.',
        );
        $firstId = (int) $this->db->fetchOne(
            "SELECT id FROM darslar WHERE kurs_id = ? AND holat = 'published' ORDER BY tartib_raqami, id LIMIT 1",
            [$lesson['kurs_id']],
        );
        if ($firstId !== $id) {
            throw new AccessDeniedHttpException('Bepul ko‘rish faqat kursning birinchi mavzusi uchun. Davom etish uchun kursga yoziling.');
        }
        $video = (string) $lesson['video_manzili'];

        return $this->json(['lesson' => [
            'id' => $id,
            'kursId' => (int) $lesson['kurs_id'],
            'kurs' => $lesson['kurs'],
            'nomi' => $lesson['nomi'],
            'tavsif' => $lesson['tavsif'],
            'video' => $video !== '' && !str_starts_with($video, 'fayl:') ? $video : null,
            'html' => $this->files->lessonHtml($lesson['mazmun_fayli']),
        ]]);
    }
}
