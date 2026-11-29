<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query = [],
        private readonly array $post = [],
        private readonly array $files = [],
    ) {
    }

    /** PHP süper globallerinden istek oluşturur; $basePath adres yolundan çıkarılır. */
    public static function fromGlobals(string $basePath): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = rawurldecode($path);
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }
        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php'));
        }
        $path = '/' . trim($path, '/');

        return new self(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), $path, $_GET, $_POST, $_FILES);
    }

    /** Sorgu parametresini metin olarak döndürür (dizi gelirse yok sayılır). */
    public function query(string $key, string $default = ''): string
    {
        $v = $this->query[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    public function input(string $key, string $default = ''): string
    {
        $v = $this->post[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    /** Şifre gibi kırpılmaması gereken alanlar için ham değer. */
    public function raw(string $key): string
    {
        $v = $this->post[$key] ?? '';
        return is_string($v) ? $v : '';
    }

    public function file(string $key): ?array
    {
        $f = $this->files[$key] ?? null;
        return is_array($f) && isset($f['error']) && !is_array($f['error']) ? $f : null;
    }

    /**
     * Çoklu dosya alanını (<input type="file" name="images[]" multiple>) dosya listesine çevirir.
     * Boş bırakılan alanlar atlanır.
     *
     * @return list<array{name: string, tmp_name: string, error: int, size: int}>
     */
    public function files(string $key): array
    {
        $f = $this->files[$key] ?? null;
        if (!is_array($f) || !isset($f['error'])) {
            return [];
        }
        if (!is_array($f['error'])) {
            return $f['error'] === UPLOAD_ERR_NO_FILE ? [] : [$f];
        }
        $list = [];
        foreach ($f['error'] as $i => $error) {
            if ($error === UPLOAD_ERR_NO_FILE || is_array($error)) {
                continue;
            }
            $list[] = [
                'name'     => (string) ($f['name'][$i] ?? ''),
                'tmp_name' => (string) ($f['tmp_name'][$i] ?? ''),
                'error'    => (int) $error,
                'size'     => (int) ($f['size'][$i] ?? 0),
            ];
        }
        return $list;
    }

    /** Dizi biçimindeki form alanı (name="x[]"); yalnızca metin değerler. @return list<string> */
    public function inputList(string $key): array
    {
        $v = $this->post[$key] ?? [];
        return is_array($v) ? array_values(array_filter($v, 'is_string')) : [];
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }
}
