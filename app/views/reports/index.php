<?php
$query = http_build_query([
    'start'  => $filters['start'],
    'end'    => $filters['end'],
    'status' => $filters['status'],
]);
?>
<div class="page-head report-page-head">
    <div class="report-title-wrap">
        <span class="report-title-icon"><?= icon('chart') ?></span>
        <div>
            <h1 class="page-title">Rekap Laporan</h1>
            <p class="page-sub">Lihat semua ringkasan laporan berdasarkan bulan, tahun, dan status transaksi.</p>
        </div>
    </div>
    <div class="page-head-meta report-export-actions">
        <a class="btn btn-outline-red" id="exportPdf" href="<?= e(url('exports/pdf') . '?' . $query) ?>">
            <?= icon('file-text') ?> Export Pdf
        </a>
        <a class="btn btn-outline-green" id="exportExcel" href="<?= e(url('exports/excel') . '?' . $query) ?>">
            <?= icon('download') ?> Export Excel
        </a>
    </div>
</div>

<section class="card filter-card">
    <form id="reportFilter" class="filter-grid report-filter-grid" autocomplete="off">
        <div class="form-group">
            <label for="reportStart">Dari tanggal</label>
            <input type="date" class="form-control" id="reportStart" name="start" value="<?= e($filters['start']) ?>">
        </div>
        <div class="form-group">
            <label for="reportEnd">Sampai</label>
            <input type="date" class="form-control" id="reportEnd" name="end" value="<?= e($filters['end']) ?>">
        </div>
        <div class="form-group">
            <label for="reportStatus">Status</label>
            <select class="form-control" id="reportStatus" name="status">
                <option value="">Semua</option>
                <option value="selesai" <?= $filters['status'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                <option value="piutang" <?= $filters['status'] === 'piutang' ? 'selected' : '' ?>>Piutang</option>
                <option value="dibatalkan" <?= $filters['status'] === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary"><?= icon('filter') ?> Filter</button>
            <button type="button" class="btn btn-secondary" id="resetReportFilter">Reset</button>
        </div>
    </form>
</section>

<section class="stats-grid" aria-label="Ringkasan laporan">
    <article class="stat-card stat-blue">
        <div class="stat-icon"><?= icon('cart') ?></div>
        <div class="stat-body">
            <span class="stat-label">Total Transaksi</span>
            <strong class="stat-value" id="reportTotalTransactions"><?= e(format_angka($summary['total_transaksi'])) ?> <em>Transaksi</em></strong>
            <small><span id="reportTotalItems"><?= e(format_angka($summary['total_item'])) ?></span> item terjual</small>
        </div>
    </article>
    <article class="stat-card stat-green">
        <div class="stat-icon"><?= icon('wallet') ?></div>
        <div class="stat-body">
            <span class="stat-label">Total Pendapatan</span>
            <strong class="stat-value" id="reportTotalRevenue"><?= e(format_rupiah($summary['total_pendapatan'])) ?></strong>
            <small>Transaksi berstatus selesai</small>
        </div>
    </article>
    <article class="stat-card stat-red">
        <div class="stat-icon"><?= icon('file-text') ?></div>
        <div class="stat-body">
            <span class="stat-label">Total Piutang</span>
            <strong class="stat-value" id="reportTotalReceivable"><?= e(format_rupiah($summary['total_piutang'])) ?></strong>
            <small>Belum tertagih</small>
        </div>
    </article>
</section>

<section class="card">
    <div class="report-period">
        <span>Periode <strong id="reportPeriodLabel"><?= e(format_tanggal_pendek($filters['start'])) ?> – <?= e(format_tanggal_pendek($filters['end'])) ?></strong></span>
        <div class="report-status-chips">
            <span class="chip chip-success"><?= e(format_angka($statusCounts['selesai'])) ?> selesai</span>
            <span class="chip chip-warning"><?= e(format_angka($statusCounts['piutang'])) ?> piutang</span>
            <span class="chip chip-muted"><?= e(format_angka($statusCounts['dibatalkan'])) ?> dibatalkan</span>
        </div>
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
            <tbody id="reportTableBody">
            <?php if (empty($transactions)): ?>
                <tr><td colspan="6"><div class="empty-state"><?= icon('chart') ?><h3>Tidak ada data</h3><p>Tidak ada transaksi pada periode dan filter yang dipilih.</p></div></td></tr>
            <?php else: ?>
                <?php foreach ($transactions as $transaction): ?>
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
        <span class="live-note"><span class="live-dot"></span> Laporan dihitung dari data transaksi di database</span>
        <span class="text-muted" id="reportRowCount"><?= e(format_angka(count($transactions))) ?> baris</span>
    </div>
</section>
