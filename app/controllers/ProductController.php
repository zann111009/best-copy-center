<?php
/**
 * Manajemen produk dan API katalog produk.
 */
class ProductController extends Controller
{
    public function index(): void
    {
        Auth::requireAdmin();

        $productModel = new Product();
        $categoryModel = new Category();
        $products = $productModel->all();
        $categories = $categoryModel->allWithCount();

        $totalStock = array_sum(array_map(static fn ($p) => (int) $p['stock'], $products));
        $activeCount = count(array_filter($products, static fn ($p) => $p['status'] === 'active'));

        $this->view('admin/products', [
            'pageTitle'  => 'Manajemen Produk',
            'products'   => $products,
            'categories' => $categories,
            'stats'      => [
                'total'  => count($products),
                'active' => $activeCount,
                'stock'  => $totalStock,
                'category_count' => count($categories),
            ],
            'pageScript' => 'products.js',
        ]);
    }

    public function apiPos(): void
    {
        Auth::requireLogin();
        $productModel = new Product();
        $categoryModel = new Category();
        $products = array_map([$productModel, 'toApi'], $productModel->available(['category_id' => [1, 2]]));

        $this->success('Daftar produk dimuat.', [
            'products'   => $products,
            'categories' => $categoryModel->all(),
        ]);
    }

    public function store(): void
    {
        $this->adminApi();
        $this->requirePost();
        $this->requireCsrf();

        try {
            $data = $this->validateProduct($this->input());
            $data['image'] = $this->handleUpload();
            $productModel = new Product();
            $id = $productModel->create($data, Auth::id());
            $product = $productModel->find($id);
            $this->success('Produk berhasil ditambahkan.', ['product' => $product]);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
        }
    }

    public function update(): void
    {
        $this->adminApi();
        $this->requirePost();
        $this->requireCsrf();

        try {
            $input = $this->input();
            $id = (int) ($input['id'] ?? 0);
            $productModel = new Product();
            $old = $productModel->find($id);
            if (!$old) {
                throw new RuntimeException('Produk tidak ditemukan.');
            }

            $data = $this->validateProduct($this->input());
            $data['image'] = $old['image'];
            $newImage = $this->handleUpload();
            if ($newImage !== null) {
                $data['image'] = $newImage;
                $this->deleteUploadedFile($old['image']);
            }
            $input = $this->input();
            if (isset($input['remove_image']) && (string) $input['remove_image'] === '1') {
                $this->deleteUploadedFile($data['image']);
                $data['image'] = null;
            }

            $productModel->update($id, $data, Auth::id());
            $this->success('Produk berhasil diperbarui.', ['product' => $productModel->find($id)]);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
        }
    }

    public function delete(): void
    {
        $this->adminApi();
        $this->requirePost();
        $this->requireCsrf();

        $input = $this->input();
        $id = (int) ($input['id'] ?? 0);
        $productModel = new Product();
        $product = $productModel->find($id);
        if (!$product) {
            $this->error('Produk tidak ditemukan.', 404);
        }

        try {
            $productModel->delete($id);
            $this->deleteUploadedFile($product['image']);
            $this->success('Produk berhasil dihapus. Riwayat transaksi lama tetap tersimpan.');
        } catch (PDOException $e) {
            error_log('[BCC PRODUCT DELETE] ' . $e->getMessage());
            $this->error('Produk gagal dihapus karena masih terhubung dengan data lain.');
        }
    }

    public function toggle(): void
    {
        $this->adminApi();
        $this->requirePost();
        $this->requireCsrf();

        $input = $this->input();
        $id = (int) ($input['id'] ?? 0);
        $productModel = new Product();
        $product = $productModel->find($id);
        if (!$product) {
            $this->error('Produk tidak ditemukan.', 404);
        }

        $newStatus = $product['status'] === 'active' ? 'inactive' : 'active';
        $productModel->setStatus($id, $newStatus);
        $this->success(
            'Status produk diubah menjadi ' . strtolower(status_label($newStatus)) . '.',
            ['status' => $newStatus, 'status_label' => status_label($newStatus)]
        );
    }

    public function movements(): void
    {
        $this->adminApi();
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            $this->error('Produk tidak valid.', 400);
        }
        $rows = (new StockMovement())->byProduct($id, 30);
        $mapped = array_map(static function (array $row): array {
            return [
                'id'            => (int) $row['id'],
                'movement_type' => $row['movement_type'],
                'quantity'      => (int) $row['quantity'],
                'description'   => $row['description'],
                'user_name'     => $row['user_name'] ?: 'Sistem',
                'created_at'    => format_tanggal($row['created_at'], true),
            ];
        }, $rows);
        $this->success('Riwayat stok dimuat.', ['movements' => $mapped]);
    }

    private function validateProduct(array $input): array
    {
        $name = input_string($input['name'] ?? '', 120);
        $categoryId = (int) ($input['category_id'] ?? 0);
        $description = input_string($input['description'] ?? '', 1000);
        $price = $input['price'] ?? '';
        $stock = $input['stock'] ?? '';
        $status = $input['status'] ?? 'active';
        $minPrice = $input['min_price'] ?? '';
        $maxPrice = $input['max_price'] ?? '';

        if (mb_strlen($name) < 2) {
            throw new RuntimeException('Nama produk minimal 2 karakter.');
        }
        $category = (new Category())->find($categoryId);
        if (!$category) {
            throw new RuntimeException('Kategori produk wajib dipilih dengan benar.');
        }
        if (!is_numeric($price) || (float) $price < 0) {
            throw new RuntimeException('Harga produk harus berupa angka dan tidak boleh negatif.');
        }
        if (!is_numeric($stock) || (int) $stock < 0) {
            throw new RuntimeException('Stok produk harus berupa angka bulat dan tidak boleh negatif.');
        }
        if (!in_array($status, ['active', 'inactive'], true)) {
            throw new RuntimeException('Status produk tidak valid.');
        }

        $min = ($minPrice === '' || $minPrice === null) ? 0.0 : (float) $minPrice;
        $max = ($maxPrice === '' || $maxPrice === null) ? 0.0 : (float) $maxPrice;
        if ($min < 0 || $max < 0) {
            throw new RuntimeException('Rentang harga tidak boleh negatif.');
        }
        if ($min > 0 || $max > 0) {
            if ($min <= 0 || $max <= 0) {
                throw new RuntimeException('Harga minimum dan maksimum harus diisi keduanya untuk produk dengan rentang harga.');
            }
            if ($max < $min) {
                throw new RuntimeException('Harga maksimum tidak boleh lebih kecil dari harga minimum.');
            }
        }

        return [
            'category_id' => $categoryId,
            'name'        => $name,
            'description' => $description,
            'price'       => round((float) $price, 2),
            'min_price'   => round($min, 2),
            'max_price'   => round($max, 2),
            'stock'       => (int) $stock,
            'status'      => $status,
        ];
    }

    private function handleUpload(): ?string
    {
        if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Gambar gagal diunggah (kode ' . $file['error'] . ').');
        }
        if ($file['size'] > UPLOAD_MAX_BYTES) {
            throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
        }

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
        }
        if (@getimagesize($file['tmp_name']) === false) {
            throw new RuntimeException('File yang diunggah bukan gambar yang valid.');
        }

        $dir = BASE_PATH . '/public/assets/uploads/products';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Folder upload tidak dapat dibuat.');
        }

        $filename = 'produk-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            throw new RuntimeException('Gambar gagal disimpan ke folder upload.');
        }

        return 'uploads/products/' . $filename;
    }

    private function deleteUploadedFile(?string $image): void
    {
        if (!$image || strpos($image, 'uploads/products/') !== 0) {
            return;
        }
        $path = BASE_PATH . '/public/assets/' . $image;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
