<?php
/**
 * Riwayat transaksi dan API penyimpanan transaksi.
 */
class TransactionController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();

        $filters = [
            'search' => input_string($_GET['search'] ?? '', 100),
            'start'  => input_string($_GET['start'] ?? '', 10),
            'end'    => input_string($_GET['end'] ?? '', 10),
            'status' => input_string($_GET['status'] ?? '', 20),
        ];

        $onlyUserId = Auth::isKasir() ? Auth::id() : null;
        $model = new Transaction();
        $transactions = $model->getList($filters, $onlyUserId, 200);
        $summary = $model->getSummary($filters, $onlyUserId);

        $this->view('transactions/index', [
            'pageTitle'    => 'Transaksi',
            'transactions' => $transactions,
            'summary'      => $summary,
            'filters'      => $filters,
            'isAdmin'      => Auth::isAdmin(),
            'pageScript'   => 'transactions.js',
        ]);
    }

    public function apiList(): void
    {
        $this->authApi();

        $filters = [
            'search' => input_string($_GET['search'] ?? '', 100),
            'start'  => input_string($_GET['start'] ?? '', 10),
            'end'    => input_string($_GET['end'] ?? '', 10),
            'status' => input_string($_GET['status'] ?? '', 20),
        ];
        $onlyUserId = Auth::isKasir() ? Auth::id() : null;

        $model = new Transaction();
        $transactions = $model->getList($filters, $onlyUserId, 500);
        $summary = $model->getSummary($filters, $onlyUserId);

        $this->json([
            'success'      => true,
            'transactions' => $transactions,
            'summary'      => $summary,
            'count'        => count($transactions),
            'server_time'  => date('H:i:s'),
            'is_admin'     => Auth::isAdmin(),
        ]);
    }

    public function apiDetail(): void
    {
        $this->authApi();
        $id = (int) ($_GET['id'] ?? 0);
        $model = new Transaction();
        $detail = $model->findDetail($id, Auth::isKasir() ? Auth::id() : null);
        if (!$detail) {
            $this->error('Transaksi tidak ditemukan.', 404);
        }
        $this->success('Detail transaksi dimuat.', ['transaction' => $detail]);
    }

    public function store(): void
    {
        $this->authApi();
        if (!in_array(Auth::role(), ['admin', 'kasir'], true)) {
            $this->error('Akses ditolak.', 403);
        }
        $this->requirePost();
        $this->requireCsrf();

        $input = $this->input();
        $items = $input['items'] ?? [];
        if (!is_array($items) || empty($items)) {
            $this->error('Keranjang masih kosong.');
        }

        $paymentMethod = input_string($input['payment_method'] ?? 'Tunai', 20);
        $paid = $input['paid_amount'] ?? 0;
        if (!is_numeric($paid) || (float) $paid < 0) {
            $this->error('Nominal pembayaran tidak valid.');
        }

        $customerName = input_string($input['customer_name'] ?? '', 100);
        $idempotencyKey = input_string($input['idempotency_key'] ?? '', 80);
        if ($idempotencyKey !== '' && !preg_match('/^[A-Za-z0-9\-_:.]{8,80}$/', $idempotencyKey)) {
            $this->error('Kunci idempotensi transaksi tidak valid.');
        }

        try {
            $model = new Transaction();
            $transaction = $model->createTransaction(
                $items,
                (int) Auth::id(),
                $paymentMethod,
                (float) $paid,
                $idempotencyKey !== '' ? $idempotencyKey : null,
                $customerName
            );

            $message = !empty($transaction['duplicate'])
                ? 'Transaksi ini sudah tersimpan sebelumnya.'
                : 'Transaksi berhasil disimpan.';

            $this->success($message, [
                'transaction' => $transaction,
                'duplicate'   => !empty($transaction['duplicate']),
            ], 201);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
        }
    }

    public function updateStatus(): void
    {
        $this->adminApi();
        $this->requirePost();
        $this->requireCsrf();

        $input = $this->input();
        $id = (int) ($input['id'] ?? 0);
        $status = input_string($input['status'] ?? '', 20);
        $paid = isset($input['paid_amount']) && $input['paid_amount'] !== '' ? (float) $input['paid_amount'] : null;

        try {
            $model = new Transaction();
            $transaction = $model->updateStatus($id, $status, $paid);
            $this->success('Status transaksi berhasil diperbarui.', ['transaction' => $transaction]);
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
        if ($id <= 0) {
            $this->error('Transaksi tidak valid.');
        }

        try {
            (new Transaction())->deleteTransaction($id);
            $this->success('Transaksi berhasil dihapus dan stok produk telah disesuaikan.');
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
        }
    }
}
