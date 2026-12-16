<?php $hour = (int) date('H'); ?>
<div class="page-head">
    <div>
        <h1 class="page-title">Dashboard Admin</h1>
        <p class="page-sub">Ringkasan aktivitas Best Copy Center TEFA MPLB</p>
    </div>
    <div class="page-head-meta">
        <span class="date-pill"><?= icon('calendar') ?> <?= e(format_tanggal(today_date())) ?></span>
    </div>
</div>

<section class="stats-grid" aria-label="Statistik utama">
    <article class="stat-card stat-blue">
        <div class="stat-icon"><?= icon('cart') ?></div>
        <div class="stat-body">
            <span class="stat-label">Total Transaksi</span>
            <strong class="stat-value"><?= e(format_angka($stats['total_transaksi'])) ?> <em>Transaksi</em></strong>
            <small><?= e(format_angka($stats['total_item'])) ?> item terjual</small>
        </div>
    </article>

    <article class="stat-card stat-green">
        <div class="stat-icon"><?= icon('wallet') ?></div>
        <div class="stat-body">
            <span class="stat-label">Total Pendapatan</span>
            <strong class="stat-value"><?= e(format_rupiah($stats['total_pendapatan'])) ?></strong>
            <small>Dari transaksi berstatus selesai</small>
        </div>
    </article>

    <article class="stat-card stat-red">
        <div class="stat-icon"><?= icon('file-text') ?></div>
        <div class="stat-body">
            <span class="stat-label">Total Piutang</span>
            <strong class="stat-value"><?= e(format_rupiah($stats['total_piutang'])) ?></strong>
            <small>Belum tertagih dari pelanggan</small>
        </div>
    </article>
</section>

<div class="info-strip">
    <div class="info-strip-item"><?= icon('box') ?><span><strong><?= e(format_angka($totalProducts)) ?></strong> produk terdaftar</span></div>
    <div class="info-strip-item"><?= icon('check') ?><span><strong><?= e(format_angka($activeProducts)) ?></strong> produk aktif</span></div>
    <div class="info-strip-item"><?= icon('users') ?><span><strong><?= e(format_angka($totalUsers)) ?></strong> pengguna sistem</span></div>
    <?php if (!empty($lowStock)): ?>
    <div class="info-strip-item info-strip-warning"><?= icon('alert') ?><span><strong><?= e(format_angka(count($lowStock))) ?></strong> produk stok menipis</span></div>
    <?php endif; ?>
</div>

<section class="card">
    <div class="card-head">
        <div class="card-head-title">
            <span class="card-head-icon"><?= icon('chart') ?></span>
            <h2>Transaksi terbaru</h2>
        </div>
        <a href="<?= e(url('transactions')) ?>" class="btn btn-outline-blue btn-sm">Lihat semua <?= icon('arrow-right') ?></a>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Waktu</th>
                    <th class="text-center">Item</th>
                    <th class="text-right">Total</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($recent)): ?>
                <tr><td colspan="6"><div class="empty-state small"><?= icon('receipt') ?><p>Belum ada transaksi. Mulai transaksi pertama dari halaman Kasir.</p></div></td></tr>
            <?php else: ?>
                <?php foreach ($recent as $transaction): ?>
                <tr>
                    <td>
                        <div class="table-primary"><?= e($transaction['product_label']) ?></div>
                        <div class="table-secondary"><?= e($transaction['invoice_number']) ?></div>
                    </td>
                    <td><?= e($transaction['category_name']) ?></td>
                    <td><?= e($transaction['waktu']) ?></td>
                    <td class="text-center"><?= e(format_angka($transaction['item_count'])) ?></td>
                    <td class="text-right"><strong><?= e(format_rupiah($transaction['total_amount'])) ?></strong></td>
                    <td class="text-center"><?= status_badge($transaction['status']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card-foot">
        <span class="live-note"><span class="live-dot"></span> Data diambil langsung dari database</span>
        <a href="<?= e(url('reports')) ?>" class="text-link">Buka rekap laporan <?= icon('arrow-right') ?></a>
    </div>
</section>
