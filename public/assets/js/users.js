/* ============================================================
   BEST COPY CENTER - Manajemen Pengguna
   ============================================================ */
(function () {
    'use strict';

    const tableBody = document.getElementById('userTableBody');
    if (!tableBody) return;

    const users = Array.isArray(window.BCC_USERS) ? window.BCC_USERS : [];
    const userMap = {};
    users.forEach(function (user) { userMap[Number(user.id)] = user; });

    const searchInput = document.getElementById('userSearch');
    const addButton = document.getElementById('addUserButton');
    const form = document.getElementById('userForm');
    const modalTitle = document.getElementById('userModalTitle');
    const idField = document.getElementById('userId');
    const nameField = document.getElementById('userName');
    const usernameField = document.getElementById('userUsername');
    const roleField = document.getElementById('userRole');
    const statusField = document.getElementById('userStatus');
    const passwordField = document.getElementById('userPassword');
    const passwordRequired = document.getElementById('passwordRequired');
    const passwordHint = document.getElementById('passwordHint');
    const saveButton = document.getElementById('saveUserButton');

    function applyFilter() {
        const term = (searchInput ? searchInput.value : '').trim().toLowerCase();
        tableBody.querySelectorAll('tr[data-row-user]').forEach(function (row) {
            row.hidden = term !== '' && (row.dataset.name || '').indexOf(term) === -1;
        });
    }

    if (searchInput) searchInput.addEventListener('input', BCC.debounce(applyFilter, 150));

    function resetForm() {
        if (!form) return;
        form.reset();
        if (idField) idField.value = '';
        if (roleField) roleField.value = 'kasir';
        if (statusField) statusField.value = '1';
        if (passwordField) {
            passwordField.value = '';
            passwordField.required = true;
            passwordField.setAttribute('placeholder', 'Minimal 8 karakter');
        }
        if (passwordRequired) passwordRequired.hidden = false;
        if (passwordHint) passwordHint.textContent = 'Wajib diisi untuk akun baru.';
        if (modalTitle) modalTitle.textContent = 'Tambah Pengguna';
        if (saveButton) saveButton.textContent = 'Simpan Pengguna';
    }

    if (addButton) {
        addButton.addEventListener('click', function () {
            resetForm();
            BCC.openModal('userModal');
            if (nameField) setTimeout(function () { nameField.focus(); }, 120);
        });
    }

    tableBody.addEventListener('click', function (event) {
        const editBtn = event.target.closest('[data-edit-user]');
        if (editBtn) {
            const user = userMap[Number(editBtn.getAttribute('data-edit-user'))];
            if (!user) return;
            resetForm();
            if (idField) idField.value = user.id;
            if (nameField) nameField.value = user.name || '';
            if (usernameField) usernameField.value = user.username || '';
            if (roleField) roleField.value = user.role || 'kasir';
            if (statusField) statusField.value = String(user.is_active);
            if (passwordField) {
                passwordField.value = '';
                passwordField.required = false;
                passwordField.setAttribute('placeholder', 'Kosongkan bila tidak diubah');
            }
            if (passwordRequired) passwordRequired.hidden = true;
            if (passwordHint) passwordHint.textContent = 'Kosongkan bila password tidak ingin diubah.';
            if (modalTitle) modalTitle.textContent = 'Edit Pengguna';
            if (saveButton) saveButton.textContent = 'Simpan Perubahan';
            BCC.openModal('userModal');
            return;
        }

        const deleteBtn = event.target.closest('[data-delete-user]');
        if (deleteBtn) {
            const id = Number(deleteBtn.getAttribute('data-delete-user'));
            const name = deleteBtn.getAttribute('data-user-name') || 'pengguna ini';
            BCC.confirm({
                title: 'Hapus Pengguna',
                message: 'Hapus akun "' + name + '"? Pengguna yang memiliki transaksi tidak dapat dihapus, nonaktifkan saja.',
                confirmText: 'Ya, Hapus',
                tone: 'danger'
            }).then(function (ok) {
                if (!ok) return;
                BCC.api('api/users/delete', { method: 'POST', body: { id: id } })
                    .then(function (res) {
                        BCC.toast('success', res.message || 'Pengguna dihapus.');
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
            const username = usernameField ? usernameField.value.trim() : '';
            const password = passwordField ? passwordField.value : '';
            const isEdit = idField && idField.value !== '';

            if (name.length < 2) return BCC.toast('error', 'Nama pengguna minimal 2 karakter.');
            if (!/^[a-zA-Z0-9._-]{3,50}$/.test(username)) {
                return BCC.toast('error', 'Username 3-50 karakter, hanya huruf, angka, titik, garis bawah, atau minus.');
            }
            if (!isEdit && password.length < 8) return BCC.toast('error', 'Password minimal 8 karakter.');
            if (isEdit && password !== '' && password.length < 8) return BCC.toast('error', 'Password baru minimal 8 karakter.');

            const payload = {
                name: name,
                username: username,
                role: roleField ? roleField.value : 'kasir',
                is_active: statusField ? statusField.value : '1',
                password: password
            };
            if (isEdit) payload.id = Number(idField.value);

            BCC.setLoading(saveButton, true, 'Menyimpan…');
            BCC.api(isEdit ? 'api/users/update' : 'api/users/store', {
                method: 'POST',
                body: payload
            }).then(function (res) {
                BCC.closeModal('userModal');
                BCC.toast('success', res.message || 'Pengguna disimpan.');
                setTimeout(function () { window.location.reload(); }, 650);
            }).catch(function (err) {
                BCC.setLoading(saveButton, false);
                BCC.toast('error', err.message);
            });
        });
    }

    applyFilter();
})();
