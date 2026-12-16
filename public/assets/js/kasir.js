/* ============================================================
   BEST COPY CENTER - Halaman Kasir (POS)
   ============================================================ */
(function () {
    'use strict';

    const productGrid = document.getElementById('productGrid');
    if (!productGrid) return;

    const cartItemsEl = document.getElementById('cartItems');
    const cartEmptyEl = document.getElementById('cartEmpty');
    const cartSubtitle = document.getElementById('cartSubtitle');
    const cartItemCount = document.getElementById('cartItemCount');
    const cartTotal = document.getElementById('cartTotal');
    const clearCartBtn = document.getElementById('clearCart');
    const paymentMethod = document.getElementById('paymentMethod');
    const paidInput = document.getElementById('paidAmount');
    const customerWrap = document.getElementById('customerWrap');
    const customerInput = document.getElementById('customerName');
    const changeRow = document.querySelector('.change-row');
    const changeLabel = document.getElementById('changeLabel');
    const changeAmount = document.getElementById('changeAmount');
    const saveButton = document.getElementById('saveTransaction');
    const searchInput = document.getElementById('productSearch');
    const categoryFilter = document.getElementById('categoryFilter');
    const applyFilter = document.getElementById('applyProductFilter');
    const resetFilter = document.getElementById('resetProductFilter');
    const productEmpty = document.getElementById('productEmpty');
    const receiptSummary = document.getElementById('receiptSummary');
    const printReceipt = document.getElementById('printReceipt');
    const receiptPrint = document.getElementById('receiptPrint');

    let cart = [];
    let rangeProduct = null;
    let processing = false;
    let lastTransaction = null;
    let idempotencyKey = generateKey();

    const STORAGE_KEY = 'bcc_cart_v1';

    function generateKey() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'tx-' + Date.now() + '-' + Math.random().toString(16).slice(2, 12);
    }

    function cardFor(id) {
        return productGrid.querySelector('.product-card[data-id="' + String(id) + '"]');
    }

    function productData(id) {
        const card = cardFor(id);
        if (!card) return null;
        const d = card.dataset;
        return {
            id: Number(d.id),
            name: d.name,
            category: d.category,
            price: Number(d.price),
            min: Number(d.min),
            max: Number(d.max),
            hasRange: d.hasRange === '1',
            stock: Number(d.stock),
            image: d.image
        };
    }

    function allVisibleCards() {
        return Array.from(productGrid.querySelectorAll('.product-card'));
    }

    function saveCart() {
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(cart));
        } catch (e) { /* ignore */ }
    }

    function restoreCart() {
        let saved = null;
        try { saved = JSON.parse(sessionStorage.getItem(STORAGE_KEY) || '[]'); } catch (e) { saved = []; }
        if (!Array.isArray(saved)) return;
        saved.forEach(function (item) {
            const product = productData(item.id);
            if (!product) return;
            let qty = Math.max(1, Math.min(Number(item.quantity) || 1, product.stock));
            if (product.stock <= 0) return;
            let price = Number(item.price) || product.price;
            if (product.hasRange) {
                price = Math.min(product.max, Math.max(product.min, price));
            } else {
                price = product.price;
            }
            cart.push({
                id: product.id,
                name: product.name,
                category: product.category,
                price: price,
                quantity: qty,
                image: product.image,
                hasRange: product.hasRange
            });
        });
    }

    function totalItems() {
        return cart.reduce(function (sum, item) { return sum + item.quantity; }, 0);
    }

    function totalAmount() {
        return cart.reduce(function (sum, item) { return sum + (item.price * item.quantity); }, 0);
    }

    function itemFor(id) {
        return cart.find(function (item) { return item.id === Number(id); });
    }

    function syncProductSteppers() {
        productGrid.querySelectorAll('.product-card').forEach(function (card) {
            const id = Number(card.dataset.id);
            const item = itemFor(id);
            const qtyEl = card.querySelector('[data-qty-value]');
            const minusBtn = card.querySelector('[data-qty-minus]');
            const plusBtn = card.querySelector('[data-qty-plus]');
            const stock = Number(card.dataset.stock);
            const qty = item ? item.quantity : 0;
            if (qtyEl) qtyEl.textContent = String(qty);
            if (minusBtn) minusBtn.disabled = qty <= 0;
            if (plusBtn) plusBtn.disabled = stock <= 0 || qty >= stock;
        });
    }

    function cartItemHtml(item) {
        const subtotal = item.price * item.quantity;
        return '' +
            '<div class="cart-item" data-cart-id="' + item.id + '">' +
                '<img class="cart-item-img" src="' + BCC.escapeHtml(item.image) + '" alt="' + BCC.escapeHtml(item.name) + '">' +
                '<div class="cart-item-info">' +
                    '<div class="cart-item-name" title="' + BCC.escapeHtml(item.name) + '">' + BCC.escapeHtml(item.name) + '</div>' +
                    '<div class="cart-item-price">' + BCC.formatRupiah(item.price) + (item.hasRange ? ' <span style="color:#8c96a9">(harga layanan)</span>' : '') + '</div>' +
                '</div>' +
                '<div class="cart-item-actions">' +
                    '<span class="cart-item-subtotal">' + BCC.formatRupiah(subtotal) + '</span>' +
                    '<div class="cart-item-controls">' +
                        '<button type="button" class="qty-btn" data-cart-minus="' + item.id + '" aria-label="Kurangi">' +
                            '<svg class="icon"><use href="#i-minus"></use></svg>' +
                        '</button>' +
                        '<span class="qty-value">' + item.quantity + '</span>' +
                        '<button type="button" class="qty-btn" data-cart-plus="' + item.id + '" aria-label="Tambah">' +
                            '<svg class="icon"><use href="#i-plus"></use></svg>' +
                        '</button>' +
                        '<button type="button" class="cart-remove" data-cart-remove="' + item.id + '" aria-label="Hapus item">' +
                            '<svg class="icon"><use href="#i-trash"></use></svg>' +
                        '</button>' +
                    '</div>' +
                '</div>' +
            '</div>';
    }

    function renderCart() {
        const count = totalItems();
        const total = totalAmount();

        if (cartItemsEl) {
            cartItemsEl.innerHTML = cart.map(cartItemHtml).join('');
        }
        if (cartEmptyEl) cartEmptyEl.hidden = cart.length > 0;
        if (cartItemsEl) cartItemsEl.hidden = cart.length === 0;

        if (cartSubtitle) cartSubtitle.textContent = cart.length ? count + ' item dalam keranjang' : 'Belum ada item';
        if (cartItemCount) cartItemCount.textContent = String(count);
        if (cartTotal) cartTotal.textContent = BCC.formatRupiah(total);
        if (clearCartBtn) clearCartBtn.disabled = cart.length === 0;

        syncProductSteppers();
        updatePaidFieldForMethod();
        updateChange();
        saveCart();
    }

    function updatePaidFieldForMethod() {
        if (!paymentMethod) return;
        const method = paymentMethod.value;
        if (customerWrap) customerWrap.hidden = method !== 'Piutang';
        if (method === 'Transfer' && paidInput) {
            paidInput.value = String(Math.round(totalAmount()));
        }
        if (method === 'Piutang' && paidInput) {
            paidInput.max = String(Math.round(totalAmount()));
        } else if (paidInput) {
            paidInput.removeAttribute('max');
        }
    }

    function paidValue() {
        const value = Number(paidInput ? paidInput.value : 0);
        return isFinite(value) && value > 0 ? Math.round(value) : 0;
    }

    function updateChange() {
        if (!paymentMethod || !paidInput) return;
        const total = totalAmount();
        const paid = paidValue();
        const method = paymentMethod.value;

        if (method === 'Piutang') {
            if (changeLabel) changeLabel.textContent = 'Sisa Piutang';
            const remaining = Math.max(total - paid, 0);
            if (changeAmount) changeAmount.textContent = BCC.formatRupiah(remaining);
            if (changeRow) changeRow.classList.toggle('is-negative', paid > total);
        } else {
            if (changeLabel) changeLabel.textContent = 'Kembalian';
            const diff = paid - total;
            if (changeAmount) changeAmount.textContent = BCC.formatRupiah(Math.abs(diff));
            if (changeRow) changeRow.classList.toggle('is-negative', diff < 0);
            if (diff < 0 && changeLabel) changeLabel.textContent = 'Kurang Bayar';
        }

        const canSave = cart.length > 0 && total > 0 && !processing &&
            (method === 'Piutang' ? paid <= total : (method === 'Transfer' ? paid >= total : paid >= total));
        if (saveButton) saveButton.disabled = !canSave;
    }

    function stockAfterSale(item) {
        const card = cardFor(item.id);
        if (!card) return;
        const stock = Math.max(0, Number(card.dataset.stock) - item.quantity);
        card.dataset.stock = String(stock);
        const stockEl = card.querySelector('.product-stock');
        if (stockEl) stockEl.textContent = 'Stok: ' + stock;
        if (stock <= 0) {
            card.classList.add('is-out');
            const plus = card.querySelector('[data-qty-plus]');
            if (plus) plus.disabled = true;
        }
    }

    /* ---------- Cart operations ---------- */
    function addToCart(id, quantity, price) {
        const product = productData(id);
        if (!product) return false;
        if (product.stock <= 0) {
            BCC.toast('error', 'Stok produk ini habis.');
            return false;
        }

        let item = itemFor(id);
        if (!item) {
            item = {
                id: product.id,
                name: product.name,
                category: product.category,
                price: product.hasRange ? price : product.price,
                quantity: 0,
                image: product.image,
                hasRange: product.hasRange
            };
            cart.push(item);
        }
        if (item.quantity >= product.stock) {
            BCC.toast('error', 'Jumlah melebihi stok yang tersedia (' + product.stock + ').');
            return false;
        }
        if (product.hasRange && typeof price === 'number') {
            item.price = price;
        }
        item.quantity += quantity || 1;
        renderCart();
        return true;
    }

    function incrementItem(id) {
        const product = productData(id);
        if (!product) return;
        const item = itemFor(id);
        if (product.hasRange && !item) {
            openRangeModal(product);
            return;
        }
        if (!item) {
            addToCart(id, 1);
            return;
        }
        addToCart(id, 1);
    }

    function decrementItem(id) {
        const item = itemFor(id);
        if (!item) return;
        item.quantity -= 1;
        if (item.quantity <= 0) {
            cart = cart.filter(function (x) { return x.id !== item.id; });
        }
        renderCart();
    }

    function removeItem(id) {
        cart = cart.filter(function (x) { return x.id !== Number(id); });
        renderCart();
    }

    /* ---------- Range price modal ---------- */
    const rangeModal = document.getElementById('rangePriceModal');
    const rangeName = document.getElementById('rangeProductName');
    const rangeHint = document.getElementById('rangeHint');
    const rangeInput = document.getElementById('rangePriceInput');
    const rangeAdd = document.getElementById('rangeAddButton');

    function openRangeModal(product) {
        rangeProduct = product;
        if (rangeName) rangeName.textContent = product.name;
        if (rangeHint) rangeHint.textContent = 'Rentang harga: ' + BCC.formatRupiah(product.min) + ' – ' + BCC.formatRupiah(product.max);
        if (rangeInput) {
            rangeInput.min = String(product.min);
            rangeInput.max = String(product.max);
            rangeInput.step = '500';
            rangeInput.value = String(product.min);
        }
        BCC.openModal('rangePriceModal');
        setTimeout(function () { if (rangeInput) rangeInput.select(); }, 120);
    }

    function submitRangePrice() {
        if (!rangeProduct || !rangeInput) return;
        const price = Number(rangeInput.value);
        if (!isFinite(price) || price < rangeProduct.min || price > rangeProduct.max) {
            BCC.toast('error', 'Harga harus di antara ' + BCC.formatRupiah(rangeProduct.min) + ' dan ' + BCC.formatRupiah(rangeProduct.max) + '.');
            rangeInput.focus();
            return;
        }
        const productId = rangeProduct.id;
        if (addToCart(productId, 1, Math.round(price))) {
            BCC.closeModal('rangePriceModal');
            rangeProduct = null;
        }
    }

    if (rangeAdd) rangeAdd.addEventListener('click', submitRangePrice);
    if (rangeInput) {
        rangeInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                submitRangePrice();
            }
        });
    }

    /* ---------- Product grid events ---------- */
    productGrid.addEventListener('click', function (event) {
        const plus = event.target.closest('[data-qty-plus]');
        const minus = event.target.closest('[data-qty-minus]');
        const card = event.target.closest('.product-card');
        if (!card) return;

        if (plus) {
            event.preventDefault();
            incrementItem(Number(card.dataset.id));
            return;
        }
        if (minus) {
            event.preventDefault();
            decrementItem(Number(card.dataset.id));
            return;
        }
        if (event.target.closest('.qty-stepper')) return;

        const id = Number(card.dataset.id);
        const product = productData(id);
        if (!product || product.stock <= 0) return;
        if (product.hasRange && !itemFor(id)) {
            openRangeModal(product);
        } else {
            incrementItem(id);
        }
    });

    /* ---------- Cart events ---------- */
    if (cartItemsEl) {
        cartItemsEl.addEventListener('click', function (event) {
            const plus = event.target.closest('[data-cart-plus]');
            const minus = event.target.closest('[data-cart-minus]');
            const remove = event.target.closest('[data-cart-remove]');
            if (plus) incrementItem(Number(plus.dataset.cartPlus));
            if (minus) decrementItem(Number(minus.dataset.cartMinus));
            if (remove) removeItem(Number(remove.dataset.cartRemove));
        });
    }

    if (clearCartBtn) {
        clearCartBtn.addEventListener('click', async function () {
            if (!cart.length) return;
            const ok = await BCC.confirm({
                title: 'Kosongkan Keranjang',
                message: 'Semua item pada keranjang akan dihapus. Lanjutkan?',
                confirmText: 'Ya, Kosongkan',
                tone: 'danger'
            });
            if (!ok) return;
            cart = [];
            renderCart();
            BCC.toast('info', 'Keranjang berhasil dikosongkan.');
        });
    }

    if (paymentMethod) {
        paymentMethod.addEventListener('change', function () {
            if (paymentMethod.value === 'Piutang') {
                if (paidInput) paidInput.value = '0';
            } else if (paymentMethod.value === 'Transfer') {
                if (paidInput) paidInput.value = String(Math.round(totalAmount()));
            }
            updatePaidFieldForMethod();
            updateChange();
        });
    }

    if (paidInput) {
        paidInput.addEventListener('input', updateChange);
        paidInput.addEventListener('change', updateChange);
    }

    document.querySelectorAll('[data-cash]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!paidInput) return;
            const value = button.getAttribute('data-cash');
            paidInput.value = value === 'exact' ? String(Math.round(totalAmount())) : value;
            updateChange();
        });
    });

    /* ---------- Filters ---------- */
    function applyProductFilters() {
        const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const category = categoryFilter ? categoryFilter.value : '';
        let visible = 0;
        allVisibleCards().forEach(function (card) {
            const matchesName = !query || card.dataset.name.toLowerCase().indexOf(query) !== -1;
            const matchesCategory = !category || card.dataset.categoryId === category;
            const show = matchesName && matchesCategory;
            card.hidden = !show;
            if (show) visible++;
        });
        if (productEmpty) productEmpty.hidden = visible !== 0;
    }

    if (applyFilter) applyFilter.addEventListener('click', applyProductFilters);
    if (categoryFilter) categoryFilter.addEventListener('change', applyProductFilters);
    if (searchInput) {
        searchInput.addEventListener('input', BCC.debounce(applyProductFilters, 220));
        searchInput.addEventListener('search', applyProductFilters);
    }
    if (resetFilter) {
        resetFilter.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (categoryFilter) categoryFilter.value = '';
            applyProductFilters();
        });
    }

    /* ---------- Save transaction ---------- */
    async function saveTransaction() {
        if (processing || !saveButton) return;
        if (!cart.length) {
            BCC.toast('error', 'Keranjang masih kosong.');
            return;
        }
        if (!paymentMethod) return;

        const total = totalAmount();
        const paid = paidValue();
        const method = paymentMethod.value;
        if (method !== 'Piutang' && paid < total) {
            BCC.toast('error', 'Uang pembayaran kurang dari total transaksi.');
            if (paidInput) paidInput.focus();
            return;
        }
        if (method === 'Piutang' && paid > total) {
            BCC.toast('error', 'Pembayaran piutang tidak boleh melebihi total transaksi.');
            return;
        }

        processing = true;
        updateChange();
        BCC.setLoading(saveButton, true, 'Menyimpan…');

        const payload = {
            items: cart.map(function (item) {
                return { id: item.id, quantity: item.quantity, price: item.price };
            }),
            payment_method: method,
            paid_amount: paid,
            customer_name: customerInput ? customerInput.value.trim() : '',
            idempotency_key: idempotencyKey
        };

        try {
            const response = await BCC.api('api/transactions/store', {
                method: 'POST',
                body: payload
            });

            lastTransaction = response.transaction;
            showSuccess(response.transaction, response.duplicate);
            cart.forEach(stockAfterSale);
            cart = [];
            idempotencyKey = generateKey();
            if (paidInput) paidInput.value = '';
            if (customerInput) customerInput.value = '';
            if (paymentMethod) paymentMethod.value = 'Tunai';
            if (customerWrap) customerWrap.hidden = true;
            processing = false;
            BCC.setLoading(saveButton, false);
            renderCart();
        } catch (error) {
            processing = false;
            BCC.setLoading(saveButton, false);
            updateChange();
            BCC.toast('error', error.message || 'Transaksi gagal disimpan.');
        }
    }

    if (saveButton) saveButton.addEventListener('click', saveTransaction);

    function showSuccess(transaction, duplicate) {
        if (!receiptSummary) return;
        const changeLabel = transaction.status === 'piutang' ? 'Sisa Piutang' : 'Kembalian';
        const changeValue = transaction.status === 'piutang'
            ? transaction.remaining_amount
            : transaction.change_amount;

        receiptSummary.innerHTML = '' +
            '<div class="summary-line"><span>No. Invoice</span><strong>' + BCC.escapeHtml(transaction.invoice_number) + '</strong></div>' +
            '<div class="summary-line"><span>Metode Bayar</span><strong>' + BCC.escapeHtml(transaction.payment_method) + '</strong></div>' +
            '<div class="summary-line"><span>Jumlah Item</span><strong>' + BCC.formatNumber(transaction.item_count) + ' item</strong></div>' +
            '<div class="summary-line"><span>Total Belanja</span><strong>' + BCC.formatRupiah(transaction.total_amount) + '</strong></div>' +
            '<div class="summary-line"><span>Uang Dibayar</span><strong>' + BCC.formatRupiah(transaction.paid_amount) + '</strong></div>' +
            '<div class="summary-line grand"><span>' + changeLabel + '</span><strong>' + BCC.formatRupiah(changeValue) + '</strong></div>' +
            (duplicate ? '<div class="summary-line" style="color:#a76b10"><span>Catatan</span><strong>Transaksi sudah tersimpan sebelumnya</strong></div>' : '');

        buildReceipt(transaction, changeLabel, changeValue);
        BCC.openModal('successModal');
        BCC.toast('success', duplicate ? 'Transaksi sudah tersimpan sebelumnya.' : 'Transaksi berhasil disimpan.');
    }

    function buildReceipt(transaction, changeLabel, changeValue) {
        if (!receiptPrint) return;
        const rows = (transaction.details || []).map(function (item) {
            return '<tr><td>' + BCC.escapeHtml(item.product_name) + '<br><small>' +
                item.quantity + ' x ' + BCC.formatRupiah(item.price) + '</small></td>' +
                '<td style="text-align:right">' + BCC.formatRupiah(item.subtotal) + '</td></tr>';
        }).join('');

        receiptPrint.innerHTML = '' +
            '<div class="struk">' +
            '<h2>BEST COPY CENTER</h2>' +
            '<p class="struk-sub">TEFA MPLB - SMKN 1 CIAMIS</p>' +
            '<hr>' +
            '<p><strong>' + BCC.escapeHtml(transaction.invoice_number) + '</strong><br>' +
            BCC.escapeHtml(transaction.waktu) + '<br>Kasir: ' + BCC.escapeHtml(transaction.cashier_name) + '</p>' +
            '<hr>' +
            '<table style="width:100%;border-collapse:collapse;font-size:11px">' + rows + '</table>' +
            '<hr>' +
            '<table style="width:100%;font-size:11px">' +
            '<tr><td>Total</td><td style="text-align:right"><strong>' + BCC.formatRupiah(transaction.total_amount) + '</strong></td></tr>' +
            '<tr><td>Bayar</td><td style="text-align:right">' + BCC.formatRupiah(transaction.paid_amount) + '</td></tr>' +
            '<tr><td>' + changeLabel + '</td><td style="text-align:right">' + BCC.formatRupiah(changeValue) + '</td></tr>' +
            '</table>' +
            '<hr>' +
            '<p class="struk-thanks">Terima kasih telah berbelanja<br>di Best Copy Center TEFA MPLB</p>' +
            '</div>';
    }

    if (printReceipt) {
        printReceipt.addEventListener('click', function () {
            if (!lastTransaction) return;
            const printWindow = window.open('', '_blank', 'width=380,height=640');
            if (!printWindow) {
                BCC.toast('error', 'Popup diblokir browser. Izinkan popup untuk mencetak struk.');
                return;
            }
            printWindow.document.write('<!DOCTYPE html><html><head><title>Struk ' + BCC.escapeHtml(lastTransaction.invoice_number) + '</title>' +
                '<style>body{font-family:"Courier New",monospace;font-size:12px;color:#111;padding:16px;max-width:300px;margin:0 auto}' +
                'h2{font-size:15px;text-align:center;margin:0 0 2px}.struk-sub{text-align:center;font-size:10px;margin:0 0 8px}' +
                'hr{border:0;border-top:1px dashed #999;margin:8px 0}p{margin:4px 0;line-height:1.5}' +
                '.struk-thanks{text-align:center;font-size:10px}table{width:100%;border-collapse:collapse}td{padding:2px 0;vertical-align:top}' +
                '@media print{body{padding:0}}</style></head><body>' + receiptPrint.innerHTML + '</body></html>');
            printWindow.document.close();
            printWindow.focus();
            setTimeout(function () { printWindow.print(); }, 300);
        });
    }

    document.querySelectorAll('[data-success-close]').forEach(function (el) {
        el.addEventListener('click', function () {
            BCC.closeModal('successModal');
            if (searchInput) searchInput.focus();
        });
    });

    /* ---------- Init ---------- */
    restoreCart();
    if (paymentMethod) paymentMethod.value = 'Tunai';
    updatePaidFieldForMethod();
    renderCart();
    applyProductFilters();
})();
