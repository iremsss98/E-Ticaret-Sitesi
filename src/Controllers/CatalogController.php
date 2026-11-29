<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;

/** Kategori ve marka dizinleri. */
final class CatalogController extends Controller
{
    public function categories(): Response
    {
        return $this->render('catalog/categories', [
            'title'       => 'Tüm kategoriler',
            'description' => 'KİDGO kategorileri: bebek arabası, giyim, ayakkabı, oyuncak, mobilya, kitap, beslenme ve daha fazlası.',
            'tree'        => $this->catalog->tree(),
        ]);
    }

    public function brands(): Response
    {
        // Markaları baş harflerine göre grupla (Türkçe alfabe sırasıyla).
        $groups = [];
        foreach ($this->catalog->brands() as $b) {
            $letter = mb_strtoupper(mb_substr($b['name'], 0, 1));
            $letter = ['i' => 'İ'][$letter] ?? $letter;
            $groups[$letter][] = $b;
        }

        return $this->render('catalog/brands', [
            'title'       => 'Markalar',
            'description' => 'KİDGO\'da ilanı olan bebek ve çocuk markaları.',
            'groups'      => $groups,
            'popular'     => $this->catalog->popularBrands(8),
            'total'       => count($this->catalog->brands()),
        ]);
    }
}
