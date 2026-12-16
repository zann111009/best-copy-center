/* ============================================================
   BEST COPY CENTER - Riwayat Transaksi
   ============================================================ */
(function () {
    'use strict';

    const table = document.getElementById('transactionTable');
    if (!table) return;

    const tableBody = document.getElementById('transactionTableBody');
    const filterForm = document.getElementById('transactionFilter');
    const resetButton = document.getElementById('resetTransactionFilter');
    const countLabel = document.getElementById('transactionCount');
    const updatedLabel = document.getElementById('transactionUpdatedAt');
    const isAdmin = table.getAttribute('data-admin') === '1';

    const detailModal = document.getElementById('transactionDetailModal');
    const detailInvoice = document.getElementById('detailInvoice');
    const detailMeta = document.getElementById('detailMeta');
    const detailItems = document.getElementById('detailItems');
    const detailTotals = document.getElementById('detailTotals');

    const editForm = document.getElementById('transactionEditForm');
    const editId = document.getElementById('editTransactionId');
    const editInvoice = document.getElementById('editInvoice');
    const editStatus = document.getElementById('editTransactionStatus');
    const editPaidWrap = document.getElementById('editPaidWrap');
    const editPaid = document.getElementById('editPaidAmount');
    const saveStatusButton = document.getElementById('saveTransactionStatus');

    let pollTimer = null;
    let loading = false;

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
        const data = new FormData(filterForm);
        const params = new URLSearchParams();
        ['search', 'start', 'end', 'status'].forEach(function (key) {
            const value = (data.get(key) || '').toString().trim();
            if (value !== '') params.set(key, value);
        });
        return params;
    }

    function emptyRow() {
        return '<tr><td colspan="7"><div class="empty-state"><h3>Belum ada transaksi</h3>' +
            '<p>Tidak ada transaksi yang cocok dengan filter saat ini.</p></div></td></tr>';
    }

    function renderRows(transactions) {
        if (!transactions.length) {
            tableBody.innerHTML = emptyRow();
            return;
        }
        tableBody.innerHTML = transactions.map(function (t) {
            const actions =
                '<div class="table-actions">' +
                '<button type="button" class="btn-icon" data-detail-transaction="' + t.id + '" title="Lihat detail"><svg class="icon" aria-hidden="true"><use href="#i-eye"></use></svg></button>' +
                (isAdmin
                    ? '<button type="button" class="btn-icon btn-icon-blue" data-edit-transaction="' + t.id + '" title="Kelola transaksi"><svg class="icon" aria-hidden="true"><use href="#i-edit"></use></svg></button>' +
                      '<button type="button" class="btn-icon btn-icon-danger" data-delete-transaction="' + t.id + '" data-invoice="' + BCC.escapeHtml(t.invoice_number) + '" title="Hapus transaksi"><svg class="icon" aria-hidden="true"><use href="#i-trash"></use></svg></button>'
                    : '') +
                '</div>';

            return '<tr>' +
                '<td><div class="table-primary">' + BCC.escapeHtml(t.product_label) + '</div>' +
                '<div class="table-secondary">' + BCC.escapeHtml(t.invoice_number) + ' &middot; ' + BCC.escapeHtml(t.payment_method) + '</div></td>' +
                '<td>' + BCC.escapeHtml(t.category_name) + '</td>' +
                '<td>' + BCC.escapeHtml(t.waktu) + '</td>' +
                '<td class="text-center">' + BCC.formatNumber(t.item_count) + '</td>' +
                '<td class="text-right"><strong>' + BCC.formatRupiah(t.total_amount) + '</strong></td>' +
                '<td class="text-center">' + badge(t.status) + '</td>' +
                '<td class="text-right">' + actions + '</td>' +
                '</tr>';
        }).join('');
    }

    function updateUrl(params) {
        try {
            const query = params.toString();
            const next = window.location.pathname + (query ? '?' + query : '');
            window.history.replaceState(null, '', next);
        } catch (e) { /* ignore */ }
    }

    function refresh(showFeedback) {
        if (loading || !tableBody) return;
        loading = true;
        const params = currentParams();

        BCC.api('api/transactions/list?' + params.toString())
            .then(function (res) {
                renderRows(res.transactions || []);
                if (countLabel) countLabel.textContent = BCC.formatNumber(res.count || 0);
                if (updatedLabel) {
                    updatedLabel.innerHTML = 'Diperbarui ' + BCC.escapeHtml(res.server_time || '') +
                        ' &middot; <span id="transactionCount">' + BCC.formatNumber(res.count || 0) + '</span> transaksi';
                }
                updateUrl(params);
                if (showFeedback) BCC.toast('success', 'Daftar transaksi diperbarui.');
            })
            .catch(function (err) {
                if (showFeedback) BCC.toast('error', err.message);
            })
            .finally(function () { loading = false; });
    }

    if (filterForm) {
        filterForm.addEventListener('submit', function (event) {
            event.preventDefault();
            refresh(true);
        });
    }

    if (resetButton) {
        resetButton.addEventListener('click', function () {
            filterForm.reset();
            refresh(false);
        });
    }

    /* ---------- Detail ---------- */
    function showDetail(transaction) {
        if (detailInvoice) detailInvoice.textContent = transaction.invoice_number;
        if (detailMeta) {
            detailMeta.innerHTML =
                metaItem('Kasir', transaction.cashier_name) +
                metaItem('Pelanggan', transaction.customer_name) +
                metaItem('Waktu', transaction.waktu) +
                metaItem('Metode', transaction.payment_method) +
                metaItem('Status', STATUS_LABEL[transaction.status] || transaction.status) +
                metaItem('Item', BCC.formatNumber(transaction.item_count) + ' item');
        }
        if (detailItems) {
            detailItems.innerHTML = (transaction.details || []).map(function (item) {
                return '<tr>' +
                    '<td>' + BCC.escapeHtml(item.product_name) + '</td>' +
                    '<td>' + BCC.escapeHtml(item.category_name) + '</td>' +
                    '<td class="text-right">' + BCC.formatRupiah(item.price) + '</td>' +
                    '<td class="text-center">' + BCC.formatNumber(item.quantity) + '</td>' +
                    '<td class="text-right">' + BCC.formatRupiah(item.subtotal) + '</td>' +
                    '</tr>';
            }).join('');
        }
        if (detailTotals) {
            const rows = [
                ['Total', transaction.total_amount],
                ['Dibayar', transaction.paid_amount]
            ];
            if (transaction.change_amount > 0) rows.push(['Kembalian', transaction.change_amount]);
            if (transaction.remaining_amount > 0) rows.push(['Sisa Piutang', transaction.remaining_amount]);
            detailTotals.innerHTML = rows.map(function (row, index) {
                const cls = index === 0 ? 'row grand' : 'row';
                return '<div class="' + cls + '"><span>' + row[0] + '</span><strong>' +
                    BCC.formatRupiah(row[1]) + '</strong></div>';
            }).join('');
        }
        BCC.openModal('transactionDetailModal');
    }

    function metaItem(label, value) {
        return '<div class="detail-meta-item"><span>' + BCC.escapeHtml(label) + '</span><span>' +
            BCC.escapeHtml(value == null || value === '' ? '-' : value) + '</span></div>';
    }

    function loadDetail(id) {
        BCC.api('api/transactions/detail?id=' + encodeURIComponent(id))
            .then(function (res) {
                if (res.transaction) showDetail(res.transaction);
            })
            .catch(function (err) { BCC.toast('error', err.message); });
    }

    /* ---------- Edit status ---------- */
    function syncPaidVisibility() {
        if (!editStatus || !editPaidWrap) return;
        editPaidWrap.hidden = editStatus.value !== 'piutang';
    }

    function openEdit(id) {
        BCC.api('api/transactions/detail?id=' + encodeURIComponent(id))
            .then(function (res) {
                const t = res.transaction;
                if (!t) throw new Error('Transaksi tidak ditemukan.');
                if (editId) editId.value = t.id;
                if (editInvoice) editInvoice.textContent = t.invoice_number;
                if (editStatus) editStatus.value = t.status;
                if (editPaid) editPaid.value = t.paid_amount || 0;
                syncPaidVisibility();
                BCC.openModal('transactionEditModal');
            })
            .catch(function (err) { BCC.toast('error', err.message); });
    }

    if (editStatus) editStatus.addEventListener('change', syncPaidVisibility);

    if (editForm) {
        editForm.addEventListener('submit', function (event) {
            event.preventDefault();
            const payload = {
                id: Number(editId ? editId.value : 0),
                status: editStatus ? editStatus.value : 'selesai'
            };
            if (payload.status === 'piutang' && editPaid) payload.paid_amount = editPaid.value;

            BCC.setLoading(saveStatusButton, true, 'Menyimpan…');
            BCC.api('api/transactions/status', { method: 'POST', body: payload })
                .then(function (res) {
                    BCC.closeModal('transactionEditModal');
                    BCC.toast('success', res.message || 'Status diperbarui.');
                    refresh(false);
                })
                .catch(function (err) {
                    BCC.setLoading(saveStatusButton, false);
                    BCC.toast('error', err.message);
                });
        });
    }

    tableBody.addEventListener('click', function (event) {
        const detailBtn = event.target.closest('[data-detail-transaction]');
        if (detailBtn) {
            loadDetail(detailBtn.getAttribute('data-detail-transaction'));
            return;
        }

        const editBtn = event.target.closest('[data-edit-transaction]');
        if (editBtn) {
            openEdit(editBtn.getAttribute('data-edit-transaction'));
            return;
        }

        const deleteBtn = event.target.closest('[data-delete-transaction]');
        if (deleteBtn) {
            const id = Number(deleteBtn.getAttribute('data-delete-transaction'));
            const invoice = deleteBtn.getAttribute('data-invoice') || 'transaksi ini';
            BCC.confirm({
                title: 'Hapus Transaksi',
                message: 'Hapus ' + invoice + '? Stok produk akan dikembalikan otomatis dan tindakan ini tidak dapat dibatalkan.',
                confirmText: 'Ya, Hapus',
                tone: 'danger'
            }).then(function (ok) {
                if (!ok) return;
                BCC.api('api/transactions/delete', { method: 'POST', body: { id: id } })
                    .then(function (res) {
                        BCC.toast('success', res.message || 'Transaksi dihapus.');
                        refresh(false);
                    })
                    .catch(function (err) { BCC.toast('error', err.message); });
            });
        }
    });

    /* ---------- Polling realtime ---------- */
    function startPolling() {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(function () {
            if (document.hidden) return;
            refresh(false);
        }, 15000);
    }
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) refresh(false);
    });

    startPolling();
})();
