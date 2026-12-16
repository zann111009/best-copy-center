/* ============================================================
   BEST COPY CENTER - Rekap Laporan
   ============================================================ */
(function () {
    'use strict';

    const form = document.getElementById('reportFilter');
    if (!form) return;

    const tableBody = document.getElementById('reportTableBody');
    const resetButton = document.getElementById('resetReportFilter');
    const exportPdf = document.getElementById('exportPdf');
    const exportExcel = document.getElementById('exportExcel');

    const totalTransactions = document.getElementById('reportTotalTransactions');
    const totalItems = document.getElementById('reportTotalItems');
    const totalRevenue = document.getElementById('reportTotalRevenue');
    const totalReceivable = document.getElementById('reportTotalReceivable');
    const periodLabel = document.getElementById('reportPeriodLabel');
    const rowCount = document.getElementById('reportRowCount');
    const chips = document.querySelectorAll('.report-status-chips .chip');

    const STATUS_BADGE = {
        selesai: 'badge-success',
        piutang: 'badge-warning',
        dibatalkan: 'badge-danger'
    };
    const STATUS_LABEL = {
        selesai: 'Selesai',
        piutang: 'Piutang',
        dibatalkan: 'Dibatalkan'
    };

    function badge(status) {
        return '<span class="badge ' + (STATUS_BADGE[status] || 'badge-muted') + '">' +
            BCC.escapeHtml(STATUS_LABEL[status] || status) + '</span>';
    }

    function currentParams() {
        const data = new FormData(form);
        const params = new URLSearchParams();
        ['start', 'end', 'status'].forEach(function (key) {
            const value = (data.get(key) || '').toString().trim();
            if (value !== '') params.set(key, value);
        });
        return params;
    }

    function shortDate(value) {
        if (!value) return '-';
        const parts = value.split('-');
        if (parts.length !== 3) return value;
        return parts[2] + '/' + parts[1] + '/' + parts[0];
    }

    function render(data) {
        const transactions = data.transactions || [];
        const summary = data.summary || {};
        const counts = data.status_counts || {};

        if (totalTransactions) {
            totalTransactions.innerHTML = BCC.formatNumber(summary.total_transaksi || 0) + ' <em>Transaksi</em>';
        }
        if (totalItems) totalItems.textContent = BCC.formatNumber(summary.total_item || 0);
        if (totalRevenue) totalRevenue.textContent = BCC.formatRupiah(summary.total_pendapatan || 0);
        if (totalReceivable) totalReceivable.textContent = BCC.formatRupiah(summary.total_piutang || 0);
        if (periodLabel) {
            periodLabel.textContent = shortDate(data.filters.start) + ' – ' + shortDate(data.filters.end);
        }
        if (rowCount) rowCount.textContent = BCC.formatNumber(transactions.length) + ' baris';

        if (chips.length >= 3) {
            chips[0].textContent = BCC.formatNumber(counts.selesai || 0) + ' selesai';
            chips[1].textContent = BCC.formatNumber(counts.piutang || 0) + ' piutang';
            chips[2].textContent = BCC.formatNumber(counts.dibatalkan || 0) + ' dibatalkan';
        }

        if (tableBody) {
            if (!transactions.length) {
                tableBody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><h3>Tidak ada data</h3>' +
                    '<p>Tidak ada transaksi pada periode dan filter yang dipilih.</p></div></td></tr>';
            } else {
                tableBody.innerHTML = transactions.map(function (t) {
                    return '<tr>' +
                        '<td><div class="table-primary">' + BCC.escapeHtml(t.product_label) + '</div>' +
                        '<div class="table-secondary">' + BCC.escapeHtml(t.invoice_number) + '</div></td>' +
                        '<td>' + BCC.escapeHtml(t.category_name) + '</td>' +
                        '<td>' + BCC.escapeHtml(t.waktu) + '</td>' +
                        '<td class="text-center">' + BCC.formatNumber(t.item_count) + '</td>' +
                        '<td class="text-right"><strong>' + BCC.formatRupiah(t.total_amount) + '</strong></td>' +
                        '<td class="text-center">' + badge(t.status) + '</td>' +
                        '</tr>';
                }).join('');
            }
        }
    }

    function updateExportLinks(params) {
        const query = params.toString();
        if (exportPdf) exportPdf.href = BCC.baseUrl + '/exports/pdf' + (query ? '?' + query : '');
        if (exportExcel) exportExcel.href = BCC.baseUrl + '/exports/excel' + (query ? '?' + query : '');
    }

    function updateUrl(params) {
        try {
            const query = params.toString();
            window.history.replaceState(null, '', window.location.pathname + (query ? '?' + query : ''));
        } catch (e) { /* ignore */ }
    }

    function load(showFeedback) {
        const params = currentParams();
        updateExportLinks(params);
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) BCC.setLoading(submitBtn, true, 'Memuat…');

        BCC.api('api/reports?' + params.toString())
            .then(function (res) {
                render(res);
                updateUrl(params);
                if (showFeedback) BCC.toast('success', 'Laporan diperbarui.');
            })
            .catch(function (err) {
                BCC.toast('error', err.message);
            })
            .finally(function () {
                if (submitBtn) BCC.setLoading(submitBtn, false);
            });
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        load(true);
    });

    if (resetButton) {
        resetButton.addEventListener('click', function () {
            form.reset();
            load(false);
        });
    }

    ['reportStart', 'reportEnd', 'reportStatus'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', function () {
                updateExportLinks(currentParams());
            });
        }
    });

    updateExportLinks(currentParams());
})();
