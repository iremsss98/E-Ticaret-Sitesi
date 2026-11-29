<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * templates/ altındaki PHP şablonlarını çizer. Her sayfa varsayılan olarak
 * templates/layout.php içine yerleştirilir.
 */
final class View
{
    /** Tüm şablonlarda kullanılabilen ortak değişkenler. */
    private array $shared = [];

    public function __construct(private readonly string $templateDir)
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    public function render(string $template, array $data = [], ?string $layout = 'layout'): string
    {
        $content = $this->partial($template, $data);
        if ($layout === null) {
            return $content;
        }
        return $this->partial($layout, $data + ['content' => $content]);
    }

    /** Bir şablon parçasını çizer ve çıktıyı döndürür. */
    public function partial(string $template, array $data = []): string
    {
        $file = $this->templateDir . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Şablon bulunamadı: {$template}");
        }
        $view = $this;
        extract($this->shared + ['view' => $view], EXTR_SKIP);
        extract($data, EXTR_OVERWRITE);

        ob_start();
        try {
            require $file;
        } catch (\Throwable $ex) {
            ob_end_clean();
            throw $ex;
        }
        return (string) ob_get_clean();
    }
}
