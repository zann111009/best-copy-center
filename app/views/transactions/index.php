<div class="page-head">
    <div>
        <h1 class="page-title">Transaksi</h1>
        <p class="page-sub">Riwayat transaksi penjualan TEFA MPLB</p>
    </div>
    <div class="page-head-meta">
        <a href="<?= e(url('kasir')) ?>" class="btn btn-primary"><?= icon('plus') ?> Transaksi Baru</a>
    </div>
</div>

<section class="card filter-card">
    <form id="transactionFilter" class="filter-grid transaction-filter-grid" autocomplete="off">
        <div class="form-group">
            <label for="transactionSearch">Nama Produk</label>
            <input type="search" class="form-control" id="transactionSearch" name="search" placeholder="produk…" value="<?= e($filters['search']) ?>">
        </div>
        <div class="form-group">
            <label for="transactionStart">Dari tanggal</label>
            <input type="date" class="form-control" id="transactionStart" name="start" value="<?= e($filters['start']) ?>">
        </div>
        <div class="form-group">
            <label for="transactionEnd">Sampai</label>
            <input type="date" class="form-control" id="transactionEnd" name="end" value="<?= e($filters['end']) ?>">
        </div>
        <div class="form-group">
            <label for="transactionStatus">Status</label>
            <select class="form-control" id="transactionStatus" name="status">
                <option value="">Semua</option>
                <option value="selesai" <?= $filters['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                <option value="piutang" <?= $filters['status'] === 'piutang' ? 'selected' : '' ?>>Piutang</option>
                <option value="dibatalkan" <?= $filters['status'] === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary"><?= icon('filter') ?> Filter</button>
            <button type="button" class="btn btn-secondary" id="resetTransactionFilter">Reset</button>
        </div>
    </form>
</section>

<section class="card">
    <div class="table-wrap">
        <table class="data-table" id="transactionTable" data-admin="<?= $isAdmin ? '1' : '0' ?>">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Waktu</th>
                    <th class="text-center">Item</th>
                    <th class="text-right">Total</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody id="transactionTableBody">
            <?php if (empty($transactions)): ?>
                <tr><td colspan="7"><div class="empty-state"><?= icon('receipt') ?><h3>Belum ada transaksi</h3><p>Transaksi yang tersimpan akan muncul di sini.</p></div></td></tr>
            <?php else: ?>
                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td>
                            <div class="table-primary"><?= e($transaction['product_label']) ?></div>
                            <div class="table-secondary"><?= e($transaction['invoice_number']) ?> &middot; <?= e($transaction['payment_method']) ?></div>
                        </td>
                        <td><?= e($transaction['category_name']) ?></td>
                        <td><?= e($transaction['waktu']) ?></td>
                        <td class="text-center"><?= e(format_angka($transaction['item_count'])) ?></td>
                        <td class="text-right"><strong><?= e(format_rupiah($transaction['total_amount'])) ?></strong></td>
                        <td class="text-center"><?= status_badge($transaction['status']) ?></td>
                        <td class="text-right">
                            <div class="table-actions">
                                <button type="button" class="btn-icon" data-detail-transaction="<?= (int) $transaction['id'] ?>" title="Lihat detail"><?= icon('eye') ?></button>
                                <?php if ($isAdmin): ?>
                                <button type="button" class="btn-icon btn-icon-blue" data-edit-transaction="<?= (int) $transaction['id'] ?>" title="Kelola transaksi"><?= icon('edit') ?></button>
                                <button type="button" class="btn-icon btn-icon-danger" data-delete-transaction="<?= (int) $transaction['id'] ?>" data-invoice="<?= e($transaction['invoice_number']) ?>" title="Hapus transaksi"><?= icon('trash') ?></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-foot">
        <span class="live-note"><span class="live-dot"></span> Seluruh transaksi diperbarui secara realtime</span>
        <span class="text-muted" id="transactionUpdatedAt">Diperbarui <?= e(date('H:i:s')) ?> &middot; <span id="transactionCount"><?= e(format_angka(count($transactions))) ?></span> transaksi</span>
    </div>
</section>

<!-- Detail Transaksi -->
<div class="modal" id="transactionDetailModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="detailTitle">
    <div class="modal-overlay" data-close-modal></div>
    <div class="modal-dialog modal-lg">
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><?= icon('x') ?></button>
        <div class="modal-head">
            <div class="modal-icon modal-icon-blue"><?= icon('receipt') ?></div>
            <div>
                <h2 id="detailTitle">Detail Transaksi</h2>
                <p class="modal-sub" id="detailInvoice">-</p>
            </div>
        </div>
        <div class="detail-meta" id="detailMeta"></div>
        <div class="table-wrap">
            <table class="data-table detail-table">
                <thead>
                    <tr><th>Produk</th><th>Kategori</th><th class="text-right">Harga</th><th class="text-center">Jumlah</th><th class="text-right">Subtotal</th></tr>
                </thead>
                <tbody id="detailItems"></tbody>
            </table>
        </div>
        <div class="detail-totals" id="detailTotals"></div>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary" data-close-modal>Tutup</button>
        </div>
    </div>
</div>

<!-- Kelola Transaksi -->
<div class="modal" id="transactionEditModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="editTitle">
    <div class="modal-overlay" data-close-modal></div>
    <div class="modal-dialog modal-sm">
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><?= icon('x') ?></button>
        <div class="modal-head">
            <div class="modal-icon modal-icon-blue"><?= icon('edit') ?></div>
            <div>
                <h2 id="editTitle">Kelola Transaksi</h2>
                <p class="modal-sub" id="editInvoice">-</p>
            </div>
        </div>
        <form id="transactionEditForm" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="id" id="editTransactionId" value="">
            <div class="form-group">
                <label for="editTransactionStatus">Status Transaksi</label>
                <select class="form-control" id="editTransactionStatus" name="status">
                    <option value="selesai">Selesai</option>
                    <option value="piutang">Piutang</option>
                    <option value="dibatalkan">Dibatalkan</option>
                </select>
            </div>
            <div class="form-group" id="editPaidWrap" hidden>
                <label for="editPaidAmount">Sudah Dibayar</label>
                <div class="currency-input">
                    <span class="currency-prefix">Rp</span>
                    <input type="number" class="form-control" id="editPaidAmount" name="paid_amount" min="0" step="100" placeholder="0">
                </div>
            </div>
            <div class="form-note">
                <strong><?= icon('info') ?> Perhatian</strong>
                <span>Membatalkan transaksi akan mengembalikan stok produk. Menghapus transaksi juga mengembalikan stok dan tidak dapat dibatalkan.</span>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary" id="saveTransactionStatus">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
