<div class="page-head">
    <div>
        <h1 class="page-title">Kategori Produk</h1>
        <p class="page-sub">Kelompokkan produk dan layanan agar katalog kasir lebih rapi.</p>
    </div>
    <div class="page-head-meta">
        <button type="button" class="btn btn-primary" id="addCategoryButton"><?= icon('plus') ?> Tambah Kategori</button>
    </div>
</div>

<section class="card">
    <div class="table-toolbar">
        <div class="table-toolbar-search">
            <?= icon('search') ?>
            <input type="search" id="categorySearch" placeholder="Cari kategori…" autocomplete="off">
        </div>
        <span class="text-muted"><?= e(format_angka(count($categories))) ?> kategori terdaftar</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th class="text-center">Jumlah Produk</th>
                    <th>Dibuat</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody id="categoryTableBody">
            <?php if (empty($categories)): ?>
                <tr><td colspan="5"><div class="empty-state"><?= icon('tags') ?><h3>Belum ada kategori</h3><p>Tambahkan kategori pertama Anda.</p></div></td></tr>
            <?php else: ?>
                <?php foreach ($categories as $category): ?>
                    <tr data-row-category data-name="<?= e(strtolower($category['name'])) ?>">
                        <td><span class="table-primary"><?= e($category['name']) ?></span></td>
                        <td class="table-secondary"><?= e($category['description'] ?: 'Tanpa deskripsi') ?></td>
                        <td class="text-center"><span class="category-chip"><?= e(format_angka($category['product_count'])) ?> produk</span></td>
                        <td><?= e(format_tanggal($category['created_at'])) ?></td>
                        <td class="text-right">
                            <div class="table-actions">
                                <button type="button" class="btn-icon btn-icon-blue" data-edit-category="<?= (int) $category['id'] ?>" data-category-name="<?= e($category['name']) ?>" data-category-description="<?= e($category['description'] ?? '') ?>" title="Edit kategori"><?= icon('edit') ?></button>
                                <button type="button" class="btn-icon btn-icon-danger" data-delete-category="<?= (int) $category['id'] ?>" data-category-name="<?= e($category['name']) ?>" title="Hapus kategori"><?= icon('trash') ?></button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal" id="categoryModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="categoryModalTitle">
    <div class="modal-overlay" data-close-modal></div>
    <div class="modal-dialog modal-sm">
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><?= icon('x') ?></button>
        <div class="modal-head">
            <div class="modal-icon modal-icon-blue"><?= icon('tags') ?></div>
            <div>
                <h2 id="categoryModalTitle">Tambah Kategori</h2>
                <p class="modal-sub">Nama kategori harus unik.</p>
            </div>
        </div>
        <form id="categoryForm" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="id" id="categoryId" value="">
            <div class="form-group">
                <label for="categoryName">Nama Kategori <span class="required">*</span></label>
                <input type="text" class="form-control" id="categoryName" name="name" maxlength="60" required placeholder="Contoh: Barang">
            </div>
            <div class="form-group">
                <label for="categoryDescription">Deskripsi</label>
                <textarea class="form-control" id="categoryDescription" name="description" rows="3" maxlength="500" placeholder="Deskripsi singkat kategori"></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary" id="saveCategoryButton">Simpan</button>
            </div>
        </form>
    </div>
</div>
