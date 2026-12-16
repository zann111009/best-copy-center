/* ============================================================
   BEST COPY CENTER - Kategori Produk
   ============================================================ */
(function () {
    'use strict';

    const tableBody = document.getElementById('categoryTableBody');
    if (!tableBody) return;

    const searchInput = document.getElementById('categorySearch');
    const addButton = document.getElementById('addCategoryButton');
    const form = document.getElementById('categoryForm');
    const modalTitle = document.getElementById('categoryModalTitle');
    const idField = document.getElementById('categoryId');
    const nameField = document.getElementById('categoryName');
    const descriptionField = document.getElementById('categoryDescription');
    const saveButton = document.getElementById('saveCategoryButton');

    function applyFilter() {
        const term = (searchInput ? searchInput.value : '').trim().toLowerCase();
        tableBody.querySelectorAll('tr[data-row-category]').forEach(function (row) {
            row.hidden = term !== '' && (row.dataset.name || '').indexOf(term) === -1;
        });
    }

    if (searchInput) searchInput.addEventListener('input', BCC.debounce(applyFilter, 150));

    function resetForm() {
        if (!form) return;
        form.reset();
        if (idField) idField.value = '';
        if (modalTitle) modalTitle.textContent = 'Tambah Kategori';
        if (saveButton) saveButton.textContent = 'Simpan';
    }

    if (addButton) {
        addButton.addEventListener('click', function () {
            resetForm();
            BCC.openModal('categoryModal');
            if (nameField) setTimeout(function () { nameField.focus(); }, 120);
        });
    }

    tableBody.addEventListener('click', function (event) {
        const editBtn = event.target.closest('[data-edit-category]');
        if (editBtn) {
            resetForm();
            if (idField) idField.value = editBtn.getAttribute('data-edit-category');
            if (nameField) nameField.value = editBtn.getAttribute('data-category-name') || '';
            if (descriptionField) descriptionField.value = editBtn.getAttribute('data-category-description') || '';
            if (modalTitle) modalTitle.textContent = 'Edit Kategori';
            if (saveButton) saveButton.textContent = 'Simpan Perubahan';
            BCC.openModal('categoryModal');
            return;
        }

        const deleteBtn = event.target.closest('[data-delete-category]');
        if (deleteBtn) {
            const id = Number(deleteBtn.getAttribute('data-delete-category'));
            const name = deleteBtn.getAttribute('data-category-name') || 'kategori ini';
            BCC.confirm({
                title: 'Hapus Kategori',
                message: 'Hapus kategori "' + name + '"? Kategori yang masih memiliki produk tidak dapat dihapus.',
                confirmText: 'Ya, Hapus',
                tone: 'danger'
            }).then(function (ok) {
                if (!ok) return;
                BCC.api('api/categories/delete', { method: 'POST', body: { id: id } })
                    .then(function (res) {
                        BCC.toast('success', res.message || 'Kategori dihapus.');
                        setTimeout(function () { window.location.reload(); }, 600);
                    })
                    .catch(function (err) { BCC.toast('error', err.message); });
            });
        }
    });

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const name = nameField ? nameField.value.trim() : '';
            if (name.length < 2) {
                BCC.toast('error', 'Nama kategori minimal 2 karakter.');
                return;
            }

            const isEdit = idField && idField.value !== '';
            const payload = {
                name: name,
                description: descriptionField ? descriptionField.value.trim() : ''
            };
            if (isEdit) payload.id = Number(idField.value);

            BCC.setLoading(saveButton, true, 'Menyimpan…');
            BCC.api(isEdit ? 'api/categories/update' : 'api/categories/store', {
                method: 'POST',
                body: payload
            }).then(function (res) {
                BCC.closeModal('categoryModal');
                BCC.toast('success', res.message || 'Kategori disimpan.');
                setTimeout(function () { window.location.reload(); }, 600);
            }).catch(function (err) {
                BCC.setLoading(saveButton, false);
                BCC.toast('error', err.message);
            });
        });
    }

    applyFilter();
})();
