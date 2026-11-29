<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Controller;
use App\Core\Request;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    public function testFilesNormalizesMultipleUpload(): void
    {
        // PHP'nin name="images[]" multiple için ürettiği yapı
        $files = ['images' => [
            'name'     => ['a.jpg', '', 'b.png'],
            'tmp_name' => ['/tmp/a', '', '/tmp/b'],
            'error'    => [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE, UPLOAD_ERR_OK],
            'size'     => [100, 0, 200],
        ]];
        $r = new Request('POST', '/', [], [], $files);

        $list = $r->files('images');
        $this->assertCount(2, $list);
        $this->assertSame(['name' => 'b.png', 'tmp_name' => '/tmp/b', 'error' => UPLOAD_ERR_OK, 'size' => 200], $list[1]);
        $this->assertSame([], $r->files('yok'));
    }

    public function testFilesAcceptsSingleUpload(): void
    {
        $file = ['name' => 'a.jpg', 'tmp_name' => '/tmp/a', 'error' => UPLOAD_ERR_OK, 'size' => 1];
        $this->assertSame([$file], (new Request('POST', '/', [], [], ['images' => $file]))->files('images'));
        $empty = ['name' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0];
        $this->assertSame([], (new Request('POST', '/', [], [], ['images' => $empty]))->files('images'));
    }

    public function testInputListKeepsOnlyStrings(): void
    {
        $r = new Request('POST', '/', [], ['ids' => ['3', ['x'], '5'], 'tek' => '1']);
        $this->assertSame(['3', '5'], $r->inputList('ids'));
        $this->assertSame([], $r->inputList('tek'));
        $this->assertSame('', $r->input('ids'));
    }

    public function testIniBytes(): void
    {
        $this->assertSame(8 * 1024 * 1024, Controller::iniBytes('8M'));
        $this->assertSame(512 * 1024, Controller::iniBytes('512K'));
        $this->assertSame(2 * 1024 ** 3, Controller::iniBytes('2G'));
        $this->assertSame(1000, Controller::iniBytes('1000'));
    }
}
