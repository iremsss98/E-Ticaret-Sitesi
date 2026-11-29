<?php

declare(strict_types=1);

namespace Tests\Integration;

final class ListingLifecycleTest extends IntegrationTestCase
{
    private function listingData(array $override = []): array
    {
        return $override + [
            'title' => 'Test bebek arabası', 'description' => 'Entegrasyon testi için ilan',
            'price' => '1.250', 'category_id' => '102', 'brand_id' => '11', 'age_range_id' => '3',
            'condition' => 'good', 'city' => 'Bursa',
        ];
    }

    public function testRegisterCreateEditAndDeleteListing(): void
    {
        // Kayıt → otomatik giriş
        $r = $this->post('/kayit', [
            'first_name' => 'Deniz', 'last_name' => 'Test', 'email' => 'Deniz@Test.dev', 'phone' => '0532 000 00 00',
            'city' => 'Bursa', 'password' => 'gizli-sifre', 'password_confirmation' => 'gizli-sifre',
        ]);
        $this->assertRedirect($r, '/hesabim');
        $this->assertSame('deniz@test.dev', $this->scalar('SELECT email FROM users WHERE first_name = ?', ['Deniz']));

        // İki fotoğraflı ilan
        $r = $this->post('/ilan-ver', $this->listingData(), ['images' => $this->multiFiles($this->fakeImage('a.jpg'), $this->fakeImage('b.jpg'))]);
        $this->assertSame(303, $r->status);
        $this->assertMatchesRegularExpression('#^/ilan/(\d+)$#', $r->headers['Location']);
        $id = (int) basename($r->headers['Location']);
        $this->assertSame(1250, (int) $this->scalar('SELECT price FROM listings WHERE id = ?', [$id]));
        $images = self::$db->query("SELECT id, path FROM listing_images WHERE listing_id = {$id} ORDER BY sort_order")->fetchAll();
        $this->assertCount(2, $images);
        foreach ($images as $img) {
            $this->assertFileExists(self::$uploadDir . '/' . basename($img['path']));
        }
        $this->assertStringContainsString('1 / 2', $this->get("/ilan/{$id}")->body);

        // Düzenle: ilk fotoğrafı sil, ikinciyi kapak yap, bir fotoğraf ekle
        $r = $this->post("/ilan/{$id}/duzenle", $this->listingData([
            'title' => 'Test bebek arabası (güncel)', 'delete_images' => [(string) $images[0]['id']], 'cover' => (string) $images[1]['id'],
        ]), ['images' => $this->multiFiles($this->fakeImage('c.jpg'))]);
        $this->assertRedirect($r, "/ilan/{$id}");
        $after = self::$db->query("SELECT id, path FROM listing_images WHERE listing_id = {$id} ORDER BY sort_order")->fetchAll();
        $this->assertCount(2, $after);
        $this->assertSame((int) $images[1]['id'], (int) $after[0]['id'], 'seçilen fotoğraf kapak olmalı');
        $this->assertFileDoesNotExist(self::$uploadDir . '/' . basename($images[0]['path']));

        // Satıldı olarak işaretle → aramada görünmez
        $this->post("/ilan/{$id}/durum");
        $this->assertSame('sold', $this->scalar('SELECT status FROM listings WHERE id = ?', [$id]));

        // Sil → kayıtlar ve dosyalar gider
        $this->assertRedirect($this->post("/ilan/{$id}/sil"), '/hesabim');
        $this->assertFalse($this->scalar('SELECT 1 FROM listings WHERE id = ?', [$id]));
        foreach ($after as $img) {
            $this->assertFileDoesNotExist(self::$uploadDir . '/' . basename($img['path']));
        }
    }

    public function testValidationErrorsAreShownAndNothingIsSaved(): void
    {
        $this->loginAs('mehmet@example.com');
        $before = (int) $this->scalar('SELECT COUNT(*) FROM listings');

        // Ana kategori seçilemez, fotoğraf zorunlu
        $r = $this->post('/ilan-ver', $this->listingData(['category_id' => '1', 'price' => 'abc']));
        $this->assertRedirect($r, '/ilan-ver');
        $body = $this->get('/ilan-ver')->body;
        $this->assertStringContainsString('Bir alt kategori seçin.', $body);
        $this->assertStringContainsString('Fiyat boş bırakılamaz.', $body);

        // Geçersiz dosya: hiçbir şey kaydedilmez, dosya bırakılmaz
        $bad = tempnam(sys_get_temp_dir(), 'bad');
        file_put_contents($bad, '<?php echo "x";');
        $files = glob(self::$uploadDir . '/*') ?: [];
        $this->post('/ilan-ver', $this->listingData(), ['images' => $this->multiFiles(
            $this->fakeImage('iyi.jpg'),
            ['name' => 'kotu.jpg', 'tmp_name' => $bad, 'error' => UPLOAD_ERR_OK, 'size' => filesize($bad)],
        )]);
        $this->assertStringContainsString('“kotu.jpg”', $this->get('/ilan-ver')->body);
        $this->assertSame($files, glob(self::$uploadDir . '/*') ?: []);
        $this->assertSame($before, (int) $this->scalar('SELECT COUNT(*) FROM listings'));
    }

    public function testUserCannotModifyOthersListings(): void
    {
        $this->loginAs('zeynep@example.com');   // ilan 1 Ayşe'nin
        $this->assertSame(403, $this->get('/ilan/1/duzenle')->status);
        $this->assertSame(403, $this->post('/ilan/1/sil')->status);
        $this->assertSame(403, $this->post('/ilan/1/durum')->status);
        $this->assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM listings WHERE id = 1'));
    }

    public function testProtectedPagesRequireLogin(): void
    {
        $this->assertRedirect($this->get('/hesabim'), '/giris?devam=%2Fhesabim');
        $this->assertRedirect($this->get('/ilan-ver'), '/giris?devam=%2Filan-ver');
    }

    public function testPostWithoutCsrfTokenIsRejected(): void
    {
        $this->loginAs('ayse@example.com');
        $r = $this->request('POST', '/ilan/1/sil', ['_token' => 'yanlis']);
        $this->assertSame(400, $r->status);
        $this->assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM listings WHERE id = 1'));
    }

    public function testUserInputIsEscaped(): void
    {
        $this->post('/kayit', [
            'first_name' => '<script>alert(1)</script>', 'last_name' => 'X', 'email' => 'xss@test.dev', 'phone' => '05320000001',
            'city' => '', 'password' => 'gizli-sifre', 'password_confirmation' => 'gizli-sifre',
        ]);
        $body = $this->get('/hesabim')->body;
        $this->assertStringNotContainsString('<script>alert(1)</script>', $body);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $body);
    }

    public function testFavorites(): void
    {
        $this->loginAs('zeynep@example.com');
        $this->assertRedirect($this->post('/ilan/1/favori', ['back' => '/ilan/1']), '/ilan/1');
        $this->assertStringContainsString('Travel sistem', $this->get('/hesabim/favoriler')->body);
        $this->post('/ilan/1/favori');
        $this->assertStringContainsString('Favori ilanın yok', $this->get('/hesabim/favoriler')->body);
    }
}
