<div class="page-head pos-page-head">
    <div>
        <h1 class="page-title">Dashboard Kasir</h1>
        <p class="page-sub">Pilih produk atau jasa, lalu selesaikan pembayaran pelanggan.</p>
    </div>
    <div class="page-head-meta">
        <span class="date-pill"><?= icon('clock') ?> <?= e(format_tanggal(today_date(), true)) ?></span>
    </div>
</div>

<div class="pos-layout">
    <section class="pos-products">
        <div class="card filter-card pos-filter">
            <div class="filter-grid pos-filter-grid">
                <div class="form-group filter-search">
                    <label for="productSearch">Cari produk</label>
                    <div class="input-icon-wrap">
                        <?= icon('search', 'input-icon') ?>
                        <input type="search" id="productSearch" class="form-control with-icon" placeholder="Nama produk" autocomplete="off">
                    </div>
                </div>
                <div class="form-group">
                    <label for="categoryFilter">Kategori</label>
                    <select id="categoryFilter" class="form-control">
                        <option value="">Semua kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="button" class="btn btn-primary" id="applyProductFilter">Tampilkan</button>
                    <button type="button" class="btn btn-secondary" id="resetProductFilter">Reset</button>
                </div>
            </div>
        </div>

        <div class="product-grid" id="productGrid">
            <?php foreach ($products as $product): ?>
                <?php
                $hasRange = !empty($product['has_range']);
                $priceLabel = $hasRange
                    ? format_rupiah($product['min_price']) . ' - ' . format_rupiah($product['max_price'], false)
                    : format_rupiah($product['price']);
                $out = (int) $product['stock'] <= 0;
                ?>
                <article class="product-card<?= $out ? ' is-out' : '' ?>"
                         data-id="<?= (int) $product['id'] ?>"
                         data-name="<?= e($product['name']) ?>"
                         data-category-id="<?= (int) $product['category_id'] ?>"
                         data-category="<?= e($product['category_name']) ?>"
                         data-price="<?= e((float) $product['price']) ?>"
                         data-min="<?= e((float) $product['min_price']) ?>"
                         data-max="<?= e((float) $product['max_price']) ?>"
                         data-has-range="<?= $hasRange ? '1' : '0' ?>"
                         data-stock="<?= (int) $product['stock'] ?>"
                         data-image="<?= e($product['image_url']) ?>">
                    <div class="product-thumb">
                        <img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                        <?php if ($out): ?><span class="stock-flag">Stok habis</span><?php endif; ?>
                        <?php if ($hasRange): ?><span class="range-flag">Harga bervariasi</span><?php endif; ?>
                    </div>
                    <div class="product-info">
                        <span class="product-category"><?= e($product['category_name']) ?></span>
                        <h3 class="product-name" title="<?= e($product['name']) ?>"><?= e($product['name']) ?></h3>
                        <span class="product-stock">Stok: <?= (int) $product['stock'] ?></span>
                        <div class="product-bottom">
                            <strong class="product-price"><?= e($priceLabel) ?></strong>
                            <div class="qty-stepper" aria-label="Jumlah <?= e($product['name']) ?>">
                                <button type="button" class="qty-btn" data-qty-minus="<?= (int) $product['id'] ?>" aria-label="Kurangi"><?= icon('minus') ?></button>
                                <span class="qty-value" data-qty-value="<?= (int) $product['id'] ?>">0</span>
                                <button type="button" class="qty-btn" data-qty-plus="<?= (int) $product['id'] ?>" aria-label="Tambah" <?= $out ? 'disabled' : '' ?>><?= icon('plus') ?></button>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="empty-state product-empty" id="productEmpty" hidden>
            <?= icon('search') ?>
            <h3>Produk tidak ditemukan</h3>
            <p>Coba kata kunci atau kategori lain.</p>
        </div>
    </section>

    <aside class="cart-panel" id="cartPanel">
        <div class="cart-head">
            <div>
                <h2>Keranjang</h2>
                <p id="cartSubtitle">Belum ada item</p>
            </div>
            <button type="button" class="btn-clear" id="clearCart" disabled>
                <?= icon('trash') ?> <span>Kosongkan</span>
            </button>
        </div>

        <div class="cart-body" id="cartBody">
            <div class="cart-empty" id="cartEmpty">
                <?= icon('cart') ?>
                <p>Keranjang masih kosong</p>
                <span>Tambahkan produk untuk memulai transaksi.</span>
            </div>
            <div class="cart-items" id="cartItems"></div>
        </div>

        <div class="cart-checkout">
            <div class="cart-summary-box">
                <div class="summary-row"><span>Jumlah item</span><strong id="cartItemCount">0</strong></div>
                <div class="summary-row total"><span>Total</span><strong id="cartTotal">Rp 0</strong></div>
            </div>

            <div class="form-group cart-field">
                <label for="paymentMethod">Metode Pembayaran</label>
                <select id="paymentMethod" class="form-control">
                    <option value="Tunai">Tunai</option>
                    <option value="Transfer">Transfer</option>
                    <option value="Piutang">Piutang</option>
                </select>
            </div>

            <div class="form-group cart-field" id="customerWrap" hidden>
                <label for="customerName">Nama Pelanggan <small>(untuk piutang)</small></label>
                <input type="text" id="customerName" class="form-control" placeholder="Nama pelanggan" maxlength="100">
            </div>

            <div class="form-group cart-field">
                <label for="paidAmount">Uang Bayar</label>
                <div class="currency-input">
                    <span class="currency-prefix">Rp</span>
                    <input type="number" id="paidAmount" class="form-control" min="0" step="1" placeholder="0" inputmode="numeric">
                </div>
            </div>

            <div class="quick-cash" aria-label="Nominal cepat">
                <button type="button" class="quick-cash-btn" data-cash="exact">Uang pas</button>
                <button type="button" class="quick-cash-btn" data-cash="10000">10rb</button>
                <button type="button" class="quick-cash-btn" data-cash="20000">20rb</button>
                <button type="button" class="quick-cash-btn" data-cash="50000">50rb</button>
                <button type="button" class="quick-cash-btn" data-cash="100000">100rb</button>
            </div>

            <div class="change-row">
                <span id="changeLabel">Kembalian</span>
                <strong id="changeAmount">Rp 0</strong>
            </div>

            <button type="button" class="btn btn-primary btn-block btn-save" id="saveTransaction" disabled>
                <?= icon('check') ?> Simpan Transaksi
            </button>
            <p class="cart-note"><?= icon('info') ?> Stok akan berkurang otomatis setelah transaksi berhasil.</p>
        </div>
    </aside>
</div>

<!-- Modal harga jasa -->
<div class="modal" id="rangePriceModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="rangePriceTitle">
    <div class="modal-overlay" data-close-modal></div>
    <div class="modal-dialog modal-sm">
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><?= icon('x') ?></button>
        <div class="modal-icon modal-icon-blue"><?= icon('tags') ?></div>
        <h2 id="rangePriceTitle">Harga Layanan</h2>
        <p class="modal-sub" id="rangeProductName">Atur harga sesuai layanan pelanggan.</p>
        <div class="range-hint" id="rangeHint">-</div>
        <div class="form-group">
            <label for="rangePriceInput">Harga transaksi</label>
            <div class="currency-input">
                <span class="currency-prefix">Rp</span>
                <input type="number" id="rangePriceInput" class="form-control" min="0" step="500" inputmode="numeric">
            </div>
        </div>
        <button type="button" class="btn btn-primary btn-block" id="rangeAddButton">Tambahkan ke Keranjang</button>
    </div>
</div>

<!-- Modal transaksi berhasil -->
<div class="modal" id="successModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="successTitle">
    <div class="modal-overlay" data-success-close></div>
    <div class="modal-dialog success-dialog">
        <div class="success-icon"><?= icon('check') ?></div>
        <h2 id="successTitle">Transaksi Berhasil</h2>
        <p class="modal-sub">Pembayaran telah disimpan dan stok produk telah diperbarui.</p>
        <div class="receipt-summary" id="receiptSummary"></div>
        <div class="success-actions">
            <button type="button" class="btn btn-secondary" id="printReceipt"><?= icon('printer') ?> Cetak Struk</button>
            <button type="button" class="btn btn-primary" data-success-close>Transaksi Baru</button>
        </div>
    </div>
</div>
<div id="receiptPrint" class="receipt-print" aria-hidden="true"></div>
