<?php
/**
 * Dashboard admin dan beranda kasir.
 */
class DashboardController extends Controller
{
    public function admin(): void
    {
        Auth::requireAdmin();

        $transactionModel = new Transaction();
        $stats = $transactionModel->getSummary();
        $recent = $transactionModel->getList([], null, 8);

        $productModel = new Product();
        $products = $productModel->all();
        $activeProducts = array_values(array_filter($products, static fn ($p) => $p['status'] === 'active'));
        $lowStock = array_values(array_filter($activeProducts, static fn ($p) => (int) $p['stock'] <= 5));

        $userModel = new User();
        $users = $userModel->all();

        $this->view('admin/dashboard', [
            'pageTitle'      => 'Dashboard Admin',
            'stats'          => $stats,
            'recent'         => $recent,
            'totalProducts'  => count($products),
            'activeProducts' => count($activeProducts),
            'lowStock'       => $lowStock,
            'totalUsers'     => count($users),
        ]);
    }

    public function kasirHome(): void
    {
        Auth::requireLogin();
        if (Auth::isAdmin()) {
            redirect('dashboard');
        }

        $today = date('Y-m-d');
        $transactionModel = new Transaction();
        $filters = ['start' => $today, 'end' => $today];
        $stats = $transactionModel->getSummary($filters, Auth::id());
        $recent = $transactionModel->getList($filters, Auth::id(), 6);

        $itemsToday = $transactionModel->getSummary($filters, Auth::id())['total_item'];
        $productModel = new Product();
        $available = $productModel->available();

        $this->view('kasir/home', [
            'pageTitle'     => 'Dashboard Kasir',
            'stats'         => $stats,
            'recent'        => $recent,
            'itemsToday'    => $itemsToday,
            'availableCount'=> count($available),
            'today'         => $today,
        ]);
    }
}
