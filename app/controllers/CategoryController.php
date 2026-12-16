<?php
/**
 * Manajemen kategori.
 */
class CategoryController extends Controller
{
    public function index(): void
    {
        Auth::requireAdmin();
        $categories = (new Category())->allWithCount();
        $this->view('categories/index', [
            'pageTitle'  => 'Kategori Produk',
            'categories' => $categories,
            'pageScript' => 'categories.js',
        ]);
    }

    public function store(): void
    {
        $this->adminApi();
        $this->requirePost();
        $this->requireCsrf();

        $input = $this->input();
        $name = input_string($input['name'] ?? '', 60);
        $description = input_string($input['description'] ?? '', 500);
        if (mb_strlen($name) < 2) {
            $this->error('Nama kategori minimal 2 karakter.');
        }

        $model = new Category();
        if ($model->nameExists($name)) {
            $this->error('Nama kategori sudah digunakan.');
        }
        $id = $model->create($name, $description);
        $this->success('Kategori berhasil ditambahkan.', ['category' => $model->find($id)]);
    }

    public function update(): void
    {
        $this->adminApi();
        $this->requirePost();
        $this->requireCsrf();

        $input = $this->input();
        $id = (int) ($input['id'] ?? 0);
        $name = input_string($input['name'] ?? '', 60);
        $description = input_string($input['description'] ?? '', 500);
        $model = new Category();
        if (!$model->find($id)) {
            $this->error('Kategori tidak ditemukan.', 404);
        }
        if (mb_strlen($name) < 2) {
            $this->error('Nama kategori minimal 2 karakter.');
        }
        if ($model->nameExists($name, $id)) {
            $this->error('Nama kategori sudah digunakan.');
        }
        $model->update($id, $name, $description);
        $this->success('Kategori berhasil diperbarui.', ['category' => $model->find($id)]);
    }

    public function delete(): void
    {
        $this->adminApi();
        $this->requirePost();
        $this->requireCsrf();

        $input = $this->input();
        $id = (int) ($input['id'] ?? 0);
        $model = new Category();
        $category = $model->find($id);
        if (!$category) {
            $this->error('Kategori tidak ditemukan.', 404);
        }
        if ($model->productCount($id) > 0) {
            $this->error('Kategori tidak dapat dihapus karena masih memiliki produk.');
        }
        $model->delete($id);
        $this->success('Kategori berhasil dihapus.');
    }
}
