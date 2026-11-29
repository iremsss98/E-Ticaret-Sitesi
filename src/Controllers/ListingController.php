<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\ListingRepository;
use RuntimeException;

final class ListingController extends Controller
{
    private const FIELDS = ['title', 'description', 'price', 'category_id', 'brand_id', 'age_range_id', 'condition', 'city'];

    /** Bir ilandaki en fazla fotoğraf sayısı. */
    public const MAX_IMAGES = 8;

    /** İlan arama / listeleme: /ilanlar?q=&kategori=&marka=&yas=&durum=&min=&max=&sirala=&sayfa= */
    public function index(): Response
    {
        $r = $this->request;
        $category = $r->query('kategori') !== '' ? $this->catalog->categoryBySlug($r->query('kategori')) : null;
        $brand    = $r->query('marka') !== '' ? $this->catalog->brandBySlug($r->query('marka')) : null;
        return $this->browse('/ilanlar', $category, $brand);
    }

    /** Kategori sayfası: /kategori/giyim (alt kategoriler dahil) */
    public function byCategory(string $slug): Response
    {
        $category = $this->catalog->categoryBySlug($slug) ?? throw new HttpException(404, 'Böyle bir kategori yok.');
        $brand = $this->request->query('marka') !== '' ? $this->catalog->brandBySlug($this->request->query('marka')) : null;
        return $this->browse('/kategori/' . $slug, $category, $brand, categoryInPath: true);
    }

    /** Marka sayfası: /marka/lego */
    public function byBrand(string $slug): Response
    {
        $brand = $this->catalog->brandBySlug($slug) ?? throw new HttpException(404, 'Böyle bir marka yok.');
        $category = $this->request->query('kategori') !== '' ? $this->catalog->categoryBySlug($this->request->query('kategori')) : null;
        return $this->browse('/marka/' . $slug, $category, $brand, brandInPath: true);
    }

    /**
     * Ortak listeleme. Kategori veya marka adresin parçasıysa ($...InPath)
     * sorgu dizgisine tekrar yazılmaz.
     */
    private function browse(string $basePath, ?array $category, ?array $brand, bool $categoryInPath = false, bool $brandInPath = false): Response
    {
        $r = $this->request;
        $ageIds = $this->catalog->ids($this->catalog->ageRanges());
        $age    = (int) $r->query('yas');
        $sort   = array_key_exists($r->query('sirala'), ListingRepository::SORTS) ? $r->query('sirala') : 'yeni';
        $min    = filter_var($r->query('min'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $max    = filter_var($r->query('max'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $categoryIds = $category ? $this->catalog->categoryIdsWithChildren($category) : null;

        $filters = [
            'q'            => mb_substr($r->query('q'), 0, 100),
            'category_ids' => $categoryIds,
            'brand_id'     => $brand['id'] ?? null,
            'age_range_id' => in_array($age, $ageIds, true) ? $age : null,
            'condition'    => array_key_exists($r->query('durum'), LISTING_CONDITIONS) ? $r->query('durum') : null,
            'min_price'    => $min === false ? null : $min,
            'max_price'    => $max === false ? null : $max,
            'sort'         => $sort,
        ];

        $perPage = (int) $this->config['listings_per_page'];
        $page = max(1, (int) $r->query('sayfa', '1'));
        $active = array_filter($filters, static fn ($v) => $v !== null && $v !== '' && $v !== []);
        $result = $this->listings->search($active, $page, $perPage);
        $pages = max(1, (int) ceil($result['total'] / $perPage));
        if ($page > $pages) {
            $page = $pages;
            $result = $this->listings->search($active, $page, $perPage);
        }

        // Sayfalama, sıralama ve filtre bağlantıları için mevcut filtreler (adres biçiminde).
        $query = [
            'q' => $filters['q'],
            'kategori' => $categoryInPath ? null : ($category['slug'] ?? null),
            'marka' => $brandInPath ? null : ($brand['slug'] ?? null),
            'yas' => $filters['age_range_id'], 'durum' => $filters['condition'],
            'min' => $filters['min_price'], 'max' => $filters['max_price'],
            'sirala' => $sort !== 'yeni' ? $sort : null,
        ];

        $parent = $category ? $this->catalog->parentOf($category) : null;
        $title = match (true) {
            $category && $brand => $brand['name'] . ' · ' . $category['name'],
            $category !== null  => $category['name'],
            $brand !== null     => $brand['name'],
            $filters['q'] !== '' => '“' . $filters['q'] . '” için sonuçlar',
            default             => 'Tüm ilanlar',
        };

        // Marka filtresinde yalnızca bu kategoride ilanı olan markalar (ve seçili marka) gösterilir.
        $brandOptions = array_values(array_filter(
            $this->catalog->brandsWithCounts($categoryIds),
            static fn ($b) => $b['listing_count'] > 0 || ($brand && $b['id'] === $brand['id'])
        ));

        return $this->render('listings/index', [
            'title'        => $title,
            'items'        => $result['items'],
            'total'        => $result['total'],
            'page'         => min($page, $pages),
            'pages'        => $pages,
            'basePath'     => $basePath,
            'query'        => $query,
            'category'     => $category,
            'parent'       => $parent,
            'brand'        => $brand,
            'categoryInPath' => $categoryInPath,
            'brandInPath'  => $brandInPath,
            // Ana kategoride alt kategoriler, alt kategoride kardeşleri gösterilir.
            'subcategories' => $category
                ? array_map(fn (int $id) => $this->catalog->category($id), ($parent ?? $category)['children'])
                : [],
            'brandOptions' => $brandOptions,
            'brandCategories' => $brandInPath ? $this->catalog->categoriesForBrand($brand['id']) : [],
        ]);
    }

    public function show(int $id): Response
    {
        $listing = $this->findOrFail($id);
        $userId = $this->session->userId();
        return $this->render('listings/show', [
            'title'      => $listing['title'],
            'listing'    => $listing,
            'images'     => $this->listings->images($id),
            'isOwner'    => $userId === (int) $listing['user_id'],
            'isFavorite' => $userId !== null && in_array($id, $this->listings->favoriteIds($userId), true),
            'similar'    => $this->listings->similar($listing, 4),
        ]);
    }

    public function create(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $user = $this->users->find($this->userId());
        return $this->form(null, ['city' => $user['city'] ?? '', 'condition' => 'good']);
    }

    public function store(): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $this->verifyCsrf();
        [$data, $v] = $this->validate();

        $files = $this->request->files('images');
        if (!$files) {
            $v->addError('images', 'En az bir fotoğraf ekle.');
        } elseif (count($files) > self::MAX_IMAGES) {
            $v->addError('images', 'En fazla ' . self::MAX_IMAGES . ' fotoğraf ekleyebilirsin.');
        }
        $paths = $v->fails() ? [] : $this->storeImages($files, $v);
        if ($v->fails()) {
            return $this->back('/ilan-ver', $data, $v->errors());
        }

        try {
            $id = $this->listings->transaction(function () use ($data, $paths) {
                $id = $this->listings->create($this->userId(), $data);
                $this->listings->addImages($id, $paths);
                return $id;
            });
        } catch (\Throwable $ex) {
            array_map([$this->uploader, 'delete'], $paths);
            throw $ex;
        }
        $this->session->flash('İlanın yayında!');
        return Response::redirect("/ilan/{$id}");
    }

    public function edit(int $id): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $listing = $this->findOwnedOrFail($id);
        return $this->form($listing, array_map(static fn ($v) => (string) $v, $listing));
    }

    public function update(int $id): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $this->verifyCsrf();
        $listing = $this->findOwnedOrFail($id);
        [$data, $v] = $this->validate();

        // Mevcut fotoğraflar: silinecekler ve yeni kapak yalnızca bu ilana ait kimliklerden seçilebilir.
        $existingIds = array_column($this->listings->images($id), 'id');
        $deleteIds = array_values(array_intersect($existingIds, array_map('intval', $this->request->inputList('delete_images'))));
        $coverId = (int) $this->request->input('cover');
        $coverId = in_array($coverId, $existingIds, true) && !in_array($coverId, $deleteIds, true) ? $coverId : 0;

        $files = $this->request->files('images');
        $total = count($existingIds) - count($deleteIds) + count($files);
        if ($total < 1) {
            $v->addError('images', 'İlanda en az bir fotoğraf kalmalı.');
        } elseif ($total > self::MAX_IMAGES) {
            $v->addError('images', 'Bir ilanda en fazla ' . self::MAX_IMAGES . ' fotoğraf olabilir (şu an ' . $total . ').');
        }
        $paths = $v->fails() ? [] : $this->storeImages($files, $v);
        if ($v->fails()) {
            return $this->back("/ilan/{$id}/duzenle", $data, $v->errors());
        }

        try {
            $removed = $this->listings->transaction(function () use ($id, $data, $deleteIds, $paths, $coverId) {
                $this->listings->update($id, $data);
                $removed = $this->listings->deleteImages($id, $deleteIds);
                $this->listings->addImages($id, $paths);
                if ($coverId) {
                    $this->listings->setCover($id, $coverId);
                }
                return $removed;
            });
        } catch (\Throwable $ex) {
            array_map([$this->uploader, 'delete'], $paths);
            throw $ex;
        }
        // Dosyalar yalnızca veritabanı işlemi başarılı olduktan sonra silinir.
        array_map([$this->uploader, 'delete'], $removed);

        $this->session->flash('İlan güncellendi.');
        return Response::redirect("/ilan/{$id}");
    }

    public function destroy(int $id): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $this->verifyCsrf();
        $this->findOwnedOrFail($id);
        $paths = array_column($this->listings->images($id), 'path');
        $this->listings->delete($id);
        array_map([$this->uploader, 'delete'], $paths);
        $this->session->flash('İlan silindi.');
        return Response::redirect('/hesabim');
    }

    /** Satıldı ↔ yayında. */
    public function toggleStatus(int $id): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $this->verifyCsrf();
        $listing = $this->findOwnedOrFail($id);
        $new = $listing['status'] === 'active' ? 'sold' : 'active';
        $this->listings->setStatus($id, $new);
        $this->session->flash($new === 'sold' ? 'İlan “satıldı” olarak işaretlendi.' : 'İlan tekrar yayında.');
        return Response::redirect($this->safeRedirectPath($this->request->input('back'), "/ilan/{$id}"));
    }

    public function toggleFavorite(int $id): Response
    {
        if ($r = $this->guard()) {
            return $r;
        }
        $this->verifyCsrf();
        $this->findOrFail($id);
        $added = $this->listings->toggleFavorite($this->userId(), $id);
        $this->session->flash($added ? 'Favorilere eklendi.' : 'Favorilerden çıkarıldı.');
        return Response::redirect($this->safeRedirectPath($this->request->input('back'), "/ilan/{$id}"));
    }

    // -------------------------------------------------------------------------

    private function form(?array $listing, array $defaults): Response
    {
        [$old, $errors] = $this->session->pullInput();
        return $this->render('listings/form', [
            'title'   => $listing ? 'İlanı düzenle' : 'Ücretsiz ilan ver',
            'listing' => $listing,
            'images'  => $listing ? $this->listings->images((int) $listing['id']) : [],
            'maxImages' => self::MAX_IMAGES,
            'maxFileBytes' => \App\App::maxUploadBytes((int) $this->config['uploads']['max_bytes']),
            'maxPostBytes' => self::iniBytes((string) ini_get('post_max_size')),
            'old'     => $old ?: $defaults,
            'errors'  => $errors,
        ]);
    }

    /** @return array{0: array, 1: Validator} */
    private function validate(): array
    {
        $data = [];
        foreach (self::FIELDS as $f) {
            $data[$f] = $this->request->input($f);
        }
        $data['price'] = preg_replace('/[^\d]/', '', $data['price']);

        $v = (new Validator($data))
            ->required('title', 'Başlık')->minLength('title', 5, 'Başlık')->maxLength('title', 120, 'Başlık')
            ->required('description', 'Açıklama')->minLength('description', 10, 'Açıklama')->maxLength('description', 3000, 'Açıklama')
            ->required('price', 'Fiyat')->integer('price', 1, 1_000_000, 'Fiyat')
            ->in('category_id', $this->catalog->selectableCategoryIds(), 'Bir alt kategori seçin.')
            ->optionalIn('brand_id', $this->catalog->ids($this->catalog->brands()), 'Geçersiz marka.')
            ->optionalIn('age_range_id', $this->catalog->ids($this->catalog->ageRanges()), 'Geçersiz yaş aralığı.')
            ->in('condition', array_keys(LISTING_CONDITIONS), 'Ürünün durumunu seçin.')
            ->required('city', 'Şehir')->maxLength('city', 60, 'Şehir');

        return [$data, $v];
    }

    /**
     * Fotoğrafları sırayla kaydeder. Biri geçersizse o ana kadar kaydedilenler
     * silinir ve hangi fotoğrafta sorun olduğu forma yazılır.
     *
     * @return list<string>
     */
    private function storeImages(array $files, Validator $v): array
    {
        $paths = [];
        foreach ($files as $i => $file) {
            try {
                $paths[] = $this->uploader->store($file);
            } catch (RuntimeException $ex) {
                array_map([$this->uploader, 'delete'], $paths);
                $name = $file['name'] !== '' ? '“' . mb_strimwidth($file['name'], 0, 40, '…') . '”' : ($i + 1) . '. fotoğraf';
                $v->addError('images', $name . ': ' . $ex->getMessage());
                return [];
            }
        }
        return $paths;
    }

    private function findOrFail(int $id): array
    {
        return $this->listings->find($id) ?? throw new HttpException(404, 'Bu ilan bulunamadı ya da kaldırılmış.');
    }

    private function findOwnedOrFail(int $id): array
    {
        $listing = $this->findOrFail($id);
        if ((int) $listing['user_id'] !== $this->userId()) {
            throw new HttpException(403, 'Bu ilan size ait değil.');
        }
        return $listing;
    }
}
