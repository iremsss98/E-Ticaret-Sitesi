<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ListingRepository
{
    /** Liste ve detay sayfalarında ortak kullanılan sorgu başı. */
    private const SELECT = "SELECT l.*,
               (SELECT li.path FROM listing_images li WHERE li.listing_id = l.id
                 ORDER BY li.sort_order, li.id LIMIT 1) AS image_path,
               (SELECT COUNT(*) FROM listing_images li WHERE li.listing_id = l.id) AS image_count,
               c.name AS category_name, c.slug AS category_slug,
               pc.name AS parent_category_name, pc.slug AS parent_category_slug,
               b.name AS brand_name, b.slug AS brand_slug,
               a.label AS age_range_label,
               u.first_name AS seller_first_name, u.last_name AS seller_last_name,
               u.phone AS seller_phone, u.email AS seller_email, u.created_at AS seller_since
          FROM listings l
          JOIN categories c ON c.id = l.category_id
          LEFT JOIN categories pc ON pc.id = c.parent_id
          JOIN users u      ON u.id = l.user_id
          LEFT JOIN brands b     ON b.id = l.brand_id
          LEFT JOIN age_ranges a ON a.id = l.age_range_id";

    public const SORTS = [
        'yeni'   => 'l.created_at DESC, l.id DESC',
        'ucuz'   => 'l.price ASC, l.id DESC',
        'pahali' => 'l.price DESC, l.id DESC',
    ];

    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * Aktif ilanlarda arama ve filtreleme.
     *
     * @param array{q?: string, category_ids?: list<int>, brand_id?: int, age_range_id?: int,
     *              condition?: string, min_price?: int, max_price?: int, sort?: string} $f
     * @return array{items: list<array>, total: int}
     */
    public function search(array $f, int $page, int $perPage): array
    {
        $where = ["l.status = 'active'"];
        $params = [];

        if (!empty($f['q'])) {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $where[] = '(l.title LIKE ? OR l.description LIKE ? OR b.name LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if (!empty($f['category_ids'])) {
            $where[] = 'l.category_id IN (' . implode(',', array_fill(0, count($f['category_ids']), '?')) . ')';
            array_push($params, ...array_map('intval', $f['category_ids']));
        }
        foreach (['brand_id', 'age_range_id'] as $col) {
            if (!empty($f[$col])) {
                $where[] = "l.{$col} = ?";
                $params[] = (int) $f[$col];
            }
        }
        if (!empty($f['condition'])) {
            $where[] = 'l.`condition` = ?';
            $params[] = $f['condition'];
        }
        if (isset($f['min_price'])) {
            $where[] = 'l.price >= ?';
            $params[] = (int) $f['min_price'];
        }
        if (isset($f['max_price'])) {
            $where[] = 'l.price <= ?';
            $params[] = (int) $f['max_price'];
        }

        $sql = ' WHERE ' . implode(' AND ', $where);
        $order = self::SORTS[$f['sort'] ?? 'yeni'] ?? self::SORTS['yeni'];

        $count = $this->db->prepare('SELECT COUNT(*) FROM listings l LEFT JOIN brands b ON b.id = l.brand_id' . $sql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $st = $this->db->prepare(self::SELECT . $sql . " ORDER BY {$order} LIMIT ? OFFSET ?");
        $st->execute([...$params, $perPage, max(0, ($page - 1) * $perPage)]);

        return ['items' => $st->fetchAll(), 'total' => $total];
    }

    public function latest(int $limit): array
    {
        $st = $this->db->prepare(self::SELECT . " WHERE l.status = 'active' ORDER BY l.created_at DESC, l.id DESC LIMIT ?");
        $st->execute([$limit]);
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE l.id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function byUser(int $userId): array
    {
        $st = $this->db->prepare(self::SELECT . " WHERE l.user_id = ? ORDER BY l.status = 'sold', l.created_at DESC");
        $st->execute([$userId]);
        return $st->fetchAll();
    }

    /** Aynı alt kategorideki, sonra aynı ana kategorideki ilanlar. */
    public function similar(array $listing, int $limit): array
    {
        $st = $this->db->prepare(self::SELECT . " WHERE l.status = 'active' AND l.id <> ?
                AND (l.category_id = ? OR c.parent_id = (SELECT parent_id FROM categories WHERE id = ?))
              ORDER BY l.category_id = ? DESC, l.created_at DESC LIMIT ?");
        $id = (int) $listing['category_id'];
        $st->execute([$listing['id'], $id, $id, $id, $limit]);
        return $st->fetchAll();
    }

    public function create(int $userId, array $d): int
    {
        $st = $this->db->prepare('INSERT INTO listings
            (user_id, category_id, brand_id, age_range_id, title, description, price, `condition`, city)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([$userId, ...$this->values($d)]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare('UPDATE listings SET category_id = ?, brand_id = ?, age_range_id = ?, title = ?,
            description = ?, price = ?, `condition` = ?, city = ?, updated_at = NOW() WHERE id = ?');
        $st->execute([...$this->values($d), $id]);
    }

    public function setStatus(int $id, string $status): void
    {
        $this->db->prepare('UPDATE listings SET status = ? WHERE id = ?')->execute([$status, $id]);
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM listings WHERE id = ?')->execute([$id]);
    }

    // --- Fotoğraflar --------------------------------------------------------

    /** İlanın fotoğrafları, kapak önce. @return list<array{id: int, path: string, sort_order: int}> */
    public function images(int $listingId): array
    {
        $st = $this->db->prepare('SELECT id, path, sort_order FROM listing_images WHERE listing_id = ? ORDER BY sort_order, id');
        $st->execute([$listingId]);
        return array_map(static fn ($r) => ['id' => (int) $r['id'], 'path' => $r['path'], 'sort_order' => (int) $r['sort_order']], $st->fetchAll());
    }

    /** Fotoğrafları mevcutların sonuna ekler. @param list<string> $paths */
    public function addImages(int $listingId, array $paths): void
    {
        if (!$paths) {
            return;
        }
        $st = $this->db->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM listing_images WHERE listing_id = ?');
        $st->execute([$listingId]);
        $order = (int) $st->fetchColumn();
        $ins = $this->db->prepare('INSERT INTO listing_images (listing_id, path, sort_order) VALUES (?, ?, ?)');
        foreach ($paths as $path) {
            $ins->execute([$listingId, $path, ++$order]);
        }
    }

    /** Verilen fotoğrafları siler (yalnızca bu ilana ait olanları); silinen yolları döndürür. */
    public function deleteImages(int $listingId, array $imageIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $imageIds)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $sel = $this->db->prepare("SELECT path FROM listing_images WHERE listing_id = ? AND id IN ({$in})");
        $sel->execute([$listingId, ...$ids]);
        $paths = $sel->fetchAll(PDO::FETCH_COLUMN);
        $this->db->prepare("DELETE FROM listing_images WHERE listing_id = ? AND id IN ({$in})")->execute([$listingId, ...$ids]);
        return $paths;
    }

    /** Seçilen fotoğrafı kapak yapar; diğerlerinin sırası korunur. */
    public function setCover(int $listingId, int $imageId): void
    {
        $order = 1;
        foreach ($this->images($listingId) as $img) {
            $new = $img['id'] === $imageId ? 0 : $order++;
            $this->db->prepare('UPDATE listing_images SET sort_order = ? WHERE id = ?')->execute([$new, $img['id']]);
        }
    }

    /** İşlemleri tek bir veritabanı işlemi (transaction) içinde çalıştırır. */
    public function transaction(callable $fn): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $fn();
            $this->db->commit();
            return $result;
        } catch (\Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }

    // --- Favoriler ----------------------------------------------------------

    /** @return list<int> */
    public function favoriteIds(int $userId): array
    {
        $st = $this->db->prepare('SELECT listing_id FROM favorites WHERE user_id = ?');
        $st->execute([$userId]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    public function favorites(int $userId): array
    {
        $st = $this->db->prepare(self::SELECT . ' JOIN favorites f ON f.listing_id = l.id AND f.user_id = ?
                                                  ORDER BY f.created_at DESC');
        $st->execute([$userId]);
        return $st->fetchAll();
    }

    /** Favoriye ekler ya da çıkarır; yeni durumu döndürür. */
    public function toggleFavorite(int $userId, int $listingId): bool
    {
        $del = $this->db->prepare('DELETE FROM favorites WHERE user_id = ? AND listing_id = ?');
        $del->execute([$userId, $listingId]);
        if ($del->rowCount() > 0) {
            return false;
        }
        $this->db->prepare('INSERT INTO favorites (user_id, listing_id) VALUES (?, ?)')->execute([$userId, $listingId]);
        return true;
    }

    private function values(array $d): array
    {
        return [
            (int) $d['category_id'],
            $d['brand_id'] !== '' ? (int) $d['brand_id'] : null,
            $d['age_range_id'] !== '' ? (int) $d['age_range_id'] : null,
            $d['title'],
            $d['description'],
            (int) $d['price'],
            $d['condition'],
            $d['city'],
        ];
    }
}
