<?php

declare(strict_types=1);

namespace EasyTravel;

use PDO;
use PDOException;

final class UserAccounts
{
    private const WINDOW_MINUTES = 15;
    private const MAX_FAILURES_PER_ACCOUNT = 5;
    private const MAX_FAILURES_PER_IP = 30;

    public function __construct(private readonly PDO $db)
    {
    }

    /** @param array<string, mixed> $data */
    public function register(array $data): int
    {
        $input = new Input($data);
        $name = $input->text('name', 'Name', 2);
        $email = $input->email('email');
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        $input->check(mb_strlen($password) >= 8, 'password', 'Use at least 8 characters.');
        // bcrypt ignores everything after 72 bytes, so refuse it instead.
        $input->check(strlen($password) <= 72, 'password', 'Use at most 72 characters.');
        $input->check($password === ($data['password_confirm'] ?? null), 'password_confirm', 'The passwords do not match.');
        $input->validate();

        try {
            $this->db->prepare(
                'INSERT INTO users (name, email, password_hash, created_at) VALUES (?, ?, ?, ?)'
            )->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT), date('Y-m-d H:i:s')]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new ValidationException(['email' => 'An account already uses this email address.']);
            }
            throw $e;
        }

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<string, mixed>|null the user, or null when the login is wrong
     * @throws TooManyAttempts
     */
    public function authenticate(string $email, string $password, string $ip): ?array
    {
        $email = mb_substr(mb_strtolower(trim($email)), 0, 190);
        $this->assertNotThrottled($email, $ip);

        $query = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $query->execute([$email]);
        $user = $query->fetch() ?: null;

        // Verify against a dummy hash too, so timing does not reveal which emails exist.
        static $dummy;
        $dummy ??= password_hash('no such user', PASSWORD_BCRYPT);
        $valid = password_verify($password, $user['password_hash'] ?? $dummy);

        if ($user === null || !$valid) {
            $this->db->prepare('INSERT INTO login_attempts (email, ip, attempted_at) VALUES (?, ?, ?)')
                ->execute([$email, $ip, date('Y-m-d H:i:s')]);

            return null;
        }
        $this->db->prepare('DELETE FROM login_attempts WHERE email = ? AND ip = ?')->execute([$email, $ip]);

        return $user;
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $query = $this->db->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
        $query->execute([$id]);

        return $query->fetch() ?: null;
    }

    public function promoteToAdmin(string $email): bool
    {
        $query = $this->db->prepare("UPDATE users SET role = 'admin' WHERE email = ?");
        $query->execute([mb_strtolower(trim($email))]);

        return $query->rowCount() === 1;
    }

    private function assertNotThrottled(string $email, string $ip): void
    {
        $since = date('Y-m-d H:i:s', time() - self::WINDOW_MINUTES * 60);
        $this->db->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([$since]);
        $query = $this->db->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(email = ?), 0) AS account FROM login_attempts WHERE ip = ?');
        $query->execute([$email, $ip]);
        $failures = $query->fetch();
        if ($failures['account'] >= self::MAX_FAILURES_PER_ACCOUNT || $failures['total'] >= self::MAX_FAILURES_PER_IP) {
            throw new TooManyAttempts('Too many failed attempts. Try again in ' . self::WINDOW_MINUTES . ' minutes.');
        }
    }
}
