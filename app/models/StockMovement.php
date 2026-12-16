<?php
/**
 * Model pergerakan stok.
 */
class StockMovement extends Model
{
    public function record(int $productId, ?int $userId, string $type, int $quantity, string $description = ''): void
    {
        $this->execute(
            'INSERT INTO stock_movements (product_id, user_id, movement_type, quantity, description, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())',
            [$productId, $userId, $type, $quantity, $description]
        );
    }

    public function byProduct(int $productId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        return $this->fetchAll(
            "SELECT sm.*, u.name AS user_name
             FROM stock_movements sm
             LEFT JOIN users u ON u.id = sm.user_id
             WHERE sm.product_id = ?
             ORDER BY sm.created_at DESC, sm.id DESC
             LIMIT {$limit}",
            [$productId]
        );
    }
}
