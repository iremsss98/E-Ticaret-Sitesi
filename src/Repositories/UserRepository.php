<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $st = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([mb_strtolower($email)]);
        return $st->fetch() ?: null;
    }

    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        $st = $this->db->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
        $st->execute([mb_strtolower($email), $exceptId ?? 0]);
        return (bool) $st->fetchColumn();
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare('INSERT INTO users (first_name, last_name, email, phone, city, password_hash)
                                  VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([
            $d['first_name'], $d['last_name'], mb_strtolower($d['email']), $d['phone'],
            $d['city'] !== '' ? $d['city'] : null,
            password_hash($d['password'], PASSWORD_DEFAULT),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $id, array $d): void
    {
        $st = $this->db->prepare('UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, city = ? WHERE id = ?');
        $st->execute([$d['first_name'], $d['last_name'], mb_strtolower($d['email']), $d['phone'], $d['city'] !== '' ? $d['city'] : null, $id]);
    }

    public function updatePassword(int $id, string $password): void
    {
        $st = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $st->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }
}
