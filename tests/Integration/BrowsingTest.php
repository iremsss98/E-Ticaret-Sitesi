<?php

declare(strict_types=1);

namespace Tests\Integration;

final class BrowsingTest extends IntegrationTestCase
{
    /** @dataProvider publicPages */
    public function testPublicPagesRender(string $path, int $status): void
    {
        $this->assertSame($status, $this->get($path)->status, $path);
    }

    public static function publicPages(): array
    {
        return [
            ['/', 200], ['/ilanlar', 200], ['/kategoriler', 200], ['/markalar', 200],
            ['/kategori/oyuncak', 200], ['/kategori/lego-yapi', 200], ['/marka/lego', 200],
            ['/ilan/1', 200], ['/nasil-calisir', 200], ['/giris', 200], ['/kayit', 200],
            ['/kategori/yok-boyle', 404], ['/marka/yok-boyle', 404], ['/ilan/99999', 404], ['/olmayan-sayfa', 404],
        ];
    }

    public function testParentCategoryIncludesSubcategories(): void
    {
        // Oyuncak: 3 aktif ilan (peluş satıldı, sayılmaz)
        $this->assertStringContainsString('3 ilan bulundu', $this->get('/kategori/oyuncak')->body);
        $this->assertStringContainsString('2 ilan bulundu', $this->get('/kategori/lego-yapi')->body);
    }

    public function testSearchAndFilters(): void
    {
        $this->assertStringContainsString('Masal kitapları', $this->get('/ilanlar?q=masal')->body);
        $this->assertStringContainsString('0 ilan bulundu', $this->get('/ilanlar?q=bulunmayan-kelime')->body);

        $cheap = $this->get('/ilanlar?max=200&sirala=ucuz')->body;
        $this->assertStringNotContainsString('Travel sistem', $cheap);
        $this->assertLessThan(strpos($cheap, '200 TL'), strpos($cheap, '140 TL'), 'ucuzdan pahalıya sıralanmalı');

        $this->assertStringContainsString('LEGO DUPLO', $this->get('/kategori/oyuncak?marka=lego')->body);
    }

    public function testSoldListingsAreHiddenFromSearchButVisibleOnDetail(): void
    {
        $this->assertStringNotContainsString('Peluş ayıcık', $this->get('/ilanlar')->body);
        $id = (int) $this->scalar("SELECT id FROM listings WHERE status = 'sold' LIMIT 1");
        $this->assertStringContainsString('Satıldı', $this->get("/ilan/{$id}")->body);
    }

    public function testSellerPhoneOnlyVisibleToMembers(): void
    {
        $this->assertStringNotContainsString('0555 444 55 66', $this->get('/ilan/2')->body);
        $this->loginAs('ayse@example.com');
        $this->assertStringContainsString('0555 444 55 66', $this->get('/ilan/2')->body);
    }

    public function testDemoLoginOnlyInDemoMode(): void
    {
        $this->assertSame(404, $this->post('/giris/demo')->status);

        static::$config['app']['demo'] = true;
        try {
            $this->assertStringContainsString('Demo site', $this->get('/')->body);
            $this->assertRedirect($this->post('/giris/demo'), '/hesabim');
            $this->assertStringContainsString('Merhaba, Ayşe', $this->get('/hesabim')->body);
        } finally {
            static::$config['app']['demo'] = false;
        }
    }
}
