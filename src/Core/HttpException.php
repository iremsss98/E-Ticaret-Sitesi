<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** Kullanıcıya hata sayfası olarak gösterilecek HTTP hatası. */
final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message !== '' ? $message : match ($status) {
            400 => 'Geçersiz istek.',
            403 => 'Bu işlem için yetkiniz yok.',
            404 => 'Aradığınız sayfa bulunamadı.',
            405 => 'Bu işlem desteklenmiyor.',
            default => 'Bir hata oluştu.',
        });
    }
}
