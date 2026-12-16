<?php
/**
 * Model produk (barang, jasa, dessert).
 */
class Product extends Model
{
    public function all(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['active', 'inactive'], true)) {
            $where[] = 'p.status = ?';
            $params[] = $filters['status'];
        }

        $sql = 'SELECT p.*, c.name AS category_name
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY p.created_at DESC, p.id DESC';

        return $this->fetchAll($sql, $params);
    }

    public function available(array $filters = []): array
    {
        $where = "p.status = 'active' AND p.stock > 0";
        $params = [];

        if (!empty($filters['category_id'])) {
            $ids = (array) $filters['category_id'];
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $where .= " AND p.category_id IN ($placeholders)";
            $params = array_merge($params, array_map('intval', $ids));
        }

        return $this->fetchAll(
            "SELECT p.*, c.name AS category_name
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE $where
             ORDER BY c.name ASC, p.name ASC",
            $params
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT p.*, c.name AS category_name
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?',
            [$id]
        );
    }

    public function create(array $data, ?int $userId = null): int
    {
        $this->execute(
            'INSERT INTO products
                (category_id, name, description, price, min_price, max_price, stock, image, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
            [
                $data['category_id'], $data['name'], $data['description'], $data['price'],
                $data['min_price'], $data['max_price'], $data['stock'], $data['image'], $data['status'],
            ]
        );
        $id = $this->lastId();
        if ((int) $data['stock'] > 0) {
            (new StockMovement())->record(
                $id, $userId, 'in', (int) $data['stock'], 'Stok awal produk'
            );
        }
        return $id;
    }

    public function update(int $id, array $data, ?int $userId = null): void
    {
        $old = $this->find($id);
        $this->execute(
            'UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, min_price = ?,
                    max_price = ?, stock = ?, image = ?, status = ?, updated_at = NOW()
             WHERE id = ?',
            [
                $data['category_id'], $data['name'], $data['description'], $data['price'],
                $data['min_price'], $data['max_price'], $data['stock'], $data['image'], $data['status'], $id,
            ]
        );

        if ($old) {
            $diff = (int) $data['stock'] - (int) $old['stock'];
            if ($diff !== 0) {
                (new StockMovement())->record(
                    $id, $userId, 'adjustment', $diff, 'Penyesuaian stok melalui edit produk'
                );
            }
        }
    }

    public function setStatus(int $id, string $status): void
    {
        $this->execute('UPDATE products SET status = ?, updated_at = NOW() WHERE id = ?', [$status, $id]);
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM products WHERE id = ?', [$id]);
    }

    public function toApi(array $product): array
    {
        $price = (float) $product['price'];
        $min = (float) $product['min_price'];
        $max = (float) $product['max_price'];
        $hasRange = $max > $min && $min > 0;

        return [
            'id'            => (int) $product['id'],
            'name'          => $product['name'],
            'category_id'   => (int) $product['category_id'],
            'category_name' => $product['category_name'] ?? '-',
            'description'   => $product['description'] ?? '',
            'price'         => $hasRange ? $min : $price,
            'base_price'    => $price,
            'min_price'     => $hasRange ? $min : $price,
            'max_price'     => $hasRange ? $max : $price,
            'has_range'     => $hasRange,
            'price_label'   => $hasRange
                ? format_rupiah($min, false) . ' - ' . format_rupiah($max, false)
                : format_rupiah($price, false),
            'price_display' => $hasRange
                ? format_rupiah($min) . ' - ' . format_rupiah($max)
                : format_rupiah($price),
            'stock'         => (int) $product['stock'],
            'image'         => $product['image'],
            'image_url'     => product_image($product['image']),
            'status'        => $product['status'],
            'status_label'  => status_label($product['status']),
        ];
    }
}
