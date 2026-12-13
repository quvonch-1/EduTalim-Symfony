<?php

declare(strict_types=1);

namespace App\Service;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Kurs to'lovlari va Click SHOP API (Prepare/Complete) integratsiyasi.
 *
 * Sozlamalar .env.local faylida:
 *   CLICK_SERVICE_ID, CLICK_MERCHANT_ID, CLICK_SECRET_KEY, CLICK_MERCHANT_USER_ID
 *   APP_PUBLIC_URL  — Click qaytaradigan sayt manzili (masalan https://edutalim.uz)
 *   PAYMENT_TEST_MODE=1 — Click sozlanmagan bo'lsa, sinov to'lovini ruxsat etadi.
 */
final class PaymentService
{
    public const CHECKOUT_URL = 'https://my.click.uz/services/pay';
    public const TEACHER_SHARE = 0.60;

    // Click xato kodlari (SHOP API hujjatidan)
    public const OK = 0;
    public const ERR_SIGN = -1;
    public const ERR_AMOUNT = -2;
    public const ERR_ACTION = -3;
    public const ERR_ALREADY_PAID = -4;
    public const ERR_NOT_FOUND = -5;
    public const ERR_TRANSACTION = -6;
    public const ERR_UPDATE = -7;
    public const ERR_REQUEST = -8;
    public const ERR_CANCELLED = -9;

    public function __construct(
        private readonly Connection $db,
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'CLICK_SERVICE_ID')] private readonly string $serviceId,
        #[Autowire(env: 'CLICK_MERCHANT_ID')] private readonly string $merchantId,
        #[Autowire(env: 'CLICK_SECRET_KEY')] private readonly string $secretKey,
        #[Autowire(env: 'CLICK_MERCHANT_USER_ID')] private readonly string $merchantUserId,
        #[Autowire(env: 'APP_PUBLIC_URL')] private readonly string $publicUrl,
        #[Autowire(env: 'bool:PAYMENT_TEST_MODE')] private readonly bool $testMode,
    ) {
    }

    public function clickConfigured(): bool
    {
        return $this->serviceId !== '' && $this->merchantId !== '' && $this->secretKey !== '';
    }

    /** Sinov to'lovi faqat Click ulanmagan va test rejimi yoqilgan bo'lsa ishlaydi. */
    public function testModeAllowed(): bool
    {
        return $this->testMode && !$this->clickConfigured();
    }

    public function provider(): string
    {
        return $this->clickConfigured() ? 'click' : ($this->testMode ? 'test' : 'none');
    }

    /** Talaba uchun kutilayotgan to'lov buyurtmasini oladi yoki yaratadi. Summa faqat bazadagi kurs narxidan. */
    public function pendingOrder(int $studentId, int $courseId, float $amount): int
    {
        $service = $this->clickConfigured() ? 'Click' : 'test';

        return (int) $this->db->transactional(function () use ($studentId, $courseId, $amount, $service) {
            $id = $this->db->fetchOne(
                "SELECT id FROM tolovlar WHERE talaba_id = ? AND kurs_id = ? AND holat = 'pending' AND tolov_xizmati = ?
                 ORDER BY id DESC LIMIT 1 FOR UPDATE",
                [$studentId, $courseId, $service],
            );
            if ($id) {
                // Narx o'zgargan bo'lsa buyurtma summasi yangilanadi.
                $this->db->update('tolovlar', ['summa' => self::money($amount)], ['id' => $id]);

                return (int) $id;
            }
            $this->db->insert('tolovlar', [
                'talaba_id' => $studentId,
                'kurs_id' => $courseId,
                'summa' => self::money($amount),
                'holat' => 'pending',
                'tolov_xizmati' => $service,
            ]);

            return (int) $this->db->lastInsertId();
        });
    }

    public function checkoutUrl(int $paymentId, float $amount): string
    {
        $params = [
            'service_id' => $this->serviceId,
            'merchant_id' => $this->merchantId,
            'amount' => self::money($amount),
            'transaction_param' => (string) $paymentId,
            'return_url' => rtrim($this->publicUrl, '/') . '/talaba/tolov/' . $paymentId,
        ];
        if ($this->merchantUserId !== '') {
            $params['merchant_user_id'] = $this->merchantUserId;
        }

        return self::CHECKOUT_URL . '?' . http_build_query($params);
    }

    /**
     * To'lovni "to'langan" deb belgilaydi va talabani kursga yozadi (bitta tranzaksiya ichida chaqiriladi).
     * O'qituvchi: kurs muallifi faol o'qituvchi bo'lsa — u, aks holda kursga biriktirilgan birinchi o'qituvchi.
     */
    public function markPaid(array $payment, string $externalId): void
    {
        $share = round((float) $payment['summa'] * self::TEACHER_SHARE, 2);
        $updated = $this->db->executeStatement(
            "UPDATE tolovlar SET holat = 'paid', tashqi_tolov_id = ?, oqituvchi_ulushi = ?, platforma_ulushi = ?, tolangan_vaqt = NOW()
             WHERE id = ? AND holat = 'pending'",
            [$externalId, $share, round((float) $payment['summa'] - $share, 2), $payment['id']],
        );
        if ($updated !== 1) {
            throw new \RuntimeException('To‘lov holati o‘zgarmadi.');
        }

        $this->db->executeStatement(
            "INSERT INTO kursga_yozilishlar (talaba_id, kurs_id, oqituvchi_id, holat)
             SELECT ?, c.id,
                    CASE WHEN egasi.rol = 'teacher' AND egasi.holat = 'active' THEN c.oqituvchi_id
                         ELSE COALESCE((SELECT MIN(ko.oqituvchi_id) FROM kurs_oqituvchilari ko
                               JOIN foydalanuvchilar o ON o.id = ko.oqituvchi_id
                               WHERE ko.kurs_id = c.id AND o.rol = 'teacher' AND o.holat = 'active'), c.oqituvchi_id) END,
                    'active'
             FROM kurslar c JOIN foydalanuvchilar egasi ON egasi.id = c.oqituvchi_id
             WHERE c.id = ?
             ON DUPLICATE KEY UPDATE holat = 'active', kursga_yozilishlar.oqituvchi_id = COALESCE(kursga_yozilishlar.oqituvchi_id, VALUES(oqituvchi_id))",
            [$payment['talaba_id'], $payment['kurs_id']],
        );
    }

    /**
     * Click Prepare (action=0) va Complete (action=1) so'rovlarini qayta ishlaydi.
     *
     * @param array<string, mixed> $p Click yuborgan POST maydonlari
     * @return array<string, mixed> Click kutgan JSON javob
     */
    public function handleClick(array $p): array
    {
        $clickId = trim((string) ($p['click_trans_id'] ?? ''));
        $serviceId = trim((string) ($p['service_id'] ?? ''));
        $orderRaw = trim((string) ($p['merchant_trans_id'] ?? ''));
        $amount = trim((string) ($p['amount'] ?? ''));
        $action = trim((string) ($p['action'] ?? ''));
        $signTime = trim((string) ($p['sign_time'] ?? ''));
        $sign = strtolower(trim((string) ($p['sign_string'] ?? '')));
        $prepareRaw = trim((string) ($p['merchant_prepare_id'] ?? ''));
        $clickError = (int) ($p['error'] ?? 0);

        $base = ['click_trans_id' => $clickId, 'merchant_trans_id' => $orderRaw];
        $reply = static fn (int $code, string $note, array $extra = []) => $base + $extra + ['error' => $code, 'error_note' => $note];

        if (!$this->clickConfigured()) {
            return $reply(self::ERR_REQUEST, 'Click sozlanmagan.');
        }
        if (!in_array($action, ['0', '1'], true)) {
            return $reply(self::ERR_ACTION, 'Action not found');
        }
        if ($clickId === '' || !ctype_digit($orderRaw) || !is_numeric($amount) || $sign === '' || $signTime === '') {
            return $reply(self::ERR_REQUEST, 'Error in request from click');
        }

        // Imzo: md5(click_trans_id + service_id + SECRET_KEY + merchant_trans_id + [merchant_prepare_id] + amount + action + sign_time)
        $expected = md5($clickId . $serviceId . $this->secretKey . $orderRaw . ($action === '1' ? $prepareRaw : '') . $amount . $action . $signTime);
        if (!hash_equals($expected, $sign) || !hash_equals($this->serviceId, $serviceId)) {
            return $reply(self::ERR_SIGN, 'SIGN CHECK FAILED!');
        }

        $orderId = (int) $orderRaw;
        if ($action === '1' && $prepareRaw !== $orderRaw) {
            return $reply(self::ERR_TRANSACTION, 'Transaction does not exist');
        }

        try {
            return $this->db->transactional(function () use ($orderId, $amount, $action, $clickId, $clickError, $reply): array {
                $payment = $this->db->fetchAssociative(
                    "SELECT id, talaba_id, kurs_id, summa, holat, tashqi_tolov_id FROM tolovlar
                     WHERE id = ? AND tolov_xizmati = 'Click' FOR UPDATE",
                    [$orderId],
                );
                if (!$payment) {
                    return $reply(self::ERR_NOT_FOUND, 'User does not exist');
                }
                if (abs((float) $payment['summa'] - (float) $amount) > 0.01) {
                    return $reply(self::ERR_AMOUNT, 'Incorrect parameter amount');
                }

                if ($action === '0') { // Prepare
                    if ($payment['holat'] === 'paid') {
                        return $reply(self::ERR_ALREADY_PAID, 'Already paid');
                    }
                    if ($payment['holat'] !== 'pending') {
                        return $reply(self::ERR_CANCELLED, 'Transaction cancelled');
                    }

                    return $reply(self::OK, 'Success', ['merchant_prepare_id' => $orderId]);
                }

                // Complete
                if ($payment['holat'] === 'paid') {
                    // Click bir xil so'rovni qayta yuborsa — muvaffaqiyat; boshqa tranzaksiya bo'lsa — xato.
                    return (string) $payment['tashqi_tolov_id'] === $clickId
                        ? $reply(self::OK, 'Success', ['merchant_confirm_id' => $orderId])
                        : $reply(self::ERR_ALREADY_PAID, 'Already paid');
                }
                if ($payment['holat'] !== 'pending') {
                    return $reply(self::ERR_CANCELLED, 'Transaction cancelled');
                }
                if ($clickError < 0) {
                    $this->db->executeStatement("UPDATE tolovlar SET holat = 'failed' WHERE id = ?", [$orderId]);

                    return $reply(self::ERR_CANCELLED, 'Transaction cancelled');
                }

                $this->markPaid($payment, $clickId);

                return $reply(self::OK, 'Success', ['merchant_confirm_id' => $orderId]);
            });
        } catch (\Throwable $e) {
            $this->logger->error('Click callback xatosi: ' . $e->getMessage(), ['order' => $orderId]);
            return $reply(self::ERR_UPDATE, 'Failed to update user');
        }
    }

    public static function money(float|string $v): string
    {
        return number_format((float) $v, 2, '.', '');
    }
}
