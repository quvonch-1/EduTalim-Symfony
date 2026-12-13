<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\FileStorage;
use App\Service\LearningService;
use App\Service\PaymentService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route('/api/student', requirements: ['id' => Requirement::DIGITS])]
final class StudentController extends ApiController
{
    public function __construct(
        private readonly LearningService $learning,
        private readonly FileStorage $files,
        private readonly PaymentService $payments,
    ) {
    }

    // ───────────────────────────── Bosh sahifa ─────────────────────────────

    #[Route('/dashboard', methods: ['GET'])]
    public function dashboard(): JsonResponse
    {
        $uid = $this->uid();
        $courses = [];
        foreach ($this->myCourses($uid) as $c) {
            $progress = $this->learning->courseProgress($uid, (int) $c['id']);
            $c['progress'] = $this->learning->summary($progress);
            $next = null;
            foreach ($progress as $p) {
                if ($p['ochiq']) {
                    $next = $p;
                }
            }
            $c['joriyDars'] = $next ? ['id' => $next['id'], 'nomi' => $next['nomi']] : null;
            $courses[] = $c;
        }

        $stats = $this->db->fetchAssociative(
            "SELECT
                (SELECT COUNT(DISTINCT sinov_id) FROM test_urinishlari WHERE talaba_id = :u AND yakunlangan_vaqt IS NOT NULL) AS testlar,
                (SELECT COALESCE(AVG(ball),0) FROM test_urinishlari WHERE talaba_id = :u AND yakunlangan_vaqt IS NOT NULL) AS ortacha,
                (SELECT COUNT(*) FROM topshiriq_javoblari WHERE talaba_id = :u) AS topshiriqlar,
                (SELECT COUNT(*) FROM bellashuvlar WHERE golib_id = :u) AS galabalar",
            ['u' => $uid],
        );

        $live = $this->rows(
            "SELECT j.id, j.sarlavha, j.platforma, j.uchrashuv_manzili, j.boshlanish_vaqti, c.nomi AS kurs
             FROM jonli_darslar j
             INNER JOIN kursga_yozilishlar e ON e.kurs_id = j.kurs_id AND e.talaba_id = ? AND e.holat IN ('active','completed')
             INNER JOIN kurslar c ON c.id = j.kurs_id
             WHERE j.holat = 'scheduled' AND j.boshlanish_vaqti >= NOW() - INTERVAL 2 HOUR
             ORDER BY j.boshlanish_vaqti LIMIT 3",
            [$uid],
        );

        $deadlines = $this->rows(
            "SELECT v.id, v.nomi, v.topshirish_muddati, c.nomi AS kurs
             FROM vazifalar v
             INNER JOIN kursga_yozilishlar e ON e.kurs_id = v.kurs_id AND e.talaba_id = ? AND e.holat IN ('active','completed')
             INNER JOIN kurslar c ON c.id = v.kurs_id
             WHERE v.topshirish_muddati >= NOW()
               AND NOT EXISTS (SELECT 1 FROM topshiriq_javoblari j WHERE j.vazifa_id = v.id AND j.talaba_id = ?)
             ORDER BY v.topshirish_muddati LIMIT 4",
            [$uid, $uid],
        );

        $pending = $this->rows(
            "SELECT c.id, c.nomi, e.holat FROM kursga_yozilishlar e INNER JOIN kurslar c ON c.id = e.kurs_id
             WHERE e.talaba_id = ? AND e.holat = 'pending'",
            [$uid],
        );

        return $this->json([
            'courses' => $courses,
            'pending' => $pending,
            'stats' => [
                'testlar' => (int) $stats['testlar'],
                'ortacha' => round((float) $stats['ortacha'], 1),
                'topshiriqlar' => (int) $stats['topshiriqlar'],
                'galabalar' => (int) $stats['galabalar'],
            ],
            'live' => $live,
            'deadlines' => $deadlines,
        ]);
    }

    // ───────────────────────────── Kurslar ─────────────────────────────

    #[Route('/courses/{id}/enroll', methods: ['POST'])]
    public function enroll(int $id): JsonResponse
    {
        $uid = $this->uid();
        $course = $this->row("SELECT id, narx FROM kurslar WHERE id = ? AND holat = 'approved'", [$id], 'Kurs topilmadi.');
        $current = $this->db->fetchOne('SELECT holat FROM kursga_yozilishlar WHERE talaba_id = ? AND kurs_id = ?', [$uid, $id]);
        if (in_array($current, ['active', 'completed'], true)) {
            return $this->ok(['holat' => $current, 'message' => 'Siz bu kursga allaqachon yozilgansiz.']);
        }

        if ((float) $course['narx'] > 0) {
            // Pullik kurs: to'lov buyurtmasi yaratiladi, kurs faqat to'lov tasdiqlangach ochiladi.
            $provider = $this->payments->provider();
            if ($provider === 'none') {
                throw new ConflictHttpException('To‘lov tizimi hali sozlanmagan. Administrator bilan bog‘laning.');
            }
            $paymentId = $this->payments->pendingOrder($uid, $id, (float) $course['narx']);

            return $this->ok(['holat' => 'payment', 'paymentId' => $paymentId, 'summa' => (float) $course['narx'], 'provider' => $provider]);
        }

        $this->db->executeStatement(
            "INSERT INTO kursga_yozilishlar (talaba_id, kurs_id, holat) VALUES (?, ?, 'pending')
             ON DUPLICATE KEY UPDATE holat = IF(holat = 'cancelled', 'pending', holat)",
            [$uid, $id],
        );

        return $this->ok(['holat' => 'pending', 'message' => 'Ariza yuborildi. Administrator o‘qituvchi biriktirgach kurs ochiladi.']);
    }

    /** Click to'lov sahifasiga o'tish havolasi. Summa bazadagi buyurtmadan olinadi. */
    #[Route('/payments/{id}/checkout', methods: ['POST'])]
    public function checkout(int $id): JsonResponse
    {
        $p = $this->row(
            "SELECT p.id, p.summa, c.holat AS kurs_holati FROM tolovlar p INNER JOIN kurslar c ON c.id = p.kurs_id
             WHERE p.id = ? AND p.talaba_id = ? AND p.holat = 'pending' AND p.tolov_xizmati = 'Click'",
            [$id, $this->uid()],
            'To‘lov buyurtmasi topilmadi.',
        );
        if ($p['kurs_holati'] !== 'approved' || !$this->payments->clickConfigured()) {
            throw new ConflictHttpException('Hozir bu kurs uchun to‘lov qabul qilinmaydi.');
        }

        return $this->ok(['url' => $this->payments->checkoutUrl((int) $p['id'], (float) $p['summa'])]);
    }

    /** To'lov holati — Click'dan qaytgach natija sahifasi shu bilan tekshiradi. */
    #[Route('/payments/{id}', methods: ['GET'])]
    public function payment(int $id): JsonResponse
    {
        $p = $this->row(
            'SELECT p.id, p.kurs_id, p.summa, p.holat, p.tolov_xizmati, p.tashqi_tolov_id, p.yaratilgan_vaqt, p.tolangan_vaqt, c.nomi AS kurs
             FROM tolovlar p INNER JOIN kurslar c ON c.id = p.kurs_id WHERE p.id = ? AND p.talaba_id = ?',
            [$id, $this->uid()],
            'To‘lov topilmadi.',
        );

        return $this->json(['payment' => self::num($p, ['id', 'kurs_id'], ['summa'])]);
    }

    /** Sinov to'lovi: faqat Click sozlanmagan va PAYMENT_TEST_MODE=1 bo'lsa ishlaydi (pul yechilmaydi). */
    #[Route('/payments/{id}/confirm', methods: ['POST'])]
    public function confirmPayment(int $id): JsonResponse
    {
        if (!$this->payments->testModeAllowed()) {
            throw new AccessDeniedHttpException('Sinov to‘lovi o‘chirilgan. Click orqali to‘lang.');
        }
        $uid = $this->uid();
        $this->db->transactional(function () use ($id, $uid, &$p): void {
            $p = $this->db->fetchAssociative(
                "SELECT id, talaba_id, kurs_id, summa FROM tolovlar WHERE id = ? AND talaba_id = ? AND holat = 'pending' AND tolov_xizmati = 'test' FOR UPDATE",
                [$id, $uid],
            );
            if (!$p) {
                throw new NotFoundHttpException('To‘lov topilmadi.');
            }
            $this->payments->markPaid($p, 'TEST-' . strtoupper(bin2hex(random_bytes(6))));
        });

        return $this->ok(['kursId' => (int) $p['kurs_id']]);
    }

    #[Route('/courses/{id}', methods: ['GET'])]
    public function course(int $id): JsonResponse
    {
        $uid = $this->uid();
        if (!$this->learning->isEnrolled($uid, $id)) {
            throw new AccessDeniedHttpException('Siz bu kursga yozilmagansiz yoki arizangiz hali tasdiqlanmagan.');
        }
        $course = $this->row(
            "SELECT c.id, c.nomi, c.tavsif, c.toifa, CONCAT(u.ism,' ',u.familiya) AS oqituvchi
             FROM kurslar c INNER JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id WHERE c.id = ?",
            [$id],
        );
        $progress = $this->learning->courseProgress($uid, $id);
        $projects = $this->rows(
            'SELECT v.id, v.nomi, v.maksimal_ball, j.holat AS javob_holati, j.ball
             FROM vazifalar v LEFT JOIN topshiriq_javoblari j ON j.vazifa_id = v.id AND j.talaba_id = ?
             WHERE v.kurs_id = ? AND v.majburiy = 1 ORDER BY v.id',
            [$uid, $id],
        );

        return $this->json([
            'course' => $course,
            'lessons' => $progress,
            'summary' => $this->learning->summary($progress),
            'projects' => $projects,
            'passPercent' => LearningService::PASS_PERCENT,
        ]);
    }

    #[Route('/lessons/{id}', methods: ['GET'])]
    public function lesson(int $id): JsonResponse
    {
        $uid = $this->uid();
        $lesson = $this->row(
            "SELECT d.id, d.kurs_id, d.nomi, d.tavsif, d.video_manzili, d.mazmun_fayli, d.tartib_raqami, c.nomi AS kurs
             FROM darslar d INNER JOIN kurslar c ON c.id = d.kurs_id
             WHERE d.id = ? AND d.holat = 'published'",
            [$id],
            'Dars topilmadi.',
        );
        $courseId = (int) $lesson['kurs_id'];
        if (!$this->learning->isEnrolled($uid, $courseId)) {
            throw new AccessDeniedHttpException('Siz bu kursga yozilmagansiz.');
        }
        $progress = $this->learning->courseProgress($uid, $courseId);
        $state = null;
        $prev = $next = null;
        foreach ($progress as $i => $p) {
            if ($p['id'] === $id) {
                $state = $p;
                $prev = $progress[$i - 1] ?? null;
                $next = $progress[$i + 1] ?? null;
            }
        }
        if (!$state || !$state['ochiq']) {
            throw new AccessDeniedHttpException('Bu mavzu hozircha qulflangan. Avval oldingi mavzu testidan kamida 90% oling.');
        }

        $video = $this->videoInfo($lesson['video_manzili']);
        $materials = self::num($this->rows(
            'SELECT id, asl_fayl_nomi, yuklangan_vaqt FROM dars_materiallari WHERE dars_id = ? ORDER BY id DESC',
            [$id],
        ), ['id']);
        $assignments = $this->rows(
            'SELECT v.id, v.nomi, v.majburiy, v.topshirish_muddati, j.holat AS javob_holati, j.ball
             FROM vazifalar v LEFT JOIN topshiriq_javoblari j ON j.vazifa_id = v.id AND j.talaba_id = ?
             WHERE v.dars_id = ? ORDER BY v.majburiy DESC, v.id',
            [$uid, $id],
        );

        return $this->json([
            'lesson' => [
                'id' => (int) $lesson['id'],
                'kursId' => $courseId,
                'kurs' => $lesson['kurs'],
                'nomi' => $lesson['nomi'],
                'tavsif' => $lesson['tavsif'],
                'tartibRaqami' => (int) $lesson['tartib_raqami'],
                'video' => $video,
                'html' => $this->files->lessonHtml($lesson['mazmun_fayli']),
            ],
            'state' => $state,
            'materials' => $materials,
            'assignments' => $assignments,
            'prev' => $prev ? ['id' => $prev['id'], 'nomi' => $prev['nomi']] : null,
            'next' => $next ? ['id' => $next['id'], 'nomi' => $next['nomi'], 'ochiq' => $next['ochiq']] : null,
            'lessons' => array_map(static fn ($p) => [
                'id' => $p['id'], 'nomi' => $p['nomi'], 'ochiq' => $p['ochiq'], 'otdi' => $p['otdi'], 'foiz' => $p['foiz'],
            ], $progress),
        ]);
    }

    // ───────────────────────────── Testlar ─────────────────────────────

    #[Route('/tests', methods: ['GET'])]
    public function tests(): JsonResponse
    {
        $uid = $this->uid();
        $tests = self::num($this->rows(
            "SELECT t.id, t.nomi, t.kurs_id, t.dars_id, t.vaqt_chegarasi_daqiqa, t.savol_uchun_ball, c.nomi AS kurs, d.tartib_raqami,
                    (SELECT COUNT(*) FROM test_savollari q WHERE q.sinov_id = t.id) AS savollar_soni,
                    (SELECT MAX(a.ball) FROM test_urinishlari a WHERE a.sinov_id = t.id AND a.talaba_id = :u AND a.yakunlangan_vaqt IS NOT NULL) AS eng_yuqori,
                    (SELECT COUNT(*) FROM test_urinishlari a WHERE a.sinov_id = t.id AND a.talaba_id = :u AND a.yakunlangan_vaqt IS NOT NULL) AS urinishlar
             FROM testlar t
             INNER JOIN kurslar c ON c.id = t.kurs_id AND c.holat = 'approved'
             INNER JOIN kursga_yozilishlar e ON e.kurs_id = t.kurs_id AND e.talaba_id = :u AND e.holat IN ('active','completed')
             LEFT JOIN darslar d ON d.id = t.dars_id
             WHERE t.holat = 'published'
             ORDER BY c.id, COALESCE(d.tartib_raqami, 0), t.id",
            ['u' => $uid],
        ), ['id', 'kurs_id', 'dars_id', 'vaqt_chegarasi_daqiqa', 'savollar_soni', 'urinishlar', 'tartib_raqami'], ['savol_uchun_ball', 'eng_yuqori']);

        // Qulflangan mavzu testlarini belgilash
        $open = [];
        foreach (array_unique(array_column($tests, 'kurs_id')) as $cid) {
            foreach ($this->learning->courseProgress($uid, (int) $cid) as $p) {
                $open[$p['id']] = $p['ochiq'];
            }
        }
        foreach ($tests as &$t) {
            $t['max'] = $t['savollar_soni'] * $t['savol_uchun_ball'];
            $t['foiz'] = $t['max'] > 0 && $t['eng_yuqori'] !== null ? round($t['eng_yuqori'] / $t['max'] * 100, 1) : null;
            $t['ochiq'] = $t['dars_id'] === null || ($open[$t['dars_id']] ?? false);
        }
        unset($t);

        return $this->json(['tests' => $tests]);
    }

    #[Route('/tests/{id}', methods: ['GET'])]
    public function startTest(int $id, Request $request): JsonResponse
    {
        $uid = $this->uid();
        $test = $this->accessibleTest($uid, $id);
        $duelId = $request->query->getInt('duel');
        if ($duelId) {
            $this->activeDuel($uid, $id, $duelId);
        }

        // Taymer serverda saqlanadi: sahifani yangilash vaqtni qayta boshlamaydi.
        $session = $request->getSession();
        $key = sprintf('test_%d_%d_%d', $uid, $id, $duelId);
        if (!$session->has($key)) {
            $session->set($key, time());
        }
        $limit = max(1, (int) $test['vaqt_chegarasi_daqiqa']) * 60;
        $remaining = max(0, $limit - (time() - (int) $session->get($key)));
        if ($remaining === 0) {
            // Vaqti o'tib ketgan eski sessiya — yangidan boshlaymiz.
            $session->set($key, time());
            $remaining = $limit;
        }

        $questions = $this->rows('SELECT id, savol_matni FROM test_savollari WHERE sinov_id = ? ORDER BY tartib_raqami, id', [$id]);
        $options = $this->rows(
            'SELECT o.savol_id, o.variant_harfi, o.variant_matni FROM test_variantlari o
             INNER JOIN test_savollari q ON q.id = o.savol_id WHERE q.sinov_id = ? ORDER BY o.variant_harfi',
            [$id],
        );
        $byQ = [];
        foreach ($options as $o) {
            $byQ[(int) $o['savol_id']][] = ['harf' => $o['variant_harfi'], 'matn' => $o['variant_matni']];
        }

        return $this->json([
            'test' => [
                'id' => (int) $test['id'],
                'nomi' => $test['nomi'],
                'kurs' => $test['kurs'],
                'kursId' => (int) $test['kurs_id'],
                'darsId' => $test['dars_id'] ? (int) $test['dars_id'] : null,
                'vaqt' => (int) $test['vaqt_chegarasi_daqiqa'],
                'savolUchunBall' => (float) $test['savol_uchun_ball'],
            ],
            'remaining' => $remaining,
            'questions' => array_map(static fn ($q) => [
                'id' => (int) $q['id'],
                'matn' => $q['savol_matni'],
                'variantlar' => $byQ[(int) $q['id']] ?? [],
            ], $questions),
        ]);
    }

    #[Route('/tests/{id}/submit', methods: ['POST'])]
    public function submitTest(int $id, Request $request): JsonResponse
    {
        $uid = $this->uid();
        $test = $this->accessibleTest($uid, $id);
        $data = $this->input($request);
        $answers = is_array($data['answers'] ?? null) ? $data['answers'] : [];
        $duelId = (int) ($data['duel'] ?? 0);

        $correct = [];
        foreach ($this->rows(
            'SELECT q.id, o.variant_harfi FROM test_savollari q
             INNER JOIN test_variantlari o ON o.savol_id = q.id AND o.javob_togri = 1 WHERE q.sinov_id = ?',
            [$id],
        ) as $r) {
            $correct[(int) $r['id']] = $r['variant_harfi'];
        }
        $questionCount = (int) $this->db->fetchOne('SELECT COUNT(*) FROM test_savollari WHERE sinov_id = ?', [$id]);
        if ($questionCount === 0) {
            throw new BadRequestHttpException('Bu testda savollar yo‘q.');
        }

        $perQ = (float) $test['savol_uchun_ball'];
        $score = 0.0;
        $right = 0;
        $review = [];
        foreach ($correct as $qid => $letter) {
            $chosen = strtoupper((string) ($answers[$qid] ?? $answers[(string) $qid] ?? ''));
            $ok = $chosen !== '' && $chosen === $letter;
            if ($ok) {
                $score += $perQ;
                $right++;
            }
            $review[$qid] = ['tanlangan' => $chosen ?: null, 'togri' => $letter, 'ok' => $ok];
        }

        $attemptId = $this->db->transactional(function () use ($id, $uid, $score, $duelId): int {
            $this->db->executeStatement(
                'INSERT INTO test_urinishlari (sinov_id, talaba_id, ball, yakunlangan_vaqt) VALUES (?, ?, ?, NOW())',
                [$id, $uid, $score],
            );
            $attemptId = (int) $this->db->lastInsertId();

            if ($duelId) {
                $d = $this->db->fetchAssociative(
                    'SELECT * FROM bellashuvlar WHERE id = ? AND sinov_id = ? AND (boshlovchi_id = ? OR raqib_id = ?) FOR UPDATE',
                    [$duelId, $id, $uid, $uid],
                );
                if (!$d || $d['holat'] !== 'accepted') {
                    throw new ConflictHttpException('Bellashuv ishlashga ochiq emas.');
                }
                $isChallenger = (int) $d['boshlovchi_id'] === $uid;
                $own = $isChallenger ? $d['boshlovchi_balli'] : $d['raqib_balli'];
                $other = $isChallenger ? $d['raqib_balli'] : $d['boshlovchi_balli'];
                if ($own !== null) {
                    throw new ConflictHttpException('Siz bu bellashuv testini topshirib bo‘lgansiz.');
                }
                $set = [$isChallenger ? 'boshlovchi_balli' : 'raqib_balli' => $score];
                if ($other !== null) {
                    $otherId = $isChallenger ? (int) $d['raqib_id'] : (int) $d['boshlovchi_id'];
                    $set['holat'] = 'completed';
                    $set['yakunlangan_vaqt'] = date('Y-m-d H:i:s');
                    $set['golib_id'] = $score > (float) $other ? $uid : ($score < (float) $other ? $otherId : null);
                }
                $this->db->update('bellashuvlar', $set, ['id' => $duelId]);
            }

            return $attemptId;
        });

        $request->getSession()->remove(sprintf('test_%d_%d_%d', $uid, $id, $duelId));

        $max = $questionCount * $perQ;
        $percent = $max > 0 ? round($score / $max * 100, 1) : 0;
        $passed = $percent >= LearningService::PASS_PERCENT;
        $nextLesson = null;
        if ($test['dars_id'] && $passed) {
            $progress = $this->learning->courseProgress($uid, (int) $test['kurs_id']);
            foreach ($progress as $i => $p) {
                if ($p['id'] === (int) $test['dars_id'] && isset($progress[$i + 1])) {
                    $nextLesson = ['id' => $progress[$i + 1]['id'], 'nomi' => $progress[$i + 1]['nomi']];
                }
            }
        }

        return $this->json([
            'attemptId' => $attemptId,
            'ball' => $score,
            'max' => $max,
            'togri' => $right,
            'jami' => $questionCount,
            'foiz' => $percent,
            'otdi' => $passed,
            'review' => $review,
            'nextLesson' => $nextLesson,
            'kursId' => (int) $test['kurs_id'],
        ]);
    }

    // ───────────────────────────── Vazifalar ─────────────────────────────

    #[Route('/assignments', methods: ['GET'])]
    public function assignments(): JsonResponse
    {
        $uid = $this->uid();
        $rows = self::num($this->rows(
            "SELECT v.id, v.nomi, v.topshiriq_matni, v.topshirish_muddati, v.maksimal_ball, v.majburiy, v.kurs_id, c.nomi AS kurs,
                    d.nomi AS dars, j.id AS javob_id, j.holat AS javob_holati, j.ball, j.oqituvchi_izohi, j.talaba_izohi,
                    j.yuborilgan_vaqt, j.fayl_manzili IS NOT NULL AS fayl_bor
             FROM vazifalar v
             INNER JOIN kurslar c ON c.id = v.kurs_id
             INNER JOIN kursga_yozilishlar e ON e.kurs_id = v.kurs_id AND e.talaba_id = :u AND e.holat IN ('active','completed')
             LEFT JOIN darslar d ON d.id = v.dars_id
             LEFT JOIN topshiriq_javoblari j ON j.vazifa_id = v.id AND j.talaba_id = :u
             ORDER BY (j.id IS NULL) DESC, v.topshirish_muddati IS NULL, v.topshirish_muddati, v.id",
            ['u' => $uid],
        ), ['id', 'kurs_id', 'majburiy', 'javob_id', 'fayl_bor'], ['maksimal_ball', 'ball']);

        return $this->json(['assignments' => $rows]);
    }

    #[Route('/assignments/{id}/submit', methods: ['POST'])]
    public function submitAssignment(int $id, Request $request): JsonResponse
    {
        $uid = $this->uid();
        $a = $this->row('SELECT id, kurs_id, topshirish_muddati FROM vazifalar WHERE id = ?', [$id], 'Vazifa topilmadi.');
        if (!$this->learning->isEnrolled($uid, (int) $a['kurs_id'])) {
            throw new AccessDeniedHttpException('Siz bu kursga yozilmagansiz.');
        }
        $existing = $this->db->fetchAssociative('SELECT id, holat, fayl_manzili FROM topshiriq_javoblari WHERE vazifa_id = ? AND talaba_id = ?', [$id, $uid]);
        if ($existing && $existing['holat'] === 'reviewed') {
            throw new ConflictHttpException('Vazifa allaqachon baholangan, qayta yuborib bo‘lmaydi.');
        }

        $note = $this->str($request->request->all(), 'izoh', 3000, false, 'Izoh');
        $file = $request->files->get('fayl');
        if (!$file && !$note) {
            throw new BadRequestHttpException('Fayl yuklang yoki javob matnini yozing.');
        }
        $path = $file ? $this->files->store($file, 'submissions', FileStorage::DOCUMENTS, 20) : null;
        $late = $a['topshirish_muddati'] && strtotime($a['topshirish_muddati']) < time();
        $holat = $late ? 'late' : 'submitted';

        if ($existing) {
            if ($path) {
                $this->files->delete($existing['fayl_manzili']);
            }
            $this->db->executeStatement(
                'UPDATE topshiriq_javoblari SET fayl_manzili = COALESCE(?, fayl_manzili), talaba_izohi = ?, holat = ?, yuborilgan_vaqt = NOW() WHERE id = ?',
                [$path, $note, $holat, $existing['id']],
            );
        } else {
            $this->db->insert('topshiriq_javoblari', [
                'vazifa_id' => $id, 'talaba_id' => $uid, 'fayl_manzili' => $path, 'talaba_izohi' => $note, 'holat' => $holat,
            ]);
        }

        return $this->ok(['holat' => $holat]);
    }

    // ───────────────────────────── Jonli darslar va yangiliklar ─────────────────────────────

    #[Route('/live', methods: ['GET'])]
    public function live(): JsonResponse
    {
        return $this->json(['sessions' => $this->rows(
            "SELECT j.id, j.sarlavha, j.platforma, j.uchrashuv_manzili, j.boshlanish_vaqti, j.tavsif, c.nomi AS kurs,
                    CONCAT(u.ism,' ',u.familiya) AS oqituvchi
             FROM jonli_darslar j
             INNER JOIN kursga_yozilishlar e ON e.kurs_id = j.kurs_id AND e.talaba_id = ? AND e.holat IN ('active','completed')
             INNER JOIN kurslar c ON c.id = j.kurs_id
             INNER JOIN foydalanuvchilar u ON u.id = j.oqituvchi_id
             WHERE j.holat = 'scheduled'
             ORDER BY j.boshlanish_vaqti >= NOW() DESC, ABS(TIMESTAMPDIFF(MINUTE, NOW(), j.boshlanish_vaqti))",
            [$this->uid()],
        )]);
    }

    #[Route('/news', methods: ['GET'])]
    public function news(): JsonResponse
    {
        return $this->json(['news' => $this->rows(
            "SELECT n.id, n.sarlavha, n.matn, n.yaratilgan_vaqt, c.nomi AS kurs, CONCAT(u.ism,' ',u.familiya) AS muallif
             FROM kurs_yangiliklari n
             INNER JOIN kursga_yozilishlar e ON e.kurs_id = n.kurs_id AND e.talaba_id = ? AND e.holat IN ('active','completed')
             INNER JOIN kurslar c ON c.id = n.kurs_id
             INNER JOIN foydalanuvchilar u ON u.id = n.oqituvchi_id
             WHERE n.holat = 'published' ORDER BY n.yaratilgan_vaqt DESC",
            [$this->uid()],
        )]);
    }

    // ───────────────────────────── Reyting va bellashuvlar ─────────────────────────────

    #[Route('/rating', methods: ['GET'])]
    public function rating(): JsonResponse
    {
        $rows = self::num($this->rows(
            "SELECT u.id, CONCAT(u.ism,' ',u.familiya) AS ism,
                    COALESCE(SUM(b.eng_yuqori),0) AS ball, COUNT(b.sinov_id) AS testlar,
                    (SELECT COUNT(*) FROM bellashuvlar d WHERE d.golib_id = u.id) AS galabalar
             FROM foydalanuvchilar u
             LEFT JOIN (SELECT talaba_id, sinov_id, MAX(ball) AS eng_yuqori FROM test_urinishlari
                        WHERE yakunlangan_vaqt IS NOT NULL GROUP BY talaba_id, sinov_id) b ON b.talaba_id = u.id
             WHERE u.rol = 'student' AND u.holat = 'active'
             GROUP BY u.id, u.ism, u.familiya
             ORDER BY ball DESC, galabalar DESC, u.id LIMIT 100",
        ), ['id', 'testlar', 'galabalar'], ['ball']);

        return $this->json(['rating' => $rows, 'me' => $this->uid()]);
    }

    #[Route('/duels', methods: ['GET'])]
    public function duels(): JsonResponse
    {
        $uid = $this->uid();
        $duels = self::num($this->rows(
            "SELECT d.id, d.sinov_id, d.holat, d.boshlovchi_id, d.raqib_id, d.golib_id, d.boshlovchi_balli, d.raqib_balli,
                    d.yaratilgan_vaqt, t.nomi AS test, c.nomi AS kurs,
                    CONCAT(b.ism,' ',b.familiya) AS boshlovchi, CONCAT(r.ism,' ',r.familiya) AS raqib
             FROM bellashuvlar d
             INNER JOIN testlar t ON t.id = d.sinov_id
             INNER JOIN kurslar c ON c.id = d.kurs_id
             INNER JOIN foydalanuvchilar b ON b.id = d.boshlovchi_id
             INNER JOIN foydalanuvchilar r ON r.id = d.raqib_id
             WHERE d.boshlovchi_id = :u OR d.raqib_id = :u
             ORDER BY d.yaratilgan_vaqt DESC",
            ['u' => $uid],
        ), ['id', 'sinov_id', 'boshlovchi_id', 'raqib_id', 'golib_id'], ['boshlovchi_balli', 'raqib_balli']);

        $classmates = self::num($this->rows(
            "SELECT DISTINCT u.id, CONCAT(u.ism,' ',u.familiya) AS ism, e2.kurs_id
             FROM kursga_yozilishlar e1
             INNER JOIN kursga_yozilishlar e2 ON e2.kurs_id = e1.kurs_id AND e2.talaba_id <> e1.talaba_id AND e2.holat IN ('active','completed')
             INNER JOIN foydalanuvchilar u ON u.id = e2.talaba_id AND u.holat = 'active'
             WHERE e1.talaba_id = ? AND e1.holat IN ('active','completed')",
            [$uid],
        ), ['id', 'kurs_id']);

        $tests = self::num($this->rows(
            "SELECT t.id, t.nomi, t.kurs_id, c.nomi AS kurs FROM testlar t
             INNER JOIN kurslar c ON c.id = t.kurs_id
             INNER JOIN kursga_yozilishlar e ON e.kurs_id = t.kurs_id AND e.talaba_id = ? AND e.holat IN ('active','completed')
             WHERE t.holat = 'published' ORDER BY t.kurs_id, t.id",
            [$uid],
        ), ['id', 'kurs_id']);

        return $this->json(['duels' => $duels, 'classmates' => $classmates, 'tests' => $tests, 'me' => $uid]);
    }

    #[Route('/duels', methods: ['POST'])]
    public function createDuel(Request $request): JsonResponse
    {
        $uid = $this->uid();
        $data = $this->input($request);
        $opponent = (int) ($data['raqibId'] ?? 0);
        $testId = (int) ($data['testId'] ?? 0);
        if ($opponent === $uid || $opponent <= 0) {
            throw new BadRequestHttpException('Raqibni tanlang.');
        }
        $test = $this->accessibleTest($uid, $testId);
        if (!$this->learning->isEnrolled($opponent, (int) $test['kurs_id'])) {
            throw new BadRequestHttpException('Raqib shu kursda o‘qimaydi.');
        }
        $this->db->insert('bellashuvlar', [
            'kurs_id' => $test['kurs_id'], 'sinov_id' => $testId, 'boshlovchi_id' => $uid, 'raqib_id' => $opponent, 'holat' => 'pending',
        ]);

        return $this->ok([], 201);
    }

    #[Route('/duels/{id}/{action}', requirements: ['action' => 'accept|decline'], methods: ['POST'])]
    public function answerDuel(int $id, string $action): JsonResponse
    {
        $n = $this->db->executeStatement(
            "UPDATE bellashuvlar SET holat = ? WHERE id = ? AND raqib_id = ? AND holat = 'pending'",
            [$action === 'accept' ? 'accepted' : 'declined', $id, $this->uid()],
        );
        if (!$n) {
            throw new NotFoundHttpException('Taklif topilmadi.');
        }

        return $this->ok();
    }

    // ───────────────────────────── Yordamchilar ─────────────────────────────

    private function myCourses(int $uid): array
    {
        return self::num($this->rows(
            "SELECT c.id, c.nomi, c.toifa, c.tavsif, e.holat, CONCAT(u.ism,' ',u.familiya) AS oqituvchi
             FROM kursga_yozilishlar e
             INNER JOIN kurslar c ON c.id = e.kurs_id AND c.holat = 'approved'
             INNER JOIN foydalanuvchilar u ON u.id = COALESCE(e.oqituvchi_id, c.oqituvchi_id)
             WHERE e.talaba_id = ? AND e.holat IN ('active','completed')
             ORDER BY e.yozilgan_vaqt DESC",
            [$uid],
        ), ['id']);
    }

    private function accessibleTest(int $uid, int $testId): array
    {
        $test = $this->row(
            "SELECT t.*, c.nomi AS kurs FROM testlar t INNER JOIN kurslar c ON c.id = t.kurs_id
             WHERE t.id = ? AND t.holat = 'published'",
            [$testId],
            'Test topilmadi.',
        );
        if (!$this->learning->isEnrolled($uid, (int) $test['kurs_id'])) {
            throw new AccessDeniedHttpException('Bu testni ishlash huquqingiz yo‘q.');
        }
        if ($test['dars_id']) {
            $state = $this->learning->lessonState($uid, (int) $test['kurs_id'], (int) $test['dars_id']);
            if (!$state || !$state['ochiq']) {
                throw new AccessDeniedHttpException('Bu mavzu qulflangan. Avval oldingi mavzu testidan kamida 90% oling.');
            }
        }

        return $test;
    }

    private function activeDuel(int $uid, int $testId, int $duelId): array
    {
        $d = $this->row(
            'SELECT * FROM bellashuvlar WHERE id = ? AND sinov_id = ? AND (boshlovchi_id = ? OR raqib_id = ?)',
            [$duelId, $testId, $uid, $uid],
            'Bellashuv topilmadi.',
        );
        if ($d['holat'] !== 'accepted') {
            throw new ConflictHttpException('Bellashuv hali boshlanmagan yoki yakunlangan.');
        }
        $own = (int) $d['boshlovchi_id'] === $uid ? $d['boshlovchi_balli'] : $d['raqib_balli'];
        if ($own !== null) {
            throw new ConflictHttpException('Siz bu bellashuv testini topshirib bo‘lgansiz.');
        }

        return $d;
    }

    private function videoInfo(?string $url): ?array
    {
        if (!$url) {
            return null;
        }
        if (str_starts_with($url, 'fayl:')) {
            return ['type' => 'file', 'src' => '/api/files/video/' . basename(substr($url, 5))];
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return ['type' => 'youtube', 'src' => 'https://www.youtube-nocookie.com/embed/' . $m[1]];
        }

        return ['type' => 'link', 'src' => $url];
    }
}
