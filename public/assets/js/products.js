/* ============================================================
   BEST COPY CENTER - Manajemen Produk
   ============================================================ */
(function () {
    'use strict';

    const tableBody = document.getElementById('productTableBody');
    if (!tableBody) return;

    const products = Array.isArray(window.BCC_PRODUCTS) ? window.BCC_PRODUCTS : [];
    const productMap = {};
    products.forEach(function (product) { productMap[Number(product.id)] = product; });

    const searchInput = document.getElementById('productTableSearch');
    const categoryFilter = document.getElementById('productCategoryFilter');
    const statusFilter = document.getElementById('productStatusFilter');
    const resetButton = document.getElementById('resetProductTable');
    const addButton = document.getElementById('addProductButton');
    const countLabel = document.getElementById('productTableCount');

    const form = document.getElementById('productForm');
    const modalTitle = document.getElementById('productModalTitle');
    const idField = document.getElementById('productId');
    const nameField = document.getElementById('productName');
    const categoryField = document.getElementById('productCategory');
    const priceField = document.getElementById('productPrice');
    const stockField = document.getElementById('productStock');
    const minPriceField = document.getElementById('productMinPrice');
    const maxPriceField = document.getElementById('productMaxPrice');
    const descriptionField = document.getElementById('productDescription');
    const statusField = document.getElementById('productStatus');
    const imageField = document.getElementById('productImage');
    const imagePreview = document.getElementById('imagePreview');
    const removeImageField = document.getElementById('removeImage');
    const removeImageCheck = document.getElementById('removeImageCheck');
    const removeImageWrap = document.getElementById('removeImageWrap');
    const saveButton = document.getElementById('saveProductButton');
    const placeholderImage = (window.BCC.baseUrl || '') + '/assets/images/products/placeholder.svg';

    /* ---------- Filtering ---------- */
    function applyFilters() {
        const term = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const category = categoryFilter ? categoryFilter.value : '';
        const status = statusFilter ? statusFilter.value : '';
        let visible = 0;

        tableBody.querySelectorAll('tr[data-row-product]').forEach(function (row) {
            const matchesTerm = term === '' || (row.dataset.name || '').indexOf(term) !== -1;
            const matchesCategory = category === '' || row.dataset.categoryId === category;
            const matchesStatus = status === '' || row.dataset.status === status;
            const show = matchesTerm && matchesCategory && matchesStatus;
            row.hidden = !show;
            if (show) visible++;
        });

        if (countLabel) countLabel.textContent = visible + ' produk ditampilkan';
    }

    if (searchInput) searchInput.addEventListener('input', BCC.debounce(applyFilters, 160));
    if (categoryFilter) categoryFilter.addEventListener('change', applyFilters);
    if (statusFilter) statusFilter.addEventListener('change', applyFilters);
    if (resetButton) {
        resetButton.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (categoryFilter) categoryFilter.value = '';
            if (statusFilter) statusFilter.value = '';
            applyFilters();
        });
    }

    /* ---------- Modal helpers ---------- */
    function resetForm() {
        if (!form) return;
        form.reset();
        if (idField) idField.value = '';
        if (removeImageField) removeImageField.value = '0';
        if (removeImageCheck) removeImageCheck.checked = false;
        if (removeImageWrap) removeImageWrap.hidden = true;
        if (imagePreview) imagePreview.src = placeholderImage;
        if (modalTitle) modalTitle.textContent = 'Tambah Produk';
        if (saveButton) saveButton.textContent = 'Simpan Produk';
        clearErrors();
    }

    function clearErrors() {
        if (!form) return;
        form.querySelectorAll('.field-error').forEach(function (el) { el.remove(); });
        form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
    }

    function showError(message) {
        BCC.toast('error', message);
    }

    if (addButton) {
        addButton.addEventListener('click', function () {
            resetForm();
            BCC.openModal('productModal');
            if (nameField) setTimeout(function () { nameField.focus(); }, 120);
        });
    }

    function fillForm(product) {
        if (!product || !form) return;
        if (idField) idField.value = product.id;
        if (nameField) nameField.value = product.name || '';
        if (categoryField) categoryField.value = String(product.category_id || '');
        if (priceField) priceField.value = product.price || 0;
        if (stockField) stockField.value = product.stock || 0;
        if (minPriceField) minPriceField.value = product.min_price || 0;
        if (maxPriceField) maxPriceField.value = product.max_price || 0;
        if (descriptionField) descriptionField.value = product.description || '';
        if (statusField) statusField.value = product.status || 'active';
        if (imagePreview) imagePreview.src = product.image_url || placeholderImage;
        if (removeImageField) removeImageField.value = '0';
        if (removeImageCheck) removeImageCheck.checked = false;
        if (removeImageWrap) removeImageWrap.hidden = !product.has_image;
        if (modalTitle) modalTitle.textContent = 'Edit Produk';
        if (saveButton) saveButton.textContent = 'Simpan Perubahan';
        BCC.openModal('productModal');
    }

    tableBody.addEventListener('click', function (event) {
        const editBtn = event.target.closest('[data-edit-product]');
        if (editBtn) {
            fillForm(productMap[Number(editBtn.getAttribute('data-edit-product'))]);
            return;
        }

        const deleteBtn = event.target.closest('[data-delete-product]');
        if (deleteBtn) {
            const id = Number(deleteBtn.getAttribute('data-delete-product'));
            const name = deleteBtn.getAttribute('data-product-name') || 'produk ini';
            BCC.confirm({
                title: 'Hapus Produk',
                message: 'Hapus "' + name + '"? Riwayat transaksi lama tetap tersimpan, tetapi produk tidak dapat dijual lagi.',
                confirmText: 'Ya, Hapus',
                tone: 'danger'
            }).then(function (ok) {
                if (!ok) return;
                BCC.api('api/products/delete', { method: 'POST', body: { id: id } })
                    .then(function (res) {
                        BCC.toast('success', res.message || 'Produk dihapus.');
                        setTimeout(function () { window.location.reload(); }, 600);
                    })
                    .catch(function (err) { showError(err.message); });
            });
            return;
        }

        const toggleBtn = event.target.closest('[data-toggle-product]');
        if (toggleBtn) {
            const id = Number(toggleBtn.getAttribute('data-toggle-product'));
            BCC.api('api/products/toggle', { method: 'POST', body: { id: id } })
                .then(function (res) {
                    const status = res.status;
                    const label = res.status_label;
                    const cls = status === 'active' ? 'badge-success' : 'badge-muted';
                    toggleBtn.innerHTML = '<span class="badge ' + cls + '">' + BCC.escapeHtml(label) + '</span>';
                    const row = toggleBtn.closest('tr');
                    if (row) row.dataset.status = status;
                    if (productMap[id]) {
                        productMap[id].status = status;
                    }
                    BCC.toast('success', res.message || 'Status produk diperbarui.');
                    applyFilters();
                })
                .catch(function (err) { showError(err.message); });
            return;
        }

        const historyBtn = event.target.closest('[data-stock-history]');
        if (historyBtn) {
            openStockHistory(Number(historyBtn.getAttribute('data-stock-history')));
        }
    });

    /* ---------- Image preview / removal ---------- */
    if (imageField) {
        imageField.addEventListener('change', function () {
            const file = imageField.files && imageField.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                BCC.toast('error', 'Ukuran gambar maksimal 2 MB.');
                imageField.value = '';
                return;
            }
            if (imagePreview) imagePreview.src = URL.createObjectURL(file);
            if (removeImageCheck) removeImageCheck.checked = false;
            if (removeImageField) removeImageField.value = '0';
        });
    }

    if (removeImageCheck) {
        removeImageCheck.addEventListener('change', function () {
            if (removeImageField) removeImageField.value = removeImageCheck.checked ? '1' : '0';
            if (removeImageCheck.checked) {
                if (imagePreview) imagePreview.src = placeholderImage;
                if (imageField) imageField.value = '';
            }
        });
    }

    /* ---------- Submit ---------- */
    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            clearErrors();

            const name = nameField ? nameField.value.trim() : '';
            const category = categoryField ? categoryField.value : '';
            const price = priceField ? priceField.value : '';
            const stock = stockField ? stockField.value : '';
            const min = minPriceField ? minPriceField.value.trim() : '';
            const max = maxPriceField ? maxPriceField.value.trim() : '';

            if (name.length < 2) return showError('Nama produk minimal 2 karakter.');
            if (!category) return showError('Pilih kategori produk terlebih dahulu.');
            if (price === '' || Number(price) < 0) return showError('Harga produk wajib diisi dan tidak boleh negatif.');
            if (stock === '' || Number(stock) < 0) return showError('Stok produk wajib diisi dan tidak boleh negatif.');
            if ((min !== '' && Number(min) > 0) || (max !== '' && Number(max) > 0)) {
                if (min === '' || max === '' || Number(min) <= 0 || Number(max) <= 0) {
                    return showError('Isi harga minimum dan maksimum sekaligus untuk produk dengan rentang harga.');
                }
                if (Number(max) < Number(min)) {
                    return showError('Harga maksimum tidak boleh lebih kecil dari harga minimum.');
                }
            }

            const isEdit = idField && idField.value !== '';
            const formData = new FormData(form);
            BCC.setLoading(saveButton, true, 'Menyimpan…');

            BCC.api(isEdit ? 'api/products/update' : 'api/products/store', {
                method: 'POST',
                body: formData
            }).then(function (res) {
                BCC.closeModal('productModal');
                BCC.toast('success', res.message || 'Produk disimpan.');
                setTimeout(function () { window.location.reload(); }, 650);
            }).catch(function (err) {
                BCC.setLoading(saveButton, false);
                showError(err.message);
            });
        });
    }

    /* ---------- Riwayat stok ---------- */
    function openStockHistory(id) {
        const body = document.getElementById('stockHistoryBody');
        const productLabel = document.getElementById('stockHistoryProduct');
        if (!body) return;
        const product = productMap[id];
        if (productLabel) productLabel.textContent = product ? product.name : '-';
        body.innerHTML = '<div class="empty-state compact"><p>Memuat riwayat stok…</p></div>';
        BCC.openModal('stockHistoryModal');

        BCC.api('api/products/movements?id=' + encodeURIComponent(id))
            .then(function (res) {
                const rows = res.movements || [];
                if (!rows.length) {
                    body.innerHTML = '<div class="empty-state compact"><p>Belum ada pergerakan stok untuk produk ini.</p></div>';
                    return;
                }
                body.innerHTML = rows.map(function (row) {
                    const isIn = row.movement_type === 'in' || row.quantity > 0;
                    const sign = isIn ? '+' : '-';
                    const qty = Math.abs(row.quantity);
                    return '<div class="stock-movement">' +
                        '<span class="movement-badge ' + (isIn ? 'in' : 'out') + '">' + sign + BCC.formatNumber(qty) + '</span>' +
                        '<div class="movement-body">' +
                        '<strong>' + BCC.escapeHtml(row.description || (isIn ? 'Stok masuk' : 'Stok keluar')) + '</strong>' +
                        '<span>' + BCC.escapeHtml(row.user_name) + ' &middot; ' + BCC.escapeHtml(row.created_at) + '</span>' +
                        '</div></div>';
                }).join('');
            })
            .catch(function (err) {
                body.innerHTML = '<div class="empty-state compact"><p>' + BCC.escapeHtml(err.message) + '</p></div>';
            });
    }

    applyFilters();
})();
