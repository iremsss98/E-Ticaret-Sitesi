<?php

declare(strict_types=1);

namespace App\Services;

use finfo;
use RuntimeException;

/**
 * İlan fotoğraflarını doğrular, küçültür ve yeniden kaydeder.
 *
 * Fotoğraf GD ile yeniden çizildiği için dosyaya gömülmüş betikler ve
 * EXIF (konum vb.) bilgileri temizlenir. Dosya adı rastgele üretilir.
 */
final class ImageUploader
{
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly string $dir,
        private readonly string $urlPrefix,
        private readonly int $maxBytes,
        private readonly int $maxSide,
    ) {
    }

    /**
     * @param array $file $_FILES içindeki tek bir dosya
     * @return string public/ köküne göre yol, ör. "uploads/listings/ab12.jpg"
     * @throws RuntimeException Kullanıcıya gösterilebilir mesajla
     */
    public function store(array $file): string
    {
        match ($file['error'] ?? UPLOAD_ERR_NO_FILE) {
            UPLOAD_ERR_OK => null,
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => throw new RuntimeException($this->sizeMessage()),
            UPLOAD_ERR_NO_FILE => throw new RuntimeException('Lütfen bir fotoğraf seçin.'),
            default => throw new RuntimeException('Fotoğraf yüklenirken bir hata oluştu.'),
        };

        $tmp = (string) $file['tmp_name'];
        if (($file['size'] ?? 0) > $this->maxBytes) {
            throw new RuntimeException($this->sizeMessage());
        }
        if (!is_uploaded_file($tmp) && PHP_SAPI !== 'cli') {
            throw new RuntimeException('Geçersiz dosya.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $info = @getimagesize($tmp);
        if (!isset(self::TYPES[$mime]) || $info === false) {
            throw new RuntimeException('Yalnızca JPG, PNG, GIF veya WEBP fotoğrafları yükleyebilirsiniz.');
        }
        [$w, $h] = $info;
        if ($w < 200 || $h < 200) {
            throw new RuntimeException('Fotoğraf en az 200×200 piksel olmalıdır.');
        }
        if ($w * $h > 40_000_000) {
            throw new RuntimeException('Fotoğrafın çözünürlüğü çok yüksek.');
        }

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($tmp),
            'image/png'  => @imagecreatefrompng($tmp),
            'image/gif'  => @imagecreatefromgif($tmp),
            'image/webp' => @imagecreatefromwebp($tmp),
        };
        if (!$src) {
            throw new RuntimeException('Fotoğraf okunamadı. Başka bir dosya deneyin.');
        }
        if ($mime === 'image/jpeg') {
            $src = $this->fixOrientation($src, $tmp);
            [$w, $h] = [imagesx($src), imagesy($src)];
        }

        $scale = min(1, $this->maxSide / max($w, $h));
        $nw = (int) round($w * $scale);
        $nh = (int) round($h * $scale);
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($src);

        if (!is_dir($this->dir) && !mkdir($this->dir, 0755, true)) {
            throw new RuntimeException('Fotoğraf kaydedilemedi.');
        }
        $ext = self::TYPES[$mime];
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        $path = $this->dir . '/' . $name;

        $ok = match ($ext) {
            'jpg'  => imagejpeg($dst, $path, 85),
            'png'  => imagepng($dst, $path, 6),
            'webp' => imagewebp($dst, $path, 85),
        };
        imagedestroy($dst);
        if (!$ok) {
            throw new RuntimeException('Fotoğraf kaydedilemedi.');
        }

        return $this->urlPrefix . '/' . $name;
    }

    /** Daha önce bu sınıfla yüklenmiş bir fotoğrafı siler; demo görsellere dokunmaz. */
    public function delete(?string $publicPath): void
    {
        if (!$publicPath || !str_starts_with($publicPath, $this->urlPrefix . '/')) {
            return;
        }
        $file = $this->dir . '/' . basename($publicPath);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    /** Telefonla çekilmiş yan dönmüş fotoğrafları düzeltir. */
    private function fixOrientation(\GdImage $img, string $file): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $o = (int) (@exif_read_data($file)['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        return $angle ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }

    private function sizeMessage(): string
    {
        return 'Fotoğraf en fazla ' . round($this->maxBytes / 1048576) . ' MB olabilir.';
    }
}
