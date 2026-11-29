<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Form doğrulayıcı. Kurallar zincirlenir, ilk hata alana yazılır:
 *
 *   $v = new Validator($data);
 *   $v->required('title', 'Başlık')->maxLength('title', 120, 'Başlık');
 *   if ($v->fails()) { $v->errors(); }
 */
final class Validator
{
    private array $errors = [];

    public function __construct(private readonly array $data)
    {
    }

    private function value(string $field): string
    {
        $v = $this->data[$field] ?? '';
        return is_string($v) ? $v : '';
    }

    private function error(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;
        return $this;
    }

    public function required(string $field, string $label): self
    {
        return trim($this->value($field)) === '' ? $this->error($field, "{$label} boş bırakılamaz.") : $this;
    }

    public function maxLength(string $field, int $max, string $label): self
    {
        return mb_strlen($this->value($field)) > $max ? $this->error($field, "{$label} en fazla {$max} karakter olabilir.") : $this;
    }

    public function minLength(string $field, int $min, string $label): self
    {
        return mb_strlen($this->value($field)) < $min ? $this->error($field, "{$label} en az {$min} karakter olmalıdır.") : $this;
    }

    public function email(string $field): self
    {
        return filter_var($this->value($field), FILTER_VALIDATE_EMAIL) === false
            ? $this->error($field, 'Geçerli bir e-posta adresi girin.') : $this;
    }

    /** Türkiye cep/sabit hat: 10-11 rakam, boşluk/tire/parantez serbest. */
    public function phone(string $field): self
    {
        $digits = preg_replace('/\D/', '', $this->value($field));
        $digits = preg_replace('/^90/', '', $digits);
        return !preg_match('/^0?\d{10}$/', $digits) ? $this->error($field, 'Geçerli bir telefon numarası girin.') : $this;
    }

    public function integer(string $field, int $min, int $max, string $label): self
    {
        $ok = filter_var($this->value($field), FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        return $ok === false ? $this->error($field, "{$label} {$min} ile {$max} arasında bir tam sayı olmalıdır.") : $this;
    }

    /** Değer verilen listede olmalı (ör. veritabanındaki kategori kimlikleri). */
    public function in(string $field, array $allowed, string $message): self
    {
        return !in_array($this->value($field), array_map('strval', $allowed), true) ? $this->error($field, $message) : $this;
    }

    /** Boş olabilir; doluysa listede olmalı. */
    public function optionalIn(string $field, array $allowed, string $message): self
    {
        return $this->value($field) === '' ? $this : $this->in($field, $allowed, $message);
    }

    public function same(string $field, string $other, string $message): self
    {
        return $this->value($field) !== $this->value($other) ? $this->error($field, $message) : $this;
    }

    public function addError(string $field, string $message): self
    {
        return $this->error($field, $message);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
