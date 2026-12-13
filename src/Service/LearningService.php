<?php

declare(strict_types=1);

namespace App\Service;

use Doctrine\DBAL\Connection;

/**
 * Talabaning kursdagi o'zlashtirishi va kirish huquqlari.
 *
 * Qoida (eski loyihadagidek): keyingi mavzu faqat oldingi mavzu testidan
 * kamida 90% natija olingandan keyin ochiladi.
 */
final class LearningService
{
    public const PASS_PERCENT = 90.0;

    public function __construct(private readonly Connection $db)
    {
    }

    public function isEnrolled(int $studentId, int $courseId): bool
    {
        return (bool) $this->db->fetchOne(
            "SELECT 1 FROM kursga_yozilishlar e
             INNER JOIN kurslar c ON c.id = e.kurs_id
             WHERE e.talaba_id = ? AND e.kurs_id = ? AND e.holat IN ('active','completed') AND c.holat = 'approved'",
            [$studentId, $courseId],
        );
    }

    /** Kursni o'qituvchi boshqara oladimi: egasi yoki admin biriktirgan o'qituvchi. */
    public function teacherCanManage(int $teacherId, int $courseId): bool
    {
        return (bool) $this->db->fetchOne(
            'SELECT 1 FROM kurslar c
             WHERE c.id = ? AND (c.oqituvchi_id = ? OR EXISTS (
                SELECT 1 FROM kurs_oqituvchilari ko WHERE ko.kurs_id = c.id AND ko.oqituvchi_id = ?))',
            [$courseId, $teacherId, $teacherId],
        );
    }

    /** @return int[] */
    public function teacherCourseIds(int $teacherId): array
    {
        return array_map('intval', $this->db->fetchFirstColumn(
            'SELECT c.id FROM kurslar c
             WHERE c.oqituvchi_id = ? OR EXISTS (
                SELECT 1 FROM kurs_oqituvchilari ko WHERE ko.kurs_id = c.id AND ko.oqituvchi_id = ?)',
            [$teacherId, $teacherId],
        ));
    }

    /**
     * Har bir e'lon qilingan dars uchun: testi, eng yuqori natija, foiz, ochiq/yopiqligi.
     *
     * @return list<array<string, mixed>>
     */
    public function courseProgress(int $studentId, int $courseId): array
    {
        $lessons = $this->db->fetchAllAssociative(
            "SELECT id, nomi, tavsif, tartib_raqami, video_manzili, mazmun_fayli
             FROM darslar WHERE kurs_id = ? AND holat = 'published'
             ORDER BY tartib_raqami ASC, id ASC",
            [$courseId],
        );

        $tests = $this->db->fetchAllAssociative(
            "SELECT t.id, t.dars_id, t.nomi, t.savol_uchun_ball, t.vaqt_chegarasi_daqiqa,
                    COUNT(DISTINCT q.id) AS savollar_soni,
                    (SELECT MAX(a.ball) FROM test_urinishlari a
                      WHERE a.sinov_id = t.id AND a.talaba_id = ? AND a.yakunlangan_vaqt IS NOT NULL) AS eng_yuqori_ball
             FROM testlar t
             LEFT JOIN test_savollari q ON q.sinov_id = t.id
             WHERE t.kurs_id = ? AND t.holat = 'published' AND t.dars_id IS NOT NULL
             GROUP BY t.id, t.dars_id, t.nomi, t.savol_uchun_ball, t.vaqt_chegarasi_daqiqa
             ORDER BY t.id ASC",
            [$studentId, $courseId],
        );

        $testByLesson = [];
        foreach ($tests as $t) {
            $testByLesson[(int) $t['dars_id']] ??= $t;
        }

        $result = [];
        $nextOpen = true;
        foreach ($lessons as $lesson) {
            $lessonId = (int) $lesson['id'];
            $test = $testByLesson[$lessonId] ?? null;
            $count = $test ? (int) $test['savollar_soni'] : 0;
            $max = $test ? $count * (float) $test['savol_uchun_ball'] : 0.0;
            $best = $test && $test['eng_yuqori_ball'] !== null ? (float) $test['eng_yuqori_ball'] : null;
            $percent = $max > 0 && $best !== null ? round($best / $max * 100, 1) : null;
            // Testi bo'lmagan mavzu keyingisini to'smaydi.
            $passed = $test === null || $count === 0 || ($percent !== null && $percent >= self::PASS_PERCENT);

            $result[] = [
                'id' => $lessonId,
                'nomi' => $lesson['nomi'],
                'tavsif' => $lesson['tavsif'],
                'tartibRaqami' => (int) $lesson['tartib_raqami'],
                'hasVideo' => !empty($lesson['video_manzili']),
                'hasContent' => !empty($lesson['mazmun_fayli']),
                'test' => $test ? [
                    'id' => (int) $test['id'],
                    'nomi' => $test['nomi'],
                    'savollarSoni' => $count,
                    'vaqt' => (int) $test['vaqt_chegarasi_daqiqa'],
                ] : null,
                'maxBall' => $max,
                'engYuqoriBall' => $best,
                'foiz' => $percent,
                'otdi' => $passed && $test !== null && $percent !== null,
                'ochiq' => $nextOpen,
            ];

            $nextOpen = $nextOpen && $passed;
        }

        return $result;
    }

    /** @return array{total:int, passed:int, percent:int} */
    public function summary(array $progress): array
    {
        $total = count($progress);
        $passed = count(array_filter($progress, static fn ($p) => $p['otdi'] || ($p['test'] === null && $p['ochiq'])));

        return ['total' => $total, 'passed' => $passed, 'percent' => $total > 0 ? (int) round($passed / $total * 100) : 0];
    }

    public function lessonState(int $studentId, int $courseId, int $lessonId): ?array
    {
        foreach ($this->courseProgress($studentId, $courseId) as $p) {
            if ($p['id'] === $lessonId) {
                return $p;
            }
        }

        return null;
    }
}
