<?php
/**
 * Model transaksi, detail transaksi, stok, dan laporan.
 */
class Transaction extends Model
{
    /**
     * Menyimpan transaksi secara atomik (BEGIN / COMMIT / ROLLBACK).
     * Mengembalikan data transaksi lengkap.
     */
    public function createTransaction(
        array $items,
        int $userId,
        string $paymentMethod,
        float $paidAmount,
        ?string $idempotencyKey = null,
        string $customerName = ''
    ): array {
        if (empty($items)) {
            throw new RuntimeException('Keranjang masih kosong.');
        }
        if (count($items) > 100) {
            throw new RuntimeException('Jumlah item pada keranjang terlalu banyak.');
        }
        if (!in_array($paymentMethod, ['Tunai', 'Transfer', 'Piutang'], true)) {
            throw new RuntimeException('Metode pembayaran tidak valid.');
        }

        // Idempotency: request yang sama tidak boleh membuat transaksi ganda.
        if ($idempotencyKey) {
            $existing = $this->fetchOne(
                'SELECT id FROM transactions WHERE idempotency_key = ? LIMIT 1',
                [$idempotencyKey]
            );
            if ($existing) {
                $detail = $this->findDetail((int) $existing['id']);
                $detail['duplicate'] = true;
                return $detail;
            }
        }

        $pdo = $this->db;
        $invoiceNumber = null;

        try {
            $pdo->beginTransaction();

            $normalized = [];
            $requiredByProduct = [];
            $productIds = [];

            foreach ($items as $item) {
                $productId = isset($item['id']) ? (int) $item['id'] : 0;
                $quantity = isset($item['quantity']) ? (int) $item['quantity'] : 0;
                if ($productId <= 0 || $quantity <= 0) {
                    throw new RuntimeException('Terdapat item keranjang yang tidak valid.');
                }
                if ($quantity > 999) {
                    throw new RuntimeException('Jumlah item melebihi batas maksimum.');
                }
                $normalized[] = [
                    'product_id' => $productId,
                    'quantity'   => $quantity,
                    'price'      => isset($item['price']) && is_numeric($item['price']) ? (float) $item['price'] : null,
                ];
                $requiredByProduct[$productId] = ($requiredByProduct[$productId] ?? 0) + $quantity;
                $productIds[$productId] = $productId;
            }

            $productIds = array_values($productIds);
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $stmt = $pdo->prepare(
                "SELECT p.*, c.name AS category_name
                 FROM products p LEFT JOIN categories c ON c.id = p.category_id
                 WHERE p.id IN ($placeholders) FOR UPDATE"
            );
            $stmt->execute($productIds);
            $products = [];
            foreach ($stmt->fetchAll() as $row) {
                $products[(int) $row['id']] = $row;
            }

            $total = 0.0;
            $lines = [];
            foreach ($normalized as $item) {
                $product = $products[$item['product_id']] ?? null;
                if (!$product) {
                    throw new RuntimeException('Produk tidak ditemukan. Muat ulang halaman kasir.');
                }
                if ($product['status'] !== 'active') {
                    throw new RuntimeException('Produk "' . $product['name'] . '" sedang tidak aktif.');
                }
                if ((int) $product['stock'] < $requiredByProduct[$item['product_id']]) {
                    throw new RuntimeException(
                        'Stok "' . $product['name'] . '" tidak mencukupi. Tersedia ' . (int) $product['stock'] . ' item.'
                    );
                }

                $min = (float) $product['min_price'];
                $max = (float) $product['max_price'];
                $hasRange = $max > $min && $min > 0;
                if ($hasRange) {
                    $price = $item['price'] !== null ? $item['price'] : $min;
                    if ($price < $min - 0.001 || $price > $max + 0.001) {
                        throw new RuntimeException(
                            'Harga "' . $product['name'] . '" harus di antara ' . format_rupiah($min) . ' dan ' . format_rupiah($max) . '.'
                        );
                    }
                } else {
                    $price = (float) $product['price'];
                }

                $price = round($price, 2);
                $subtotal = round($price * $item['quantity'], 2);
                $total += $subtotal;

                $lines[] = [
                    'product_id'    => (int) $product['id'],
                    'product_name'  => $product['name'],
                    'category_name' => $product['category_name'] ?? '',
                    'price'         => $price,
                    'quantity'      => $item['quantity'],
                    'subtotal'      => $subtotal,
                ];
            }

            $total = round($total, 2);
            $paidAmount = round(max(0, $paidAmount), 2);

            if ($paymentMethod !== 'Piutang' && $paidAmount + 0.001 < $total) {
                throw new RuntimeException('Uang pembayaran kurang dari total transaksi.');
            }

            if ($paymentMethod === 'Piutang') {
                $paidAmount = min($paidAmount, $total);
            }

            $change = $paidAmount > $total ? round($paidAmount - $total, 2) : 0.0;
            $status = ($paidAmount + 0.001 < $total) ? 'piutang' : 'selesai';
            if ($paymentMethod === 'Piutang' && $status === 'selesai' && $customerName === '') {
                // Tetap selesai; pelanggan opsional.
                $status = 'selesai';
            }

            $invoiceNumber = $this->generateInvoiceNumber();

            $stmt = $pdo->prepare(
                'INSERT INTO transactions
                    (invoice_number, user_id, customer_name, total_amount, paid_amount, change_amount,
                     payment_method, status, idempotency_key, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $stmt->execute([
                $invoiceNumber, $userId, $customerName !== '' ? $customerName : null,
                $total, $paidAmount, $change, $paymentMethod, $status,
                $idempotencyKey ?: null,
            ]);
            $transactionId = (int) $pdo->lastInsertId();

            $detailStmt = $pdo->prepare(
                'INSERT INTO transaction_details
                    (transaction_id, product_id, product_name, category_name, price, quantity, subtotal)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ?, updated_at = NOW() WHERE id = ?');
            $movementStmt = $pdo->prepare(
                'INSERT INTO stock_movements
                    (product_id, user_id, movement_type, quantity, description, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW())'
            );

            foreach ($lines as $line) {
                $detailStmt->execute([
                    $transactionId, $line['product_id'], $line['product_name'], $line['category_name'],
                    $line['price'], $line['quantity'], $line['subtotal'],
                ]);
            }

            foreach ($requiredByProduct as $productId => $quantity) {
                $stockStmt->execute([$quantity, $productId]);
                $movementStmt->execute([
                    $productId, $userId, 'out', -$quantity, 'Penjualan ' . $invoiceNumber,
                ]);
            }

            $pdo->commit();
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Bila idempotency key bentrok karena request paralel, kembalikan transaksi yang sudah ada.
            if ($idempotencyKey && $e->getCode() === '23000') {
                $existing = $this->fetchOne(
                    'SELECT id FROM transactions WHERE idempotency_key = ? LIMIT 1',
                    [$idempotencyKey]
                );
                if ($existing) {
                    $detail = $this->findDetail((int) $existing['id']);
                    $detail['duplicate'] = true;
                    return $detail;
                }
            }
            error_log('[BCC TX] ' . $e->getMessage());
            throw new RuntimeException('Transaksi gagal disimpan. Silakan coba lagi.');
        }

        $result = $this->findDetail($transactionId);
        $result['duplicate'] = false;
        return $result;
    }

    public function generateInvoiceNumber(): string
    {
        $prefix = 'BCC-' . date('Ymd') . '-';
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $row = $this->fetchOne(
                'SELECT invoice_number FROM transactions WHERE invoice_number LIKE ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
                [$prefix . '%']
            );
            $last = $row ? (int) substr($row['invoice_number'], strlen($prefix)) : 0;
            $candidate = $prefix . str_pad((string) ($last + 1 + $attempt), 4, '0', STR_PAD_LEFT);
            $exists = $this->fetchOne('SELECT id FROM transactions WHERE invoice_number = ? LIMIT 1', [$candidate]);
            if (!$exists) {
                return $candidate;
            }
        }
        return $prefix . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Daftar transaksi dengan filter (dipakai halaman transaksi, laporan, dashboard).
     */
    public function getList(array $filters = [], ?int $onlyUserId = null, int $limit = 500): array
    {
        [$where, $params] = $this->buildFilters($filters, $onlyUserId);
        $limit = max(1, min(20000, $limit));

        $sql = "SELECT t.*, u.name AS cashier_name,
                    (SELECT GROUP_CONCAT(td.product_name ORDER BY td.id SEPARATOR ', ')
                     FROM transaction_details td WHERE td.transaction_id = t.id) AS product_names,
                    (SELECT td.category_name FROM transaction_details td
                     WHERE td.transaction_id = t.id ORDER BY td.id ASC LIMIT 1) AS category_name,
                    (SELECT COALESCE(SUM(td.quantity), 0) FROM transaction_details td
                     WHERE td.transaction_id = t.id) AS item_count,
                    (SELECT COUNT(*) FROM transaction_details td
                     WHERE td.transaction_id = t.id) AS line_count
                FROM transactions t
                INNER JOIN users u ON u.id = t.user_id";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY t.created_at DESC, t.id DESC LIMIT {$limit}";

        return array_map([$this, 'formatRow'], $this->fetchAll($sql, $params));
    }

    public function getSummary(array $filters = [], ?int $onlyUserId = null): array
    {
        [$where, $params] = $this->buildFilters($filters, $onlyUserId);
        $sql = "SELECT
                    COALESCE(SUM(CASE WHEN t.status <> 'dibatalkan' THEN 1 ELSE 0 END), 0) AS total_transaksi,
                    COALESCE(SUM(CASE WHEN t.status = 'selesai' THEN t.total_amount ELSE 0 END), 0) AS total_pendapatan,
                    COALESCE(SUM(CASE WHEN t.status = 'piutang' THEN (t.total_amount - t.paid_amount) ELSE 0 END), 0) AS total_piutang,
                    COALESCE(SUM(CASE WHEN t.status <> 'dibatalkan' THEN 1 ELSE 0 END), 0) AS count_active
                FROM transactions t";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $row = $this->fetchOne($sql, $params) ?: [];

        $itemsSql = "SELECT COALESCE(SUM(td.quantity), 0) AS total_item
                     FROM transaction_details td
                     INNER JOIN transactions t ON t.id = td.transaction_id";
        if ($where) {
            $itemsSql .= ' WHERE ' . implode(' AND ', $where);
        }
        $items = $this->fetchOne($itemsSql, $params) ?: [];

        return [
            'total_transaksi'  => (int) ($row['total_transaksi'] ?? 0),
            'total_pendapatan' => (float) ($row['total_pendapatan'] ?? 0),
            'total_piutang'    => (float) ($row['total_piutang'] ?? 0),
            'total_item'       => (int) ($items['total_item'] ?? 0),
        ];
    }

    public function findDetail(int $id, ?int $onlyUserId = null): ?array
    {
        $sql = 'SELECT t.*, u.name AS cashier_name, u.username AS cashier_username
                FROM transactions t INNER JOIN users u ON u.id = t.user_id
                WHERE t.id = ?';
        $params = [$id];
        if ($onlyUserId !== null) {
            $sql .= ' AND t.user_id = ?';
            $params[] = $onlyUserId;
        }
        $transaction = $this->fetchOne($sql, $params);
        if (!$transaction) {
            return null;
        }

        $details = $this->fetchAll(
            'SELECT * FROM transaction_details WHERE transaction_id = ? ORDER BY id ASC',
            [$id]
        );

        return [
            'id'               => (int) $transaction['id'],
            'invoice_number'   => $transaction['invoice_number'],
            'user_id'          => (int) $transaction['user_id'],
            'cashier_name'     => $transaction['cashier_name'],
            'customer_name'    => $transaction['customer_name'] ?: '-',
            'total_amount'     => (float) $transaction['total_amount'],
            'paid_amount'      => (float) $transaction['paid_amount'],
            'change_amount'    => (float) $transaction['change_amount'],
            'payment_method'   => $transaction['payment_method'],
            'status'           => $transaction['status'],
            'status_label'     => status_label($transaction['status']),
            'created_at'       => $transaction['created_at'],
            'waktu'            => format_tanggal($transaction['created_at'], true),
            'tanggal'          => format_tanggal($transaction['created_at']),
            'item_count'       => array_sum(array_map(static fn ($d) => (int) $d['quantity'], $details)),
            'remaining_amount' => max(0, (float) $transaction['total_amount'] - (float) $transaction['paid_amount']),
            'details'          => array_map(static function (array $d): array {
                return [
                    'id'            => (int) $d['id'],
                    'product_id'    => $d['product_id'] !== null ? (int) $d['product_id'] : null,
                    'product_name'  => $d['product_name'],
                    'category_name' => $d['category_name'] ?? '-',
                    'price'         => (float) $d['price'],
                    'quantity'      => (int) $d['quantity'],
                    'subtotal'      => (float) $d['subtotal'],
                ];
            }, $details),
        ];
    }

    public function updateStatus(int $id, string $status, ?float $paidAmount = null): array
    {
        if (!in_array($status, ['selesai', 'piutang', 'dibatalkan'], true)) {
            throw new RuntimeException('Status transaksi tidak valid.');
        }

        $pdo = $this->db;
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM transactions WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $transaction = $stmt->fetch();
            if (!$transaction) {
                throw new RuntimeException('Transaksi tidak ditemukan.');
            }

            $oldStatus = $transaction['status'];
            $details = $this->fetchAll('SELECT * FROM transaction_details WHERE transaction_id = ?', [$id]);

            if ($status === 'dibatalkan' && $oldStatus !== 'dibatalkan') {
                // Kembalikan stok.
                foreach ($details as $detail) {
                    if ($detail['product_id'] === null) {
                        continue;
                    }
                    $product = $this->fetchOne('SELECT id, name FROM products WHERE id = ?', [(int) $detail['product_id']]);
                    if ($product) {
                        $this->execute(
                            'UPDATE products SET stock = stock + ?, updated_at = NOW() WHERE id = ?',
                            [(int) $detail['quantity'], (int) $detail['product_id']]
                        );
                        $this->execute(
                            'INSERT INTO stock_movements (product_id, user_id, movement_type, quantity, description, created_at)
                             VALUES (?, ?, ?, ?, ?, NOW())',
                            [
                                (int) $detail['product_id'], Auth::id(), 'in', (int) $detail['quantity'],
                                'Pembatalan transaksi ' . $transaction['invoice_number'],
                            ]
                        );
                    }
                }
            } elseif ($oldStatus === 'dibatalkan' && $status !== 'dibatalkan') {
                // Aktifkan kembali: pastikan stok cukup lalu kurangi lagi.
                $required = [];
                foreach ($details as $detail) {
                    if ($detail['product_id'] !== null) {
                        $required[(int) $detail['product_id']] =
                            ($required[(int) $detail['product_id']] ?? 0) + (int) $detail['quantity'];
                    }
                }
                foreach ($required as $productId => $qty) {
                    $stmt = $pdo->prepare('SELECT name, stock FROM products WHERE id = ? FOR UPDATE');
                    $stmt->execute([$productId]);
                    $product = $stmt->fetch();
                    if (!$product) {
                        throw new RuntimeException('Produk pada transaksi ini sudah dihapus sehingga tidak dapat diaktifkan kembali.');
                    }
                    if ((int) $product['stock'] < $qty) {
                        throw new RuntimeException('Stok "' . $product['name'] . '" tidak mencukupi untuk mengaktifkan transaksi.');
                    }
                }
                foreach ($required as $productId => $qty) {
                    $this->execute('UPDATE products SET stock = stock - ?, updated_at = NOW() WHERE id = ?', [$qty, $productId]);
                    $this->execute(
                        'INSERT INTO stock_movements (product_id, user_id, movement_type, quantity, description, created_at)
                         VALUES (?, ?, ?, ?, ?, NOW())',
                        [$productId, Auth::id(), 'out', -$qty, 'Aktivasi transaksi ' . $transaction['invoice_number']]
                    );
                }
            }

            $total = (float) $transaction['total_amount'];
            if ($status === 'selesai') {
                $paid = $total;
                $change = max(0, (float) $transaction['paid_amount'] - $total);
            } elseif ($status === 'piutang') {
                $paid = $paidAmount !== null ? max(0, min($paidAmount, $total)) : (float) $transaction['paid_amount'];
                if ($paid >= $total) {
                    $paid = 0.0;
                }
                $change = 0;
            } else {
                $paid = (float) $transaction['paid_amount'];
                $change = (float) $transaction['change_amount'];
            }

            $this->execute(
                'UPDATE transactions SET status = ?, paid_amount = ?, change_amount = ? WHERE id = ?',
                [$status, $paid, $change, $id]
            );
            $pdo->commit();
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[BCC TX STATUS] ' . $e->getMessage());
            throw new RuntimeException('Status transaksi gagal diperbarui.');
        }

        return $this->findDetail($id) ?? [];
    }

    public function deleteTransaction(int $id): void
    {
        $pdo = $this->db;
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM transactions WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $transaction = $stmt->fetch();
            if (!$transaction) {
                throw new RuntimeException('Transaksi tidak ditemukan.');
            }

            if ($transaction['status'] !== 'dibatalkan') {
                $details = $this->fetchAll('SELECT * FROM transaction_details WHERE transaction_id = ?', [$id]);
                foreach ($details as $detail) {
                    if ($detail['product_id'] === null) {
                        continue;
                    }
                    $exists = $this->fetchOne('SELECT id FROM products WHERE id = ?', [(int) $detail['product_id']]);
                    if ($exists) {
                        $this->execute(
                            'UPDATE products SET stock = stock + ?, updated_at = NOW() WHERE id = ?',
                            [(int) $detail['quantity'], (int) $detail['product_id']]
                        );
                        $this->execute(
                            'INSERT INTO stock_movements (product_id, user_id, movement_type, quantity, description, created_at)
                             VALUES (?, ?, ?, ?, ?, NOW())',
                            [
                                (int) $detail['product_id'], Auth::id(), 'in', (int) $detail['quantity'],
                                'Penghapusan transaksi ' . $transaction['invoice_number'],
                            ]
                        );
                    }
                }
            }

            $this->execute('DELETE FROM transactions WHERE id = ?', [$id]);
            $pdo->commit();
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[BCC TX DELETE] ' . $e->getMessage());
            throw new RuntimeException('Transaksi gagal dihapus.');
        }
    }

    private function buildFilters(array $filters, ?int $onlyUserId = null): array
    {
        $where = [];
        $params = [];

        if ($onlyUserId !== null) {
            $where[] = 't.user_id = ?';
            $params[] = $onlyUserId;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(t.invoice_number LIKE ? OR t.customer_name LIKE ? OR EXISTS (
                            SELECT 1 FROM transaction_details sx
                            WHERE sx.transaction_id = t.id AND sx.product_name LIKE ?
                        ))';
            $term = '%' . $search . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $start = trim((string) ($filters['start'] ?? ''));
        if ($start !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $where[] = 't.created_at >= ?';
            $params[] = $start . ' 00:00:00';
        }

        $end = trim((string) ($filters['end'] ?? ''));
        if ($end !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            $where[] = 't.created_at <= ?';
            $params[] = $end . ' 23:59:59';
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if (in_array($status, ['selesai', 'piutang', 'dibatalkan'], true)) {
            $where[] = 't.status = ?';
            $params[] = $status;
        }

        return [$where, $params];
    }

    private function formatRow(array $row): array
    {
        $names = $row['product_names'] ?? '';
        $lineCount = (int) ($row['line_count'] ?? 0);
        $productLabel = $names !== '' ? $names : 'Produk dihapus';

        return [
            'id'              => (int) $row['id'],
            'invoice_number'  => $row['invoice_number'],
            'cashier_name'    => $row['cashier_name'] ?? '-',
            'customer_name'   => $row['customer_name'] ?: '-',
            'product_names'   => $productLabel,
            'product_label'   => short_text($productLabel, 52) . ($lineCount > 1 ? ' (' . $lineCount . ' produk)' : ''),
            'category_name'   => $row['category_name'] ?: '-',
            'item_count'      => (int) ($row['item_count'] ?? 0),
            'line_count'      => $lineCount,
            'total_amount'    => (float) $row['total_amount'],
            'paid_amount'     => (float) $row['paid_amount'],
            'change_amount'   => (float) $row['change_amount'],
            'remaining'       => max(0, (float) $row['total_amount'] - (float) $row['paid_amount']),
            'payment_method'  => $row['payment_method'],
            'status'          => $row['status'],
            'status_label'    => status_label($row['status']),
            'created_at'      => $row['created_at'],
            'waktu'           => format_tanggal($row['created_at'], true),
            'tanggal'         => format_tanggal($row['created_at']),
        ];
    }
}
