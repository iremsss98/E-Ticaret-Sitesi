<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Kategoriler (iki seviyeli ağaç), markalar ve yaş aralıkları.
 * Sonuçlar istek boyunca önbellekte tutulur.
 *
 * Her kategori satırında:
 *   listing_count  bu kategoriye doğrudan bağlı aktif ilan sayısı
 *   total_count    alt kategoriler dahil toplam aktif ilan sayısı
 *   children       alt kategoriler (yalnızca ana kategorilerde dolu)
 */
final class CatalogRepository
{
    private ?array $categories = null;
    private ?array $brands = null;
    private ?array $ageRanges = null;

    public function __construct(private readonly PDO $db)
    {
    }

    /** Tüm kategoriler, id → satır. */
    public function categories(): array
    {
        if ($this->categories !== null) {
            return $this->categories;
        }
        $rows = $this->db->query(
            "SELECT c.*, COUNT(l.id) AS listing_count
               FROM categories c
               LEFT JOIN listings l ON l.category_id = c.id AND l.status = 'active'
              GROUP BY c.id
              ORDER BY c.parent_id IS NOT NULL, c.sort_order, c.name"
        )->fetchAll();

        $byId = [];
        foreach ($rows as $r) {
            $r['id'] = (int) $r['id'];
            $r['parent_id'] = $r['parent_id'] !== null ? (int) $r['parent_id'] : null;
            $r['listing_count'] = (int) $r['listing_count'];
            $r['total_count'] = $r['listing_count'];
            $r['children'] = [];
            $byId[$r['id']] = $r;
        }
        foreach ($byId as $id => $r) {
            if ($r['parent_id'] !== null && isset($byId[$r['parent_id']])) {
                $byId[$r['parent_id']]['children'][] = $id;
                $byId[$r['parent_id']]['total_count'] += $r['listing_count'];
            }
        }
        return $this->categories = $byId;
    }

    /** Ana kategoriler, alt kategorileri satır olarak 'children' içinde. */
    public function tree(): array
    {
        $all = $this->categories();
        $tree = [];
        foreach ($all as $c) {
            if ($c['parent_id'] === null) {
                $c['children'] = array_map(static fn ($id) => $all[$id], $c['children']);
                $tree[] = $c;
            }
        }
        return $tree;
    }

    public function category(int $id): ?array
    {
        return $this->categories()[$id] ?? null;
    }

    public function categoryBySlug(string $slug): ?array
    {
        foreach ($this->categories() as $c) {
            if ($c['slug'] === $slug) {
                return $c;
            }
        }
        return null;
    }

    public function parentOf(array $category): ?array
    {
        return $category['parent_id'] !== null ? $this->category($category['parent_id']) : null;
    }

    /** Kategori ve tüm alt kategorilerinin kimlikleri (arama için). */
    public function categoryIdsWithChildren(array $category): array
    {
        return [$category['id'], ...$category['children']];
    }

    /** İlanın bağlanabileceği kategoriler: alt kategoriler ve alt kategorisi olmayan ana kategoriler. */
    public function selectableCategoryIds(): array
    {
        return array_keys(array_filter($this->categories(), static fn ($c) => $c['children'] === []));
    }

    // --- Markalar -----------------------------------------------------------

    /** Tüm markalar, aktif ilan sayılarıyla, ada göre (Türkçe sıralama). */
    public function brands(): array
    {
        return $this->brands ??= $this->brandsWithCounts();
    }

    /**
     * Markalar ve ilan sayıları. Kategori kimlikleri verilirse sayılar
     * yalnızca o kategorilerdeki ilanlar için hesaplanır.
     *
     * @param list<int>|null $categoryIds
     */
    public function brandsWithCounts(?array $categoryIds = null): array
    {
        $join = "LEFT JOIN listings l ON l.brand_id = b.id AND l.status = 'active'";
        $params = [];
        if ($categoryIds) {
            $join .= ' AND l.category_id IN (' . implode(',', array_fill(0, count($categoryIds), '?')) . ')';
            $params = array_values($categoryIds);
        }
        $st = $this->db->prepare("SELECT b.*, COUNT(l.id) AS listing_count FROM brands b {$join} GROUP BY b.id ORDER BY b.name");
        $st->execute($params);
        return array_map(static function ($b) {
            $b['id'] = (int) $b['id'];
            $b['listing_count'] = (int) $b['listing_count'];
            return $b;
        }, $st->fetchAll());
    }

    /** En çok ilanı olan markalar. */
    public function popularBrands(int $limit): array
    {
        $brands = array_filter($this->brands(), static fn ($b) => $b['listing_count'] > 0);
        usort($brands, static fn ($a, $b) => [$b['listing_count'], $a['name']] <=> [$a['listing_count'], $b['name']]);
        return array_slice($brands, 0, $limit);
    }

    public function brandBySlug(string $slug): ?array
    {
        foreach ($this->brands() as $b) {
            if ($b['slug'] === $slug) {
                return $b;
            }
        }
        return null;
    }

    /** Bir markanın aktif ilanı olan kategorileri, ilan sayısıyla (ana kategori düzeyinde). */
    public function categoriesForBrand(int $brandId): array
    {
        $st = $this->db->prepare("SELECT category_id, COUNT(*) AS n FROM listings
                                   WHERE brand_id = ? AND status = 'active' GROUP BY category_id");
        $st->execute([$brandId]);
        $totals = [];
        foreach ($st->fetchAll() as $row) {
            $cat = $this->category((int) $row['category_id']);
            if (!$cat) {
                continue;
            }
            $top = $this->parentOf($cat) ?? $cat;
            $totals[$top['id']] = ($totals[$top['id']] ?? 0) + (int) $row['n'];
        }
        $result = [];
        foreach ($this->tree() as $c) {
            if (isset($totals[$c['id']])) {
                $result[] = $c + ['brand_count' => $totals[$c['id']]];
            }
        }
        return $result;
    }

    // --- Yaş aralıkları -----------------------------------------------------

    public function ageRanges(): array
    {
        return $this->ageRanges ??= $this->db->query('SELECT * FROM age_ranges ORDER BY sort_order')->fetchAll();
    }

    /** @return list<int> */
    public function ids(array $rows): array
    {
        return array_map(static fn ($r) => (int) $r['id'], array_values($rows));
    }
}
