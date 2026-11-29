<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testValidDataPasses(): void
    {
        $v = (new Validator(['email' => 'a@b.co', 'phone' => '0532 123 45 67', 'price' => '150', 'cat' => '3']))
            ->required('email', 'E-posta')->email('email')
            ->phone('phone')
            ->integer('price', 1, 1000, 'Fiyat')
            ->in('cat', [1, 2, 3], 'Kategori seçin');
        $this->assertFalse($v->fails());
        $this->assertSame([], $v->errors());
    }

    public function testCollectsFirstErrorPerField(): void
    {
        $v = (new Validator(['title' => '']))
            ->required('title', 'Başlık')
            ->minLength('title', 5, 'Başlık');
        $this->assertSame(['title' => 'Başlık boş bırakılamaz.'], $v->errors());
    }

    /** @dataProvider phones */
    public function testPhone(string $phone, bool $valid): void
    {
        $this->assertSame($valid, !(new Validator(['p' => $phone]))->phone('p')->fails());
    }

    public static function phones(): array
    {
        return [
            ['05321234567', true],
            ['0532 123 45 67', true],
            ['+90 532 123 45 67', true],
            ['(0212) 555-12-12', true],
            ['12345', false],
            ['abc', false],
        ];
    }

    public function testIntegerRejectsOutOfRangeAndText(): void
    {
        foreach (['0', '-5', '1.5', 'abc', '1000001'] as $bad) {
            $this->assertTrue((new Validator(['n' => $bad]))->integer('n', 1, 1_000_000, 'Fiyat')->fails(), $bad);
        }
    }

    public function testMultibyteLength(): void
    {
        $this->assertFalse((new Validator(['t' => 'çğışöü']))->maxLength('t', 6, 'T')->fails());
        $this->assertTrue((new Validator(['t' => 'çğışöüa']))->maxLength('t', 6, 'T')->fails());
    }

    public function testOptionalInAndSame(): void
    {
        $this->assertFalse((new Validator(['b' => '']))->optionalIn('b', [1], 'x')->fails());
        $this->assertTrue((new Validator(['b' => '9']))->optionalIn('b', [1], 'x')->fails());
        $this->assertTrue((new Validator(['a' => 'x', 'b' => 'y']))->same('b', 'a', 'eşleşmiyor')->fails());
    }

    public function testNonStringInputIsTreatedAsEmpty(): void
    {
        $v = (new Validator(['title' => ['dizi']]))->required('title', 'Başlık');
        $this->assertTrue($v->fails());
    }
}
