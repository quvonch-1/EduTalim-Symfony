<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\FileStorage;
use App\Service\LearningService;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route('/api/teacher', requirements: ['id' => Requirement::DIGITS, 'courseId' => Requirement::DIGITS])]
final class TeacherController extends ApiController
{
    public function __construct(
        private readonly LearningService $learning,
        private readonly FileStorage $files,
    ) {
    }

    // ───────────────────────────── Bosh sahifa ─────────────────────────────

    #[Route('/dashboard', methods: ['GET'])]
    public function dashboard(): JsonResponse
    {
        $ids = $this->courseIds();
        $in = $ids ?: [0];
        $stats = $this->db->fetchAssociative(
            "SELECT
               (SELECT COUNT(DISTINCT talaba_id) FROM kursga_yozilishlar WHERE kurs_id IN (?) AND holat IN ('active','completed')) AS talabalar,
               (SELECT COUNT(*) FROM darslar WHERE kurs_id IN (?)) AS darslar,
               (SELECT COUNT(*) FROM testlar WHERE kurs_id IN (?)) AS testlar,
               (SELECT COUNT(*) FROM topshiriq_javoblari j INNER JOIN vazifalar v ON v.id = j.vazifa_id
                  WHERE v.kurs_id IN (?) AND j.holat <> 'reviewed') AS tekshirilmagan,
               (SELECT COALESCE(SUM(oqituvchi_ulushi),0) FROM tolovlar WHERE kurs_id IN (?) AND holat = 'paid') AS daromad",
            [$in, $in, $in, $in, $in],
            array_fill(0, 5, \Doctrine\DBAL\ArrayParameterType::INTEGER),
        );

        $recent = $this->rows(
            "SELECT j.id, v.nomi AS vazifa, CONCAT(u.ism,' ',u.familiya) AS talaba, j.yuborilgan_vaqt, j.holat
             FROM topshiriq_javoblari j
             INNER JOIN vazifalar v ON v.id = j.vazifa_id
             INNER JOIN foydalanuvchilar u ON u.id = j.talaba_id
             WHERE v.kurs_id IN (?) AND j.holat <> 'reviewed'
             ORDER BY j.yuborilgan_vaqt DESC LIMIT 6",
            [$in],
            [\Doctrine\DBAL\ArrayParameterType::INTEGER],
        );

        $attempts = $this->db->fetchAllAssociative(
            "SELECT DATE(a.yakunlangan_vaqt) AS kun, COUNT(*) AS soni
             FROM test_urinishlari a INNER JOIN testlar t ON t.id = a.sinov_id
             WHERE t.kurs_id IN (?) AND a.yakunlangan_vaqt >= CURDATE() - INTERVAL 13 DAY
             GROUP BY DATE(a.yakunlangan_vaqt) ORDER BY kun",
            [$in],
            [\Doctrine\DBAL\ArrayParameterType::INTEGER],
        );

        return $this->json([
            'stats' => array_map('floatval', $stats),
            'recent' => $recent,
            'activity' => $attempts,
            'courses' => $this->courseList(),
        ]);
    }

    // ───────────────────────────── Kurslar ─────────────────────────────

    #[Route('/courses', methods: ['GET'])]
    public function courses(): JsonResponse
    {
        return $this->json(['courses' => $this->courseList()]);
    }

    #[Route('/courses', methods: ['POST'])]
    public function createCourse(Request $request): JsonResponse
    {
        $d = $this->courseData($this->input($request));
        $d['oqituvchi_id'] = $this->uid();
        $d['holat'] = 'pending';
        $this->db->insert('kurslar', $d);

        return $this->ok(['id' => (int) $this->db->lastInsertId(), 'message' => 'Kurs moderatsiyaga yuborildi.'], 201);
    }

    #[Route('/courses/{id}', methods: ['PUT'])]
    public function updateCourse(int $id, Request $request): JsonResponse
    {
        $this->assertCourse($id);
        $this->db->update('kurslar', $this->courseData($this->input($request)), ['id' => $id]);

        return $this->ok();
    }

    #[Route('/courses/{id}', methods: ['GET'])]
    public function course(int $id): JsonResponse
    {
        $this->assertCourse($id);
        $course = self::num($this->row('SELECT * FROM kurslar WHERE id = ?', [$id]), ['id', 'oqituvchi_id'], ['narx']);
        $lessons = self::num($this->rows(
            "SELECT d.id, d.nomi, d.tavsif, d.video_manzili, d.mazmun_fayli, d.tartib_raqami, d.holat,
                    (SELECT COUNT(*) FROM dars_materiallari m WHERE m.dars_id = d.id) AS materiallar,
                    (SELECT COUNT(*) FROM testlar t WHERE t.dars_id = d.id) AS testlar,
                    (SELECT COUNT(*) FROM vazifalar v WHERE v.dars_id = d.id) AS vazifalar
             FROM darslar d WHERE d.kurs_id = ? ORDER BY d.tartib_raqami, d.id",
            [$id],
        ), ['id', 'tartib_raqami', 'materiallar', 'testlar', 'vazifalar']);

        return $this->json(['course' => $course, 'lessons' => $lessons]);
    }

    // ───────────────────────────── Darslar ─────────────────────────────

    #[Route('/lessons/{id}', methods: ['GET'])]
    public function lesson(int $id): JsonResponse
    {
        $lesson = $this->lessonRow($id);
        $materials = self::num($this->rows('SELECT id, asl_fayl_nomi, yuklangan_vaqt FROM dars_materiallari WHERE dars_id = ? ORDER BY id', [$id]), ['id']);
        $lesson['html'] = $this->files->lessonHtml($lesson['mazmun_fayli']);

        return $this->json(['lesson' => self::num($lesson, ['id', 'kurs_id', 'tartib_raqami']), 'materials' => $materials]);
    }

    #[Route('/courses/{courseId}/lessons', methods: ['POST'])]
    public function createLesson(int $courseId, Request $request): JsonResponse
    {
        $this->assertCourse($courseId);
        $data = $this->lessonData($request);
        $data += ['kurs_id' => $courseId, 'oqituvchi_id' => $this->uid()];
        if (empty($data['tartib_raqami'])) {
            $data['tartib_raqami'] = 1 + (int) $this->db->fetchOne('SELECT COALESCE(MAX(tartib_raqami),0) FROM darslar WHERE kurs_id = ?', [$courseId]);
        }
        // Material yuklanmasa dars ham yaratilmaydi.
        $id = $this->db->transactional(function () use ($data, $request): int {
            $this->db->insert('darslar', $data);
            $id = (int) $this->db->lastInsertId();
            $this->storeLessonHtml($id, null, $request);
            $this->storeMaterials($id, $request);

            return $id;
        });

        return $this->ok(['id' => $id], 201);
    }

    /** Fayl yuklash uchun POST ishlatiladi (multipart PUT PHP'da o'qilmaydi). */
    #[Route('/lessons/{id}', methods: ['POST'])]
    public function updateLesson(int $id, Request $request): JsonResponse
    {
        $lesson = $this->lessonRow($id);
        $this->db->update('darslar', $this->lessonData($request), ['id' => $id]);
        $this->storeLessonHtml($id, $lesson['mazmun_fayli'], $request);
        $this->storeMaterials($id, $request);

        return $this->ok();
    }

    /** Faqat dars kodini (HTML) saqlash — kod muharriri shu manzildan foydalanadi. */
    #[Route('/lessons/{id}/html', methods: ['PUT'])]
    public function updateLessonHtml(int $id, Request $request): JsonResponse
    {
        $lesson = $this->lessonRow($id);
        $html = (string) ($this->input($request)['html'] ?? '');
        $file = $this->files->saveLessonHtml($id, $lesson['mazmun_fayli'], $html);
        $this->db->update('darslar', ['mazmun_fayli' => $file], ['id' => $id]);

        return $this->ok(['message' => 'Dars matni saqlandi.']);
    }

    private function storeLessonHtml(int $lessonId, ?string $currentFile, Request $request): void
    {
        if (!$request->request->has('html')) {
            return;
        }
        $file = $this->files->saveLessonHtml($lessonId, $currentFile, (string) $request->request->get('html'));
        $this->db->update('darslar', ['mazmun_fayli' => $file], ['id' => $lessonId]);
    }

    #[Route('/lessons/{id}/toggle', methods: ['POST'])]
    public function toggleLesson(int $id): JsonResponse
    {
        $this->lessonRow($id);
        $this->db->executeStatement("UPDATE darslar SET holat = IF(holat = 'published','hidden','published') WHERE id = ?", [$id]);

        return $this->ok();
    }

    #[Route('/lessons/{id}', methods: ['DELETE'])]
    public function deleteLesson(int $id): JsonResponse
    {
        $this->lessonRow($id);
        foreach ($this->db->fetchFirstColumn('SELECT saqlangan_manzil FROM dars_materiallari WHERE dars_id = ?', [$id]) as $p) {
            $this->files->delete($p);
        }
        $this->db->delete('dars_materiallari', ['dars_id' => $id]);
        $this->db->delete('darslar', ['id' => $id]);

        return $this->ok();
    }

    #[Route('/materials/{id}', methods: ['DELETE'])]
    public function deleteMaterial(int $id): JsonResponse
    {
        $m = $this->row('SELECT id, dars_id, saqlangan_manzil FROM dars_materiallari WHERE id = ?', [$id]);
        $this->lessonRow((int) $m['dars_id']);
        $this->files->delete($m['saqlangan_manzil']);
        $this->db->delete('dars_materiallari', ['id' => $id]);

        return $this->ok();
    }

    // ───────────────────────────── Testlar ─────────────────────────────

    #[Route('/tests', methods: ['GET'])]
    public function tests(): JsonResponse
    {
        $in = $this->courseIds() ?: [0];

        return $this->json(['tests' => self::num($this->db->fetchAllAssociative(
            "SELECT t.id, t.nomi, t.kurs_id, t.dars_id, t.vaqt_chegarasi_daqiqa, t.savol_uchun_ball, t.holat,
                    c.nomi AS kurs, d.nomi AS dars,
                    (SELECT COUNT(*) FROM test_savollari q WHERE q.sinov_id = t.id) AS savollar,
                    (SELECT COUNT(*) FROM test_urinishlari a WHERE a.sinov_id = t.id AND a.yakunlangan_vaqt IS NOT NULL) AS urinishlar,
                    (SELECT AVG(a.ball) FROM test_urinishlari a WHERE a.sinov_id = t.id AND a.yakunlangan_vaqt IS NOT NULL) AS ortacha
             FROM testlar t INNER JOIN kurslar c ON c.id = t.kurs_id LEFT JOIN darslar d ON d.id = t.dars_id
             WHERE t.kurs_id IN (?) ORDER BY t.kurs_id, COALESCE(d.tartib_raqami, 0), t.id",
            [$in],
            [\Doctrine\DBAL\ArrayParameterType::INTEGER],
        ), ['id', 'kurs_id', 'dars_id', 'vaqt_chegarasi_daqiqa', 'savollar', 'urinishlar'], ['savol_uchun_ball', 'ortacha'])]);
    }

    #[Route('/tests/{id}', methods: ['GET'])]
    public function test(int $id): JsonResponse
    {
        $test = $this->testRow($id);
        $questions = $this->rows('SELECT id, savol_matni FROM test_savollari WHERE sinov_id = ? ORDER BY tartib_raqami, id', [$id]);
        $opts = $this->rows(
            'SELECT o.savol_id, o.variant_harfi, o.variant_matni, o.javob_togri FROM test_variantlari o
             INNER JOIN test_savollari q ON q.id = o.savol_id WHERE q.sinov_id = ? ORDER BY o.variant_harfi',
            [$id],
        );
        $by = [];
        foreach ($opts as $o) {
            $by[(int) $o['savol_id']][] = ['matn' => $o['variant_matni'], 'togri' => (bool) $o['javob_togri']];
        }

        return $this->json([
            'test' => self::num($test, ['id', 'kurs_id', 'dars_id', 'vaqt_chegarasi_daqiqa'], ['savol_uchun_ball']),
            'questions' => array_map(static fn ($q) => ['matn' => $q['savol_matni'], 'variantlar' => $by[(int) $q['id']] ?? []], $questions),
        ]);
    }

    #[Route('/tests', methods: ['POST'])]
    public function createTest(Request $request): JsonResponse
    {
        $data = $this->input($request);
        $courseId = (int) ($data['kurs_id'] ?? 0);
        $this->assertCourse($courseId);
        $id = $this->db->transactional(function () use ($data, $courseId): int {
            $this->db->insert('testlar', $this->testData($data, $courseId));
            $id = (int) $this->db->lastInsertId();
            $this->saveQuestions($id, $data['questions'] ?? []);

            return $id;
        });

        return $this->ok(['id' => $id], 201);
    }

    #[Route('/tests/{id}', methods: ['PUT'])]
    public function updateTest(int $id, Request $request): JsonResponse
    {
        $this->testRow($id);
        $data = $this->input($request);
        $courseId = (int) ($data['kurs_id'] ?? 0);
        $this->assertCourse($courseId);
        $this->db->transactional(function () use ($id, $data, $courseId): void {
            $this->db->update('testlar', $this->testData($data, $courseId), ['id' => $id]);
            if (isset($data['questions'])) {
                $this->db->executeStatement('DELETE o FROM test_variantlari o INNER JOIN test_savollari q ON q.id = o.savol_id WHERE q.sinov_id = ?', [$id]);
                $this->db->delete('test_savollari', ['sinov_id' => $id]);
                $this->saveQuestions($id, $data['questions']);
            }
        });

        return $this->ok();
    }

    #[Route('/tests/{id}', methods: ['DELETE'])]
    public function deleteTest(int $id): JsonResponse
    {
        $this->testRow($id);
        $this->db->transactional(function () use ($id): void {
            $this->db->executeStatement('DELETE o FROM test_variantlari o INNER JOIN test_savollari q ON q.id = o.savol_id WHERE q.sinov_id = ?', [$id]);
            $this->db->delete('test_savollari', ['sinov_id' => $id]);
            $this->db->delete('test_urinishlari', ['sinov_id' => $id]);
            $this->db->delete('bellashuvlar', ['sinov_id' => $id]);
            $this->db->delete('testlar', ['id' => $id]);
        });

        return $this->ok();
    }

    #[Route('/results', methods: ['GET'])]
    public function results(): JsonResponse
    {
        $in = $this->courseIds() ?: [0];

        return $this->json(['results' => self::num($this->db->fetchAllAssociative(
            "SELECT a.id, a.ball, a.yakunlangan_vaqt, t.nomi AS test, c.nomi AS kurs, CONCAT(u.ism,' ',u.familiya) AS talaba,
                    (SELECT COUNT(*) FROM test_savollari q WHERE q.sinov_id = t.id) * t.savol_uchun_ball AS max
             FROM test_urinishlari a
             INNER JOIN testlar t ON t.id = a.sinov_id
             INNER JOIN kurslar c ON c.id = t.kurs_id
             INNER JOIN foydalanuvchilar u ON u.id = a.talaba_id
             WHERE t.kurs_id IN (?) AND a.yakunlangan_vaqt IS NOT NULL
             ORDER BY a.yakunlangan_vaqt DESC LIMIT 300",
            [$in],
            [\Doctrine\DBAL\ArrayParameterType::INTEGER],
        ), ['id'], ['ball', 'max'])]);
    }

    // ───────────────────────────── Vazifalar ─────────────────────────────

    #[Route('/assignments', methods: ['GET'])]
    public function assignments(): JsonResponse
    {
        $in = $this->courseIds() ?: [0];

        return $this->json(['assignments' => self::num($this->db->fetchAllAssociative(
            "SELECT v.id, v.nomi, v.topshiriq_matni, v.topshirish_muddati, v.maksimal_ball, v.majburiy, v.kurs_id, v.dars_id,
                    c.nomi AS kurs, d.nomi AS dars,
                    (SELECT COUNT(*) FROM topshiriq_javoblari j WHERE j.vazifa_id = v.id) AS javoblar,
                    (SELECT COUNT(*) FROM topshiriq_javoblari j WHERE j.vazifa_id = v.id AND j.holat <> 'reviewed') AS kutilmoqda
             FROM vazifalar v INNER JOIN kurslar c ON c.id = v.kurs_id LEFT JOIN darslar d ON d.id = v.dars_id
             WHERE v.kurs_id IN (?) ORDER BY kutilmoqda DESC, v.kurs_id, COALESCE(d.tartib_raqami, 999), v.id",
            [$in],
            [\Doctrine\DBAL\ArrayParameterType::INTEGER],
        ), ['id', 'kurs_id', 'dars_id', 'majburiy', 'javoblar', 'kutilmoqda'], ['maksimal_ball'])]);
    }

    #[Route('/assignments', methods: ['POST'])]
    public function createAssignment(Request $request): JsonResponse
    {
        $data = $this->input($request);
        $courseId = (int) ($data['kurs_id'] ?? 0);
        $this->assertCourse($courseId);
        $this->db->insert('vazifalar', $this->assignmentData($data, $courseId) + ['oqituvchi_id' => $this->uid()]);

        return $this->ok(['id' => (int) $this->db->lastInsertId()], 201);
    }

    #[Route('/assignments/{id}', methods: ['PUT'])]
    public function updateAssignment(int $id, Request $request): JsonResponse
    {
        $this->assignmentRow($id);
        $data = $this->input($request);
        $courseId = (int) ($data['kurs_id'] ?? 0);
        $this->assertCourse($courseId);
        $this->db->update('vazifalar', $this->assignmentData($data, $courseId), ['id' => $id]);

        return $this->ok();
    }

    #[Route('/assignments/{id}', methods: ['DELETE'])]
    public function deleteAssignment(int $id): JsonResponse
    {
        $this->assignmentRow($id);
        foreach ($this->db->fetchFirstColumn('SELECT fayl_manzili FROM topshiriq_javoblari WHERE vazifa_id = ?', [$id]) as $p) {
            $this->files->delete($p);
        }
        $this->db->delete('topshiriq_javoblari', ['vazifa_id' => $id]);
        $this->db->delete('vazifalar', ['id' => $id]);

        return $this->ok();
    }

    #[Route('/assignments/{id}/submissions', methods: ['GET'])]
    public function submissions(int $id): JsonResponse
    {
        $a = self::num($this->assignmentRow($id), ['id', 'kurs_id'], ['maksimal_ball']);

        return $this->json(['assignment' => $a, 'submissions' => self::num($this->rows(
            "SELECT j.id, j.talaba_izohi, j.ball, j.oqituvchi_izohi, j.holat, j.yuborilgan_vaqt, j.tekshirilgan_vaqt,
                    j.fayl_manzili IS NOT NULL AS fayl_bor, CONCAT(u.ism,' ',u.familiya) AS talaba, u.elektron_pochta
             FROM topshiriq_javoblari j INNER JOIN foydalanuvchilar u ON u.id = j.talaba_id
             WHERE j.vazifa_id = ? ORDER BY j.holat = 'reviewed', j.yuborilgan_vaqt DESC",
            [$id],
        ), ['id', 'fayl_bor'], ['ball'])]);
    }

    #[Route('/submissions/{id}/grade', methods: ['POST'])]
    public function grade(int $id, Request $request): JsonResponse
    {
        $s = $this->row(
            'SELECT j.id, v.id AS vazifa_id, v.maksimal_ball FROM topshiriq_javoblari j INNER JOIN vazifalar v ON v.id = j.vazifa_id WHERE j.id = ?',
            [$id],
        );
        $this->assignmentRow((int) $s['vazifa_id']);
        $data = $this->input($request);
        $ball = (float) ($data['ball'] ?? -1);
        if ($ball < 0 || $ball > (float) $s['maksimal_ball']) {
            throw new BadRequestHttpException('Ball 0 dan ' . (float) $s['maksimal_ball'] . ' gacha bo‘lishi kerak.');
        }
        $this->db->executeStatement(
            "UPDATE topshiriq_javoblari SET ball = ?, oqituvchi_izohi = ?, holat = 'reviewed', tekshirilgan_vaqt = NOW() WHERE id = ?",
            [$ball, $this->str($data, 'izoh', 3000, false), $id],
        );

        return $this->ok();
    }

    // ───────────────────────────── Talabalar ─────────────────────────────

    #[Route('/students', methods: ['GET'])]
    public function students(): JsonResponse
    {
        $in = $this->courseIds() ?: [0];
        $rows = self::num($this->db->fetchAllAssociative(
            "SELECT u.id, CONCAT(u.ism,' ',u.familiya) AS ism, u.elektron_pochta, c.id AS kurs_id, c.nomi AS kurs, e.holat, e.yozilgan_vaqt
             FROM kursga_yozilishlar e
             INNER JOIN foydalanuvchilar u ON u.id = e.talaba_id
             INNER JOIN kurslar c ON c.id = e.kurs_id
             WHERE e.kurs_id IN (?) AND e.holat IN ('active','completed')
             ORDER BY c.id, u.ism",
            [$in],
            [\Doctrine\DBAL\ArrayParameterType::INTEGER],
        ), ['id', 'kurs_id']);
        foreach ($rows as &$r) {
            $r['progress'] = $this->learning->summary($this->learning->courseProgress($r['id'], $r['kurs_id']));
        }
        unset($r);

        return $this->json(['students' => $rows]);
    }

    // ───────────────────────────── Jonli darslar ─────────────────────────────

    #[Route('/live', methods: ['GET'])]
    public function live(): JsonResponse
    {
        $in = $this->courseIds() ?: [0];

        return $this->json(['sessions' => $this->db->fetchAllAssociative(
            'SELECT j.*, c.nomi AS kurs FROM jonli_darslar j INNER JOIN kurslar c ON c.id = j.kurs_id
             WHERE j.kurs_id IN (?) ORDER BY j.boshlanish_vaqti DESC',
            [$in],
            [\Doctrine\DBAL\ArrayParameterType::INTEGER],
        )]);
    }

    #[Route('/live', methods: ['POST'])]
    public function createLive(Request $request): JsonResponse
    {
        $data = $this->input($request);
        $courseId = (int) ($data['kurs_id'] ?? 0);
        $this->assertCourse($courseId);
        $url = $this->str($data, 'uchrashuv_manzili', 500, true, 'Uchrashuv havolasi');
        if (!filter_var($url, FILTER_VALIDATE_URL) || !str_starts_with($url, 'https://')) {
            throw new BadRequestHttpException('Uchrashuv havolasi https:// bilan boshlanishi kerak.');
        }
        $start = strtotime((string) ($data['boshlanish_vaqti'] ?? ''));
        if (!$start) {
            throw new BadRequestHttpException('Boshlanish vaqtini kiriting.');
        }
        $this->db->insert('jonli_darslar', [
            'kurs_id' => $courseId,
            'oqituvchi_id' => $this->uid(),
            'sarlavha' => $this->str($data, 'sarlavha', 190, true, 'Sarlavha'),
            'platforma' => $this->oneOf($data['platforma'] ?? '', ['zoom', 'google_meet', 'other'], 'other'),
            'uchrashuv_manzili' => $url,
            'boshlanish_vaqti' => date('Y-m-d H:i:s', $start),
            'tavsif' => $this->str($data, 'tavsif', 2000, false),
            'holat' => 'scheduled',
        ]);

        return $this->ok([], 201);
    }

    #[Route('/live/{id}/cancel', methods: ['POST'])]
    public function cancelLive(int $id): JsonResponse
    {
        $row = $this->row('SELECT kurs_id FROM jonli_darslar WHERE id = ?', [$id]);
        $this->assertCourse((int) $row['kurs_id']);
        $this->db->executeStatement("UPDATE jonli_darslar SET holat = IF(holat='scheduled','cancelled','scheduled') WHERE id = ?", [$id]);

        return $this->ok();
    }

    // ───────────────────────────── Yangiliklar ─────────────────────────────

    #[Route('/news', methods: ['GET'])]
    public function news(): JsonResponse
    {
        $in = $this->courseIds() ?: [0];

        return $this->json(['news' => $this->db->fetchAllAssociative(
            'SELECT n.*, c.nomi AS kurs FROM kurs_yangiliklari n INNER JOIN kurslar c ON c.id = n.kurs_id
             WHERE n.kurs_id IN (?) ORDER BY n.yaratilgan_vaqt DESC',
            [$in],
            [\Doctrine\DBAL\ArrayParameterType::INTEGER],
        )]);
    }

    #[Route('/news', methods: ['POST'])]
    public function createNews(Request $request): JsonResponse
    {
        $data = $this->input($request);
        $courseId = (int) ($data['kurs_id'] ?? 0);
        $this->assertCourse($courseId);
        $this->db->insert('kurs_yangiliklari', [
            'kurs_id' => $courseId,
            'oqituvchi_id' => $this->uid(),
            'sarlavha' => $this->str($data, 'sarlavha', 190, true, 'Sarlavha'),
            'matn' => $this->str($data, 'matn', 10000, true, 'Matn'),
            'holat' => 'published',
        ]);

        return $this->ok([], 201);
    }

    #[Route('/news/{id}', methods: ['DELETE'])]
    public function deleteNews(int $id): JsonResponse
    {
        $row = $this->row('SELECT kurs_id FROM kurs_yangiliklari WHERE id = ?', [$id]);
        $this->assertCourse((int) $row['kurs_id']);
        $this->db->delete('kurs_yangiliklari', ['id' => $id]);

        return $this->ok();
    }

    // ───────────────────────────── Yordamchilar ─────────────────────────────

    private function isAdmin(): bool
    {
        return $this->isGranted('ROLE_ADMIN');
    }

    /** Administrator barcha kurslarni, o'qituvchi esa faqat o'ziga tegishlilarini boshqaradi. */
    private function courseIds(): array
    {
        if ($this->isAdmin()) {
            return array_map('intval', $this->db->fetchFirstColumn('SELECT id FROM kurslar'));
        }

        return $this->learning->teacherCourseIds($this->uid());
    }

    private function courseList(): array
    {
        $in = $this->courseIds() ?: [0];

        return self::num($this->db->fetchAllAssociative(
            "SELECT c.id, c.nomi, c.tavsif, c.toifa, c.narx, c.holat, c.oqituvchi_id = :me AS egasi,
                    (SELECT COUNT(*) FROM darslar d WHERE d.kurs_id = c.id) AS darslar,
                    (SELECT COUNT(*) FROM testlar t WHERE t.kurs_id = c.id) AS testlar,
                    (SELECT COUNT(*) FROM kursga_yozilishlar e WHERE e.kurs_id = c.id AND e.holat IN ('active','completed')) AS talabalar
             FROM kurslar c WHERE c.id IN (:ids) ORDER BY c.yaratilgan_vaqt DESC",
            ['me' => $this->uid(), 'ids' => $in],
            ['ids' => \Doctrine\DBAL\ArrayParameterType::INTEGER],
        ), ['id', 'egasi', 'darslar', 'testlar', 'talabalar'], ['narx']);
    }

    private function assertCourse(int $courseId): void
    {
        if ($courseId > 0 && $this->isAdmin()) {
            $this->row('SELECT id FROM kurslar WHERE id = ?', [$courseId], 'Kurs topilmadi.');

            return;
        }
        if ($courseId <= 0 || !$this->learning->teacherCanManage($this->uid(), $courseId)) {
            throw new AccessDeniedHttpException('Bu kurs sizga biriktirilmagan.');
        }
    }

    private function lessonRow(int $id): array
    {
        $l = $this->row('SELECT * FROM darslar WHERE id = ?', [$id], 'Dars topilmadi.');
        $this->assertCourse((int) $l['kurs_id']);

        return $l;
    }

    private function testRow(int $id): array
    {
        $t = $this->row('SELECT * FROM testlar WHERE id = ?', [$id], 'Test topilmadi.');
        $this->assertCourse((int) $t['kurs_id']);

        return $t;
    }

    private function assignmentRow(int $id): array
    {
        $a = $this->row('SELECT * FROM vazifalar WHERE id = ?', [$id], 'Vazifa topilmadi.');
        $this->assertCourse((int) $a['kurs_id']);

        return $a;
    }

    private function courseData(array $data): array
    {
        $narx = (float) ($data['narx'] ?? 0);
        if ($narx < 0) {
            throw new BadRequestHttpException('Narx manfiy bo‘lishi mumkin emas.');
        }

        return [
            'nomi' => $this->str($data, 'nomi', 190, true, 'Kurs nomi'),
            'tavsif' => $this->str($data, 'tavsif', 5000, true, 'Tavsif'),
            'toifa' => $this->str($data, 'toifa', 100, false),
            'narx' => $narx,
        ];
    }

    private function lessonData(Request $request): array
    {
        $data = $request->request->all();
        $d = [
            'nomi' => $this->str($data, 'nomi', 190, true, 'Dars nomi'),
            'tavsif' => $this->str($data, 'tavsif', 5000, false),
            'holat' => $this->oneOf($data['holat'] ?? '', ['hidden', 'published'], 'hidden'),
        ];
        if (!empty($data['tartib_raqami'])) {
            $d['tartib_raqami'] = max(1, (int) $data['tartib_raqami']);
        }

        $video = $request->files->get('video');
        if ($video instanceof UploadedFile) {
            $path = $this->files->store($video, 'videos', FileStorage::VIDEOS, 200);
            $d['video_manzili'] = 'fayl:' . basename($path);
        } elseif (array_key_exists('video_manzili', $data)) {
            $url = trim((string) $data['video_manzili']);
            if ($url !== '' && !str_starts_with($url, 'fayl:') && !filter_var($url, FILTER_VALIDATE_URL)) {
                throw new BadRequestHttpException('Video havolasi noto‘g‘ri.');
            }
            $d['video_manzili'] = $url !== '' ? $url : null;
        }

        return $d;
    }

    private function storeMaterials(int $lessonId, Request $request): void
    {
        $uploads = $request->files->get('materiallar') ?? [];
        foreach (is_array($uploads) ? $uploads : [$uploads] as $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }
            $path = $this->files->store($file, 'materials', FileStorage::DOCUMENTS, 50);
            $this->db->insert('dars_materiallari', [
                'dars_id' => $lessonId,
                'asl_fayl_nomi' => mb_substr($file->getClientOriginalName(), 0, 255),
                'saqlangan_manzil' => $path,
            ]);
        }
    }

    private function testData(array $data, int $courseId): array
    {
        $lessonId = (int) ($data['dars_id'] ?? 0);
        if ($lessonId && !$this->db->fetchOne('SELECT 1 FROM darslar WHERE id = ? AND kurs_id = ?', [$lessonId, $courseId])) {
            throw new BadRequestHttpException('Dars shu kursga tegishli emas.');
        }

        return [
            'kurs_id' => $courseId,
            'dars_id' => $lessonId ?: null,
            'nomi' => $this->str($data, 'nomi', 190, true, 'Test nomi'),
            'vaqt_chegarasi_daqiqa' => max(1, min(300, (int) ($data['vaqt_chegarasi_daqiqa'] ?? 10))),
            'savol_uchun_ball' => max(0.1, (float) ($data['savol_uchun_ball'] ?? 1)),
            'holat' => $this->oneOf($data['holat'] ?? '', ['draft', 'published', 'closed'], 'draft'),
        ];
    }

    private function saveQuestions(int $testId, mixed $questions): void
    {
        if (!is_array($questions)) {
            return;
        }
        $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
        foreach (array_values($questions) as $i => $q) {
            $text = trim((string) ($q['matn'] ?? ''));
            $options = array_values(array_filter($q['variantlar'] ?? [], static fn ($o) => trim((string) ($o['matn'] ?? '')) !== ''));
            if ($text === '') {
                continue;
            }
            if (count($options) < 2 || count($options) > 6) {
                throw new BadRequestHttpException(($i + 1) . '-savolda 2 tadan 6 tagacha variant bo‘lishi kerak.');
            }
            if (count(array_filter($options, static fn ($o) => !empty($o['togri']))) !== 1) {
                throw new BadRequestHttpException(($i + 1) . '-savolda bitta to‘g‘ri javob belgilang.');
            }
            $this->db->insert('test_savollari', ['sinov_id' => $testId, 'savol_matni' => $text, 'tartib_raqami' => $i + 1]);
            $qid = (int) $this->db->lastInsertId();
            foreach ($options as $j => $o) {
                $this->db->insert('test_variantlari', [
                    'savol_id' => $qid,
                    'variant_harfi' => $letters[$j],
                    'variant_matni' => trim((string) $o['matn']),
                    'javob_togri' => !empty($o['togri']) ? 1 : 0,
                ]);
            }
        }
    }

    private function assignmentData(array $data, int $courseId): array
    {
        $lessonId = (int) ($data['dars_id'] ?? 0);
        if ($lessonId && !$this->db->fetchOne('SELECT 1 FROM darslar WHERE id = ? AND kurs_id = ?', [$lessonId, $courseId])) {
            throw new BadRequestHttpException('Dars shu kursga tegishli emas.');
        }
        $deadline = trim((string) ($data['topshirish_muddati'] ?? ''));

        return [
            'kurs_id' => $courseId,
            'dars_id' => $lessonId ?: null,
            'nomi' => $this->str($data, 'nomi', 190, true, 'Vazifa nomi'),
            'topshiriq_matni' => $this->str($data, 'topshiriq_matni', 10000, true, 'Topshiriq matni'),
            'topshirish_muddati' => $deadline !== '' && strtotime($deadline) ? date('Y-m-d H:i:s', strtotime($deadline)) : null,
            'maksimal_ball' => max(1, (float) ($data['maksimal_ball'] ?? 100)),
            'majburiy' => !empty($data['majburiy']) ? 1 : 0,
        ];
    }
}
