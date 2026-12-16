<?php
$user = Auth::user();
$hour = (int) date('H');
$greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Dashboard Kasir</h1>
        <p class="page-sub"><?= e($greeting) ?>, <?= e($user['name']) ?>. Berikut ringkasan transaksi Anda hari ini.</p>
    </div>
    <div class="page-head-meta">
        <a href="<?= e(url('kasir')) ?>" class="btn btn-primary"><?= icon('cash-register') ?> Buka Kasir</a>
    </div>
</div>

<section class="stats-grid" aria-label="Statistik kasir hari ini">
    <article class="stat-card stat-blue">
        <div class="stat-icon"><?= icon('cart') ?></div>
        <div class="stat-body">
            <span class="stat-label">Transaksi Hari Ini</span>
            <strong class="stat-value"><?= e(format_angka($stats['total_transaksi'])) ?> <em>Transaksi</em></strong>
            <small><?= e(format_tanggal($today)) ?></small>
        </div>
    </article>

    <article class="stat-card stat-green">
        <div class="stat-icon"><?= icon('wallet') ?></div>
        <div class="stat-body">
            <span class="stat-label">Pendapatan Hari Ini</span>
            <strong class="stat-value"><?= e(format_rupiah($stats['total_pendapatan'])) ?></strong>
            <small>Transaksi selesai</small>
        </div>
    </article>

    <article class="stat-card stat-navy">
        <div class="stat-icon"><?= icon('box') ?></div>
        <div class="stat-body">
            <span class="stat-label">Item Terjual</span>
            <strong class="stat-value"><?= e(format_angka($itemsToday)) ?> <em>Item</em></strong>
            <small><?= e(format_angka($availableCount)) ?> produk siap dijual</small>
        </div>
    </article>
</section>

<div class="kasir-home-grid">
    <section class="card">
        <div class="card-head">
            <div class="card-head-title">
                <span class="card-head-icon"><?= icon('receipt') ?></span>
                <h2>Transaksi saya hari ini</h2>
            </div>
            <a href="<?= e(url('transactions')) ?>" class="btn btn-outline-blue btn-sm">Lihat semua <?= icon('arrow-right') ?></a>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Waktu</th>
                        <th class="text-center">Item</th>
                        <th class="text-right">Total</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($recent)): ?>
                    <tr><td colspan="5"><div class="empty-state small"><?= icon('receipt') ?><p>Belum ada transaksi hari ini. Mulai dari halaman Kasir.</p></div></td></tr>
                <?php else: ?>
                    <?php foreach ($recent as $transaction): ?>
                    <tr>
                        <td>
                            <div class="table-primary"><?= e($transaction['product_label']) ?></div>
                            <div class="table-secondary"><?= e($transaction['invoice_number']) ?></div>
                        </td>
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
    </section>

    <aside class="quick-card">
        <div class="quick-card-icon"><?= icon('cash-register') ?></div>
        <h2>Siap melayani?</h2>
        <p>Buka halaman kasir untuk memilih produk, menghitung total, dan menyimpan transaksi baru.</p>
        <a href="<?= e(url('kasir')) ?>" class="btn btn-primary btn-block">Mulai Transaksi <?= icon('arrow-right') ?></a>
        <div class="quick-divider"></div>
        <div class="quick-tips">
            <div><?= icon('check') ?><span>Stok berkurang otomatis</span></div>
            <div><?= icon('check') ?><span>Kembalian dihitung otomatis</span></div>
            <div><?= icon('check') ?><span>Transaksi tersimpan aman</span></div>
        </div>
    </aside>
</div>
