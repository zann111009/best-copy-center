<?php
/**
 * Halaman kasir (Point of Sale).
 */
class KasirController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $categoryModel = new Category();
        $productModel = new Product();
        $transactionModel = new Transaction();

        $categories = $categoryModel->all();
        $products = array_map([$productModel, 'toApi'], $productModel->available(['category_id' => [1, 2]]));

        $todayStats = $transactionModel->getSummary(
            ['start' => date('Y-m-d'), 'end' => date('Y-m-d')],
            Auth::isAdmin() ? null : Auth::id()
        );

        $this->view('kasir/index', [
            'pageTitle'  => 'Dashboard Kasir',
            'categories' => $categories,
            'products'   => $products,
            'todayStats' => $todayStats,
            'pageScript' => 'kasir.js',
        ]);
    }
}
