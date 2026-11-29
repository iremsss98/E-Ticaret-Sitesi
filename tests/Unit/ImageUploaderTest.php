<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ImageUploader;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ImageUploaderTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/kidgo-test-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*') ?: []);
        @rmdir($this->dir);
    }

    private function uploader(): ImageUploader
    {
        return new ImageUploader($this->dir, 'uploads/listings', 1024 * 1024, 400);
    }

    private function fakeUpload(string $path): array
    {
        return ['error' => UPLOAD_ERR_OK, 'tmp_name' => $path, 'size' => filesize($path), 'name' => basename($path)];
    }

    public function testStoresAndResizesJpeg(): void
    {
        $src = tempnam(sys_get_temp_dir(), 'img');
        $img = imagecreatetruecolor(800, 600);
        imagejpeg($img, $src);

        $path = $this->uploader()->store($this->fakeUpload($src));

        $this->assertMatchesRegularExpression('#^uploads/listings/[a-f0-9]{24}\.jpg$#', $path);
        [$w, $h] = getimagesize($this->dir . '/' . basename($path));
        $this->assertSame([400, 300], [$w, $h]);
        unlink($src);
    }

    public function testRejectsNonImage(): void
    {
        $src = tempnam(sys_get_temp_dir(), 'php');
        file_put_contents($src, '<?php echo "hack";');
        $this->expectException(RuntimeException::class);
        try {
            $this->uploader()->store($this->fakeUpload($src));
        } finally {
            unlink($src);
        }
    }

    public function testRejectsMissingFile(): void
    {
        $this->expectExceptionMessage('Lütfen bir fotoğraf seçin.');
        $this->uploader()->store(['error' => UPLOAD_ERR_NO_FILE]);
    }

    public function testDeleteOnlyTouchesUploads(): void
    {
        mkdir($this->dir);
        file_put_contents($this->dir . '/a.jpg', 'x');
        $u = $this->uploader();
        $u->delete('assets/img/demo/a.jpg');
        $this->assertFileExists($this->dir . '/a.jpg');
        $u->delete('uploads/listings/../../a.jpg'); // basename ile klasör dışına çıkamaz
        $u->delete('uploads/listings/a.jpg');
        $this->assertFileDoesNotExist($this->dir . '/a.jpg');
    }
}
