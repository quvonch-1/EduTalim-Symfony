<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route('/api/admin', requirements: ['id' => Requirement::DIGITS])]
final class AdminController extends ApiController
{
    #[Route('/dashboard', methods: ['GET'])]
    public function dashboard(): JsonResponse
    {
        $s = $this->db->fetchAssociative(
            "SELECT
              (SELECT COUNT(*) FROM foydalanuvchilar) AS foydalanuvchilar,
              (SELECT COUNT(*) FROM foydalanuvchilar WHERE rol = 'student') AS talabalar,
              (SELECT COUNT(*) FROM foydalanuvchilar WHERE rol = 'teacher') AS oqituvchilar,
              (SELECT COUNT(*) FROM kurslar) AS kurslar,
              (SELECT COUNT(*) FROM kurslar WHERE holat = 'pending') AS kutilayotgan_kurslar,
              (SELECT COUNT(*) FROM oqituvchi_arizalari WHERE holat = 'pending') AS arizalar,
              (SELECT COUNT(*) FROM kursga_yozilishlar WHERE holat = 'pending') AS yozilish_arizalari,
              (SELECT COALESCE(SUM(summa),0) FROM tolovlar WHERE holat = 'paid') AS tushum,
              (SELECT COALESCE(SUM(platforma_ulushi),0) FROM tolovlar WHERE holat = 'paid') AS platforma_ulushi,
              (SELECT COUNT(*) FROM test_urinishlari WHERE yakunlangan_vaqt IS NOT NULL) AS test_urinishlari"
        );
        $growth = $this->rows(
            "SELECT DATE_FORMAT(yaratilgan_vaqt, '%Y-%m') AS oy, COUNT(*) AS soni FROM foydalanuvchilar
             GROUP BY oy ORDER BY oy DESC LIMIT 6"
        );
        $roles = $this->rows('SELECT rol, COUNT(*) AS soni FROM foydalanuvchilar GROUP BY rol');

        return $this->json([
            'stats' => array_map('floatval', $s),
            'growth' => array_reverse($growth),
            'roles' => $roles,
        ]);
    }

    // ───────────────────────────── Foydalanuvchilar ─────────────────────────────

    #[Route('/users', methods: ['GET'])]
    public function users(Request $request): JsonResponse
    {
        $sql = 'SELECT id, ism, familiya, elektron_pochta, rol, holat, yaratilgan_vaqt FROM foydalanuvchilar WHERE 1=1';
        $p = [];
        if ($q = trim((string) $request->query->get('q'))) {
            $sql .= " AND (CONCAT(ism,' ',familiya) LIKE :q OR elektron_pochta LIKE :q)";
            $p['q'] = "%{$q}%";
        }
        if (in_array($rol = $request->query->get('rol'), User::ROLES, true)) {
            $sql .= ' AND rol = :rol';
            $p['rol'] = $rol;
        }

        return $this->json(['users' => self::num($this->rows($sql . ' ORDER BY id DESC', $p), ['id'])]);
    }

    #[Route('/users/{id}', methods: ['PUT'])]
    public function updateUser(int $id, Request $request): JsonResponse
    {
        $target = $this->row('SELECT id, rol FROM foydalanuvchilar WHERE id = ?', [$id], 'Foydalanuvchi topilmadi.');
        if ($id === $this->uid()) {
            throw new BadRequestHttpException('O‘z hisobingiz rolini yoki holatini o‘zgartira olmaysiz.');
        }
        $isSuper = $this->isGranted('ROLE_SUPER_ADMIN');
        $data = $this->input($request);
        $rol = $this->oneOf($data['rol'] ?? $target['rol'], User::ROLES, $target['rol']);
        $holat = $this->oneOf($data['holat'] ?? 'active', User::STATUSES, 'active');

        // Faqat super admin admin/super admin hisoblariga tegina oladi yoki admin tayinlaydi.
        if (!$isSuper && (in_array($target['rol'], ['admin', 'super_admin'], true) || in_array($rol, ['admin', 'super_admin'], true))) {
            throw new AccessDeniedHttpException('Administratorlarni faqat super admin boshqaradi.');
        }
        $this->db->update('foydalanuvchilar', ['rol' => $rol, 'holat' => $holat], ['id' => $id]);

        return $this->ok();
    }

    // ───────────────────────────── Kurslar ─────────────────────────────

    #[Route('/courses', methods: ['GET'])]
    public function courses(): JsonResponse
    {
        $courses = self::num($this->rows(
            "SELECT c.id, c.nomi, c.tavsif, c.toifa, c.narx, c.holat, c.yaratilgan_vaqt, c.oqituvchi_id,
                    CONCAT(u.ism,' ',u.familiya) AS muallif,
                    (SELECT COUNT(*) FROM darslar d WHERE d.kurs_id = c.id) AS darslar,
                    (SELECT COUNT(*) FROM kursga_yozilishlar e WHERE e.kurs_id = c.id AND e.holat IN ('active','completed')) AS talabalar
             FROM kurslar c INNER JOIN foydalanuvchilar u ON u.id = c.oqituvchi_id
             ORDER BY FIELD(c.holat,'pending','approved','draft','rejected','closed'), c.yaratilgan_vaqt DESC"
        ), ['id', 'oqituvchi_id', 'darslar', 'talabalar'], ['narx']);

        $assigned = [];
        foreach ($this->rows(
            "SELECT ko.kurs_id, u.id, CONCAT(u.ism,' ',u.familiya) AS ism FROM kurs_oqituvchilari ko
             INNER JOIN foydalanuvchilar u ON u.id = ko.oqituvchi_id"
        ) as $r) {
            $assigned[(int) $r['kurs_id']][] = ['id' => (int) $r['id'], 'ism' => $r['ism']];
        }
        foreach ($courses as &$c) {
            $c['oqituvchilar'] = $assigned[$c['id']] ?? [];
        }
        unset($c);

        return $this->json(['courses' => $courses, 'teachers' => $this->teachers()]);
    }

    #[Route('/courses/{id}/status', methods: ['POST'])]
    public function courseStatus(int $id, Request $request): JsonResponse
    {
        $holat = $this->input($request)['holat'] ?? '';
        if (!in_array($holat, ['approved', 'rejected', 'closed', 'pending'], true)) {
            throw new BadRequestHttpException('Holat noto‘g‘ri.');
        }
        if (!$this->db->update('kurslar', ['holat' => $holat], ['id' => $id])) {
            $this->row('SELECT id FROM kurslar WHERE id = ?', [$id], 'Kurs topilmadi.');
        }

        return $this->ok();
    }

    #[Route('/courses/{id}/teachers', methods: ['POST'])]
    public function assignTeacher(int $id, Request $request): JsonResponse
    {
        $this->row('SELECT id FROM kurslar WHERE id = ?', [$id], 'Kurs topilmadi.');
        $teacherId = (int) ($this->input($request)['oqituvchiId'] ?? 0);
        $this->assertTeacher($teacherId);
        $this->db->executeStatement(
            'INSERT INTO kurs_oqituvchilari (kurs_id, oqituvchi_id, biriktirgan_id) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE biriktirgan_id = VALUES(biriktirgan_id)',
            [$id, $teacherId, $this->uid()],
        );

        return $this->ok();
    }

    #[Route('/courses/{id}/teachers/{teacherId}', requirements: ['teacherId' => Requirement::DIGITS], methods: ['DELETE'])]
    public function unassignTeacher(int $id, int $teacherId): JsonResponse
    {
        $this->db->delete('kurs_oqituvchilari', ['kurs_id' => $id, 'oqituvchi_id' => $teacherId]);
        $this->db->executeStatement('UPDATE kursga_yozilishlar SET oqituvchi_id = NULL WHERE kurs_id = ? AND oqituvchi_id = ?', [$id, $teacherId]);

        return $this->ok();
    }

    // ───────────────────────────── Kursga yozilish arizalari ─────────────────────────────

    #[Route('/enrollments', methods: ['GET'])]
    public function enrollments(): JsonResponse
    {
        return $this->json([
            'enrollments' => self::num($this->rows(
                "SELECT e.id, e.holat, e.yozilgan_vaqt, e.kurs_id, c.nomi AS kurs, CONCAT(u.ism,' ',u.familiya) AS talaba, u.elektron_pochta,
                        e.oqituvchi_id, CONCAT(t.ism,' ',t.familiya) AS oqituvchi
                 FROM kursga_yozilishlar e
                 INNER JOIN kurslar c ON c.id = e.kurs_id
                 INNER JOIN foydalanuvchilar u ON u.id = e.talaba_id
                 LEFT JOIN foydalanuvchilar t ON t.id = e.oqituvchi_id
                 ORDER BY e.holat = 'pending' DESC, e.yozilgan_vaqt DESC"
            ), ['id', 'kurs_id', 'oqituvchi_id']),
            'teachers' => $this->teachers(),
        ]);
    }

    #[Route('/enrollments/{id}/approve', methods: ['POST'])]
    public function approveEnrollment(int $id, Request $request): JsonResponse
    {
        $e = $this->row('SELECT id, kurs_id FROM kursga_yozilishlar WHERE id = ?', [$id], 'Ariza topilmadi.');
        $teacherId = (int) ($this->input($request)['oqituvchiId'] ?? 0);
        if ($teacherId) {
            $this->assertTeacher($teacherId);
        } else {
            $teacherId = (int) $this->db->fetchOne('SELECT oqituvchi_id FROM kurslar WHERE id = ?', [$e['kurs_id']]);
        }
        $this->db->executeStatement("UPDATE kursga_yozilishlar SET holat = 'active', oqituvchi_id = ? WHERE id = ?", [$teacherId, $id]);

        return $this->ok();
    }

    #[Route('/enrollments/{id}/reject', methods: ['POST'])]
    public function rejectEnrollment(int $id): JsonResponse
    {
        $this->db->executeStatement("UPDATE kursga_yozilishlar SET holat = 'cancelled' WHERE id = ?", [$id]);

        return $this->ok();
    }

    // ───────────────────────────── O'qituvchi arizalari ─────────────────────────────

    #[Route('/applications', methods: ['GET'])]
    public function applications(): JsonResponse
    {
        return $this->json(['applications' => self::num($this->rows(
            "SELECT a.id, a.ariza_izohi, a.holat, a.yaratilgan_vaqt, a.korib_chiqqan_vaqt,
                    u.id AS user_id, CONCAT(u.ism,' ',u.familiya) AS ism, u.elektron_pochta
             FROM oqituvchi_arizalari a INNER JOIN foydalanuvchilar u ON u.id = a.foydalanuvchi_id
             ORDER BY a.holat = 'pending' DESC, a.yaratilgan_vaqt DESC"
        ), ['id', 'user_id'])]);
    }

    #[Route('/applications/{id}/{action}', requirements: ['action' => 'approve|reject'], methods: ['POST'])]
    public function reviewApplication(int $id, string $action): JsonResponse
    {
        $this->db->transactional(function () use ($id, $action): void {
            $a = $this->db->fetchAssociative("SELECT foydalanuvchi_id FROM oqituvchi_arizalari WHERE id = ? AND holat = 'pending' FOR UPDATE", [$id]);
            if (!$a) {
                throw new NotFoundHttpException('Ariza topilmadi yoki ko‘rib chiqilgan.');
            }
            if ($action === 'approve') {
                $this->db->executeStatement("UPDATE foydalanuvchilar SET rol = 'teacher', holat = 'active' WHERE id = ?", [$a['foydalanuvchi_id']]);
            } else {
                // Rad etilgan nomzod oddiy talaba sifatida tizimdan foydalanishi mumkin.
                $this->db->executeStatement("UPDATE foydalanuvchilar SET holat = 'active' WHERE id = ? AND rol = 'student'", [$a['foydalanuvchi_id']]);
            }
            $this->db->executeStatement(
                'UPDATE oqituvchi_arizalari SET holat = ?, korib_chiqqan_id = ?, korib_chiqqan_vaqt = NOW() WHERE id = ?',
                [$action === 'approve' ? 'approved' : 'rejected', $this->uid(), $id],
            );
        });

        return $this->ok();
    }

    // ───────────────────────────── To'lovlar ─────────────────────────────

    #[Route('/payments', methods: ['GET'])]
    public function payments(): JsonResponse
    {
        return $this->json(['payments' => self::num($this->rows(
            "SELECT p.id, p.summa, p.oqituvchi_ulushi, p.platforma_ulushi, p.holat, p.tolov_xizmati, p.tashqi_tolov_id,
                    p.yaratilgan_vaqt, p.tolangan_vaqt, c.nomi AS kurs, CONCAT(u.ism,' ',u.familiya) AS talaba
             FROM tolovlar p INNER JOIN kurslar c ON c.id = p.kurs_id INNER JOIN foydalanuvchilar u ON u.id = p.talaba_id
             ORDER BY p.yaratilgan_vaqt DESC"
        ), ['id'], ['summa', 'oqituvchi_ulushi', 'platforma_ulushi'])]);
    }

    // ───────────────────────────── Universitet fanlari ─────────────────────────────

    #[Route('/subjects', methods: ['GET'])]
    public function subjects(): JsonResponse
    {
        return $this->json([
            'subjects' => self::num($this->rows(
                "SELECT f.*, CONCAT(u.ism,' ',u.familiya) AS oqituvchi FROM fanlar f
                 LEFT JOIN foydalanuvchilar u ON u.id = f.oqituvchi_id ORDER BY f.semestr, f.fan_nomi"
            ), ['id', 'oqituvchi_id', 'semestr']),
            'teachers' => $this->teachers(),
        ]);
    }

    #[Route('/subjects', methods: ['POST'])]
    public function createSubject(Request $request): JsonResponse
    {
        $data = $this->input($request);
        $code = strtoupper($this->str($data, 'fan_kodi', 50, true, 'Fan kodi'));
        if ($this->db->fetchOne('SELECT 1 FROM fanlar WHERE fan_kodi = ?', [$code])) {
            throw new BadRequestHttpException('Bu kodli fan allaqachon mavjud.');
        }
        $teacherId = (int) ($data['oqituvchi_id'] ?? 0);
        if ($teacherId) {
            $this->assertTeacher($teacherId);
        }
        $this->db->insert('fanlar', [
            'fan_nomi' => $this->str($data, 'fan_nomi', 190, true, 'Fan nomi'),
            'fan_kodi' => $code,
            'semestr' => max(1, min(12, (int) ($data['semestr'] ?? 1))),
            'tavsif' => $this->str($data, 'tavsif', 3000, false),
            'oqituvchi_id' => $teacherId ?: null,
            'holat' => 'active',
        ]);

        return $this->ok([], 201);
    }

    #[Route('/subjects/{id}', methods: ['DELETE'])]
    public function deleteSubject(int $id): JsonResponse
    {
        $this->db->delete('fanlar', ['id' => $id]);

        return $this->ok();
    }

    private function teachers(): array
    {
        return self::num($this->rows(
            "SELECT id, CONCAT(ism,' ',familiya) AS ism FROM foydalanuvchilar
             WHERE rol IN ('teacher','super_admin') AND holat = 'active' ORDER BY ism"
        ), ['id']);
    }

    private function assertTeacher(int $id): void
    {
        if (!$this->db->fetchOne("SELECT 1 FROM foydalanuvchilar WHERE id = ? AND rol IN ('teacher','super_admin') AND holat = 'active'", [$id])) {
            throw new BadRequestHttpException('O‘qituvchi topilmadi.');
        }
    }
}
