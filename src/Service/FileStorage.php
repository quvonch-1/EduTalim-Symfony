<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Yuklangan fayllar `storage/` papkasida, public papkadan tashqarida saqlanadi.
 * Ularni faqat huquqi bor foydalanuvchi controller orqali yuklab oladi.
 */
final class FileStorage
{
    public const DOCUMENTS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip', 'rar', 'png', 'jpg', 'jpeg', 'html', 'css', 'js'];
    public const VIDEOS = ['mp4', 'webm', 'ogg'];

    public function __construct(
        #[Autowire('%kernel.project_dir%/storage')] private readonly string $root,
    ) {
    }

    /** @return string saqlangan nisbiy yo'l, masalan `materials/ab12cd.pdf` */
    public function store(UploadedFile $file, string $folder, array $allowed, int $maxMb = 50): string
    {
        if (!$file->isValid()) {
            throw new BadRequestHttpException('Fayl yuklanmadi: ' . $file->getErrorMessage());
        }
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, $allowed, true)) {
            throw new BadRequestHttpException('Bu turdagi fayl qabul qilinmaydi. Ruxsat etilgan: ' . implode(', ', $allowed));
        }
        if ($file->getSize() > $maxMb * 1024 * 1024) {
            throw new BadRequestHttpException("Fayl hajmi {$maxMb} MB dan oshmasligi kerak.");
        }

        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $dir = $this->root . '/' . $folder;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Saqlash papkasini yaratib bo‘lmadi.');
        }
        // UploadedFile::move() ishlatilmaydi: Windows/OneDrive papkalaridagi "R" belgisi sababli
        // is_writable() noto'g'ri false qaytaradi, holbuki yozish aslida ishlaydi.
        $target = $dir . '/' . $name;
        if (!@move_uploaded_file($file->getPathname(), $target) && !@rename($file->getPathname(), $target)) {
            throw new \RuntimeException('Faylni saqlab bo‘lmadi.');
        }

        return $folder . '/' . $name;
    }

    public function path(string $relative): string
    {
        // Eski loyihadagi `app/storage/...` ko'rinishidagi yo'llarni ham qo'llab-quvvatlaymiz.
        $relative = preg_replace('#^app/storage/#', '', str_replace('\\', '/', $relative));
        $base = realpath($this->root);
        $full = realpath($this->root . '/' . $relative);
        if ($base === false || $full === false || !str_starts_with($full, $base . DIRECTORY_SEPARATOR) || !is_file($full)) {
            throw new NotFoundHttpException('Fayl topilmadi.');
        }

        return $full;
    }

    public function download(string $relative, string $downloadName, bool $inline = false): BinaryFileResponse
    {
        $response = new BinaryFileResponse($this->path($relative));
        $response->setContentDisposition(
            $inline ? ResponseHeaderBag::DISPOSITION_INLINE : ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $downloadName,
            preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadName),
        );

        return $response;
    }

    public function lessonHtml(?string $fileName): string
    {
        if (!$fileName) {
            return '';
        }
        try {
            return (string) file_get_contents($this->path('lessons/' . basename($fileName)));
        } catch (NotFoundHttpException) {
            return '';
        }
    }

    /**
     * Dars mazmunini (HTML kodini) saqlaydi. Mavjud fayl bo'lsa, uning ustiga yoziladi,
     * aks holda `dars-{id}-xxxx.html` nomli yangi fayl yaratiladi.
     *
     * @return string fayl nomi (darslar.mazmun_fayli ustuniga yoziladi)
     */
    public function saveLessonHtml(int $lessonId, ?string $currentFile, string $html): string
    {
        if (strlen($html) > 12 * 1024 * 1024) {
            throw new BadRequestHttpException('Dars kodi 12 MB dan oshmasligi kerak.');
        }
        $dir = $this->root . '/lessons';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Saqlash papkasini yaratib bo‘lmadi.');
        }
        $name = $currentFile ? basename(str_replace('\\', '/', $currentFile)) : '';
        if (!preg_match('/^[A-Za-z0-9._-]+\.html?$/', $name)) {
            $name = sprintf('dars-%d-%s.html', $lessonId, bin2hex(random_bytes(4)));
        }
        if (@file_put_contents($dir . '/' . $name, $html, LOCK_EX) === false) {
            throw new \RuntimeException('Dars kodini saqlab bo‘lmadi.');
        }

        return $name;
    }

    public function delete(?string $relative): void
    {
        if (!$relative) {
            return;
        }
        try {
            @unlink($this->path($relative));
        } catch (NotFoundHttpException) {
        }
    }
}
