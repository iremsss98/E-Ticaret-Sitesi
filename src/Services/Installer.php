<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Veritabanı tablolarını kurar, örnek verileri yükler ve yüklenen fotoğrafları temizler.
 * bin/install.php ve entegrasyon testleri tarafından kullanılır.
 */
final class Installer
{
    public function __construct(private readonly PDO $db, private readonly string $basePath)
    {
    }

    /** Tabloları sıfırdan oluşturur (mevcut veriler silinir). */
    public function installSchema(): int
    {
        return $this->runFile($this->basePath . '/database/schema.sql');
    }

    public function seed(): int
    {
        return $this->runFile($this->basePath . '/database/seed.sql');
    }

    /** Kullanıcıların yüklediği fotoğrafları siler (demo sıfırlama için). */
    public function clearUploads(string $dir): int
    {
        $n = 0;
        foreach (glob($dir . '/*.{jpg,png,webp}', GLOB_BRACE) ?: [] as $file) {
            $n += (int) @unlink($file);
        }
        return $n;
    }

    /** Tabloların kurulu olup olmadığı. */
    public function isInstalled(): bool
    {
        return (bool) $this->db->query("SHOW TABLES LIKE 'listings'")->fetchColumn();
    }

    /** Bir SQL dosyasındaki ifadeleri sırayla çalıştırır; çalıştırılan ifade sayısını döndürür. */
    public function runFile(string $file): int
    {
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new \RuntimeException("SQL dosyası okunamadı: {$file}");
        }
        $statements = self::splitStatements($sql);
        foreach ($statements as $statement) {
            $this->db->exec($statement);
        }
        return count($statements);
    }

    /**
     * SQL metnini ifadelere böler. Tırnak içindeki ";" karakterlerini ve
     * "--" ile başlayan yorum satırlarını doğru işler.
     *
     * @return list<string>
     */
    public static function splitStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $quote = null;
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];

            if ($quote !== null) {
                $buffer .= $ch;
                if ($ch === '\\' && $i + 1 < $len) {
                    $buffer .= $sql[++$i];
                } elseif ($ch === $quote) {
                    if ($i + 1 < $len && $sql[$i + 1] === $quote) {
                        $buffer .= $sql[++$i];   // '' kaçışı
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }

            if ($ch === '-' && ($sql[$i + 1] ?? '') === '-') {
                $end = strpos($sql, "\n", $i);
                $i = $end === false ? $len : $end;
                $buffer .= "\n";
                continue;
            }
            if ($ch === "'" || $ch === '"' || $ch === '`') {
                $quote = $ch;
            }
            if ($ch === ';') {
                if (trim($buffer) !== '') {
                    $statements[] = trim($buffer);
                }
                $buffer = '';
                continue;
            }
            $buffer .= $ch;
        }
        if (trim($buffer) !== '') {
            $statements[] = trim($buffer);
        }
        return $statements;
    }
}
