<div class="page-head">
    <div>
        <h1 class="page-title">Manajemen Produk</h1>
        <p class="page-sub">Kelola barang, jasa, dessert, harga, stok, dan ketersediaan produk.</p>
    </div>
    <div class="page-head-meta">
        <button type="button" class="btn btn-primary" id="addProductButton"><?= icon('plus') ?> Tambah Produk</button>
    </div>
</div>

<div class="mini-stats">
    <div class="mini-stat">
        <span class="mini-stat-icon blue"><?= icon('box') ?></span>
        <div><strong><?= e(format_angka($stats['total'])) ?></strong><span>Total produk</span></div>
    </div>
    <div class="mini-stat">
        <span class="mini-stat-icon green"><?= icon('check') ?></span>
        <div><strong><?= e(format_angka($stats['active'])) ?></strong><span>Produk aktif</span></div>
    </div>
    <div class="mini-stat">
        <span class="mini-stat-icon amber"><?= icon('chart') ?></span>
        <div><strong><?= e(format_angka($stats['stock'])) ?></strong><span>Total stok</span></div>
    </div>
    <div class="mini-stat">
        <span class="mini-stat-icon navy"><?= icon('tags') ?></span>
        <div><strong><?= e(format_angka($stats['category_count'])) ?></strong><span>Kategori</span></div>
    </div>
</div>

<section class="card">
    <div class="table-toolbar">
        <div class="table-toolbar-search">
            <?= icon('search') ?>
            <input type="search" id="productTableSearch" placeholder="Cari nama produk…" autocomplete="off">
        </div>
        <div class="table-toolbar-filters">
            <select id="productCategoryFilter" class="form-control form-control-sm">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="productStatusFilter" class="form-control form-control-sm">
                <option value="">Semua status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </select>
            <button type="button" class="btn btn-secondary btn-sm" id="resetProductTable">Reset</button>
        </div>
    </div>

    <div class="table-wrap">
        <table class="data-table product-table">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th class="text-right">Harga</th>
                    <th class="text-center">Stok</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody id="productTableBody">
            <?php if (empty($products)): ?>
                <tr><td colspan="6"><div class="empty-state"><?= icon('box') ?><h3>Belum ada produk</h3><p>Tambahkan produk pertama Anda.</p></div></td></tr>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <?php
                    $hasRange = (float) $product['max_price'] > (float) $product['min_price'] && (float) $product['min_price'] > 0;
                    $priceLabel = $hasRange
                        ? format_rupiah($product['min_price']) . ' - ' . format_rupiah($product['max_price'], false)
                        : format_rupiah($product['price']);
                    $isLow = (int) $product['stock'] <= 5;
                    ?>
                    <tr data-row-product
                        data-name="<?= e(strtolower($product['name'])) ?>"
                        data-category-id="<?= (int) $product['category_id'] ?>"
                        data-status="<?= e($product['status']) ?>">
                        <td>
                            <div class="product-cell">
                                <img class="product-cell-img" src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
                                <div class="product-cell-text">
                                    <span class="table-primary"><?= e($product['name']) ?></span>
                                    <span class="table-secondary"><?= e(short_text($product['description'] ?: 'Tanpa deskripsi', 54)) ?></span>
                                </div>
                            </div>
                        </td>
                        <td><span class="category-chip"><?= e($product['category_name'] ?: '-') ?></span></td>
                        <td class="text-right"><strong><?= e($priceLabel) ?></strong><?php if ($hasRange): ?><div class="table-secondary">Rentang harga</div><?php endif; ?></td>
                        <td class="text-center">
                            <span class="stock-pill<?= $isLow ? ' stock-low' : '' ?>"><?= e(format_angka($product['stock'])) ?></span>
                        </td>
                        <td class="text-center">
                            <button type="button" class="status-toggle" data-toggle-product="<?= (int) $product['id'] ?>" title="Klik untuk mengubah status">
                                <?= status_badge($product['status']) ?>
                            </button>
                        </td>
                        <td class="text-right">
                            <div class="table-actions">
                                <button type="button" class="btn-icon" data-stock-history="<?= (int) $product['id'] ?>" title="Riwayat stok"><?= icon('clock') ?></button>
                                <button type="button" class="btn-icon btn-icon-blue" data-edit-product="<?= (int) $product['id'] ?>" title="Edit produk"><?= icon('edit') ?></button>
                                <button type="button" class="btn-icon btn-icon-danger" data-delete-product="<?= (int) $product['id'] ?>" data-product-name="<?= e($product['name']) ?>" title="Hapus produk"><?= icon('trash') ?></button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-foot">
        <span class="text-muted" id="productTableCount"><?= e(format_angka(count($products))) ?> produk ditampilkan</span>
        <span class="live-note"><span class="live-dot"></span> Perubahan langsung tersimpan ke database</span>
    </div>
</section>

<!-- Modal Produk -->
<div class="modal" id="productModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="productModalTitle">
    <div class="modal-overlay" data-close-modal></div>
    <div class="modal-dialog modal-lg">
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><?= icon('x') ?></button>
        <div class="modal-head">
            <div class="modal-icon modal-icon-blue"><?= icon('box') ?></div>
            <div>
                <h2 id="productModalTitle">Tambah Produk</h2>
                <p class="modal-sub">Lengkapi informasi produk di bawah ini.</p>
            </div>
        </div>

        <form id="productForm" enctype="multipart/form-data" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="id" id="productId" value="">
            <input type="hidden" name="remove_image" id="removeImage" value="0">

            <div class="form-grid two-cols">
                <div class="form-group">
                    <label for="productName">Nama Produk <span class="required">*</span></label>
                    <input type="text" class="form-control" id="productName" name="name" required maxlength="120" placeholder="Contoh: Pulpen Joyko">
                </div>
                <div class="form-group">
                    <label for="productCategory">Kategori <span class="required">*</span></label>
                    <select class="form-control" id="productCategory" name="category_id" required>
                        <option value="">Pilih kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="productPrice">Harga <span class="required">*</span></label>
                    <div class="currency-input">
                        <span class="currency-prefix">Rp</span>
                        <input type="number" class="form-control" id="productPrice" name="price" min="0" step="100" required placeholder="0">
                    </div>
                </div>
                <div class="form-group">
                    <label for="productStock">Stok <span class="required">*</span></label>
                    <input type="number" class="form-control" id="productStock" name="stock" min="0" step="1" required placeholder="0">
                    <small class="field-hint">Stok jasa dapat diisi kapasitas layanan harian.</small>
                </div>
                <div class="form-group">
                    <label for="productMinPrice">Harga Minimum <small>(opsional)</small></label>
                    <div class="currency-input">
                        <span class="currency-prefix">Rp</span>
                        <input type="number" class="form-control" id="productMinPrice" name="min_price" min="0" step="100" placeholder="0">
                    </div>
                </div>
                <div class="form-group">
                    <label for="productMaxPrice">Harga Maksimum <small>(opsional)</small></label>
                    <div class="currency-input">
                        <span class="currency-prefix">Rp</span>
                        <input type="number" class="form-control" id="productMaxPrice" name="max_price" min="0" step="100" placeholder="0">
                    </div>
                </div>
            </div>
            <p class="field-hint range-hint-inline"><?= icon('info') ?> Isi harga minimum &amp; maksimum hanya untuk jasa dengan harga bervariasi, seperti laminating. Kosongkan untuk harga tetap.</p>

            <div class="form-group">
                <label for="productDescription">Deskripsi</label>
                <textarea class="form-control" id="productDescription" name="description" rows="3" maxlength="1000" placeholder="Deskripsi singkat produk atau layanan"></textarea>
            </div>

            <div class="form-grid two-cols align-start">
                <div class="form-group">
                    <label for="productImage">Gambar Produk</label>
                    <div class="upload-box" id="uploadBox">
                        <img id="imagePreview" src="<?= e(asset('images/products/placeholder.svg')) ?>" alt="Pratinjau gambar">
                        <div class="upload-box-text">
                            <strong>Pilih gambar</strong>
                            <span>JPG, PNG, WEBP — maksimal 2 MB</span>
                        </div>
                        <input type="file" id="productImage" name="image" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <label class="check-row check-row-sm" id="removeImageWrap" hidden>
                        <input type="checkbox" id="removeImageCheck">
                        <span class="check-box"><?= icon('check') ?></span>
                        <span>Hapus gambar saat ini</span>
                    </label>
                </div>
                <div class="form-group">
                    <label for="productStatus">Status</label>
                    <select class="form-control" id="productStatus" name="status">
                        <option value="active">Aktif — dapat dijual di kasir</option>
                        <option value="inactive">Nonaktif — disembunyikan dari kasir</option>
                    </select>
                    <div class="form-note">
                        <strong><?= icon('info') ?> Catatan</strong>
                        <span>Produk nonaktif tetap tersimpan dan dapat diaktifkan kembali kapan saja.</span>
                    </div>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary" id="saveProductButton">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Riwayat Stok -->
<div class="modal" id="stockHistoryModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="stockHistoryTitle">
    <div class="modal-overlay" data-close-modal></div>
    <div class="modal-dialog">
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><?= icon('x') ?></button>
        <div class="modal-head">
            <div class="modal-icon modal-icon-blue"><?= icon('clock') ?></div>
            <div>
                <h2 id="stockHistoryTitle">Riwayat Stok</h2>
                <p class="modal-sub" id="stockHistoryProduct">-</p>
            </div>
        </div>
        <div id="stockHistoryBody" class="stock-history"></div>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary" data-close-modal>Tutup</button>
        </div>
    </div>
</div>

<script>
window.BCC_PRODUCTS = <?= json_encode(array_map(static function (array $p): array {
    return [
        'id'          => (int) $p['id'],
        'name'        => $p['name'],
        'category_id' => (int) $p['category_id'],
        'description' => $p['description'] ?? '',
        'price'       => (float) $p['price'],
        'min_price'   => (float) $p['min_price'],
        'max_price'   => (float) $p['max_price'],
        'stock'       => (int) $p['stock'],
        'status'      => $p['status'],
        'image_url'   => product_image($p['image']),
        'has_image'   => !empty($p['image']),
    ];
}, $products), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
