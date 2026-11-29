<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Url;
use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    protected function tearDown(): void
    {
        Url::setBase('');
    }

    public function testEscape(): void
    {
        $this->assertSame('&lt;script&gt;&quot;&#039;', e('<script>"\''));
    }

    public function testFormatPrice(): void
    {
        $this->assertSame('1.250 TL', format_price(1250));
        $this->assertSame('99 TL', format_price('99'));
    }

    public function testUrlWithBaseAndQuery(): void
    {
        Url::setBase('/kidgo/public/');
        $this->assertSame('/kidgo/public/ilanlar?q=araba', url('/ilanlar', ['q' => 'araba', 'bos' => '', 'yok' => null]));
        $this->assertSame('/kidgo/public/', url('/'));
    }

    public function testTimeAgo(): void
    {
        $this->assertSame('az önce', time_ago(date('Y-m-d H:i:s')));
        $this->assertSame('3 gün önce', time_ago(date('Y-m-d H:i:s', time() - 3 * 86400 - 10)));
    }

    public function testConditionLabel(): void
    {
        $this->assertSame('Yeni gibi', condition_label('like_new'));
    }
}
