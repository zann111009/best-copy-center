<?php
/**
 * Model pengguna dan token remember-me.
 */
class User extends Model
{
    public function all(): array
    {
        return $this->fetchAll(
            'SELECT id, name, username, role, is_active, created_at
             FROM users ORDER BY role ASC, name ASC'
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public function findByUsername(string $username): ?array
    {
        return $this->fetchOne('SELECT * FROM users WHERE username = ? LIMIT 1', [$username]);
    }

    public function usernameExists(string $username, ?int $exceptId = null): bool
    {
        if ($exceptId) {
            return (bool) $this->fetchOne(
                'SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1',
                [$username, $exceptId]
            );
        }
        return (bool) $this->fetchOne('SELECT id FROM users WHERE username = ? LIMIT 1', [$username]);
    }

    public function create(string $name, string $username, string $password, string $role, int $isActive = 1): int
    {
        $this->execute(
            'INSERT INTO users (name, username, password, role, is_active, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())',
            [$name, $username, password_hash($password, PASSWORD_DEFAULT), $role, $isActive]
        );
        return $this->lastId();
    }

    public function update(int $id, string $name, string $username, string $role, int $isActive, ?string $newPassword = null): void
    {
        if ($newPassword !== null && $newPassword !== '') {
            $this->execute(
                'UPDATE users SET name = ?, username = ?, role = ?, is_active = ?, password = ? WHERE id = ?',
                [$name, $username, $role, $isActive, password_hash($newPassword, PASSWORD_DEFAULT), $id]
            );
        } else {
            $this->execute(
                'UPDATE users SET name = ?, username = ?, role = ?, is_active = ? WHERE id = ?',
                [$name, $username, $role, $isActive, $id]
            );
        }
    }

    public function updateProfile(int $id, string $name, string $username): void
    {
        $this->execute('UPDATE users SET name = ?, username = ? WHERE id = ?', [$name, $username, $id]);
    }

    public function updatePassword(int $id, string $password): void
    {
        $this->execute('UPDATE users SET password = ? WHERE id = ?', [
            password_hash($password, PASSWORD_DEFAULT), $id,
        ]);
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM users WHERE id = ?', [$id]);
    }

    public function countAdmins(bool $activeOnly = true): int
    {
        $sql = "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'";
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }
        $row = $this->fetchOne($sql);
        return (int) ($row['total'] ?? 0);
    }

    public function storeRememberToken(int $userId, string $selector, string $tokenHash, string $expiresAt): void
    {
        $this->execute(
            'INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at, created_at)
             VALUES (?, ?, ?, ?, NOW())',
            [$userId, $selector, $tokenHash, $expiresAt]
        );
    }

    public function findRememberToken(string $selector): ?array
    {
        return $this->fetchOne('SELECT * FROM remember_tokens WHERE selector = ? LIMIT 1', [$selector]);
    }

    public function deleteRememberToken(string $selector): void
    {
        $this->execute('DELETE FROM remember_tokens WHERE selector = ?', [$selector]);
    }

    public function purgeExpiredRememberTokens(): void
    {
        $this->execute('DELETE FROM remember_tokens WHERE expires_at < NOW()');
    }
}
