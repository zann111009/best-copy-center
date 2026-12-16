<?php
/**
 * Model kategori produk.
 */
class Category extends Model
{
    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM categories ORDER BY name ASC');
    }

    public function allWithCount(): array
    {
        return $this->fetchAll(
            'SELECT c.*, COUNT(p.id) AS product_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id
             GROUP BY c.id
             ORDER BY c.name ASC'
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        if ($exceptId) {
            return (bool) $this->fetchOne(
                'SELECT id FROM categories WHERE LOWER(name) = LOWER(?) AND id <> ? LIMIT 1',
                [$name, $exceptId]
            );
        }
        return (bool) $this->fetchOne('SELECT id FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1', [$name]);
    }

    public function create(string $name, string $description = ''): int
    {
        $this->execute(
            'INSERT INTO categories (name, description, created_at) VALUES (?, ?, NOW())',
            [$name, $description]
        );
        return $this->lastId();
    }

    public function update(int $id, string $name, string $description = ''): void
    {
        $this->execute('UPDATE categories SET name = ?, description = ? WHERE id = ?', [$name, $description, $id]);
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM categories WHERE id = ?', [$id]);
    }

    public function productCount(int $id): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM products WHERE category_id = ?', [$id]);
        return (int) ($row['total'] ?? 0);
    }

    public function isUsedByTransactions(int $id): bool
    {
        return (bool) $this->fetchOne(
            'SELECT p.id FROM products p
             INNER JOIN transaction_details td ON td.product_id = p.id
             WHERE p.category_id = ? LIMIT 1',
            [$id]
        );
    }
}
