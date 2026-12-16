<?php
/**
 * Laporan dan rekap bulanan + export PDF/Excel.
 */
class ReportController extends Controller
{
    public function index(): void
    {
        Auth::requireAdmin();

        $filters = $this->filters();
        $model = new Transaction();
        $transactions = $model->getList($filters, null, 1000);
        $summary = $model->getSummary($filters);
        $statusCounts = [
            'selesai'    => 0,
            'piutang'    => 0,
            'dibatalkan' => 0,
        ];
        foreach ($model->getList($filters, null, 20000) as $transaction) {
            if (isset($statusCounts[$transaction['status']])) {
                $statusCounts[$transaction['status']]++;
            }
        }

        $this->view('reports/index', [
            'pageTitle'    => 'Rekap Laporan',
            'transactions' => $transactions,
            'summary'      => $summary,
            'filters'      => $filters,
            'statusCounts' => $statusCounts,
            'pageScript'   => 'reports.js',
        ]);
    }

    public function apiData(): void
    {
        Auth::requireAdmin();
        $filters = $this->filters();
        $model = new Transaction();
        $transactions = $model->getList($filters, null, 1000);
        $summary = $model->getSummary($filters);
        $statusCounts = [
            'selesai'    => 0,
            'piutang'    => 0,
            'dibatalkan' => 0,
        ];
        foreach ($model->getList($filters, null, 20000) as $transaction) {
            if (isset($statusCounts[$transaction['status']])) {
                $statusCounts[$transaction['status']]++;
            }
        }

        $this->json([
            'success'       => true,
            'transactions'  => $transactions,
            'summary'       => $summary,
            'status_counts' => $statusCounts,
            'filters'       => $filters,
            'count'         => count($transactions),
        ]);
    }

    public function exportPdf(): void
    {
        Auth::requireAdmin();
        $filters = $this->filters();
        $model = new Transaction();
        $transactions = $model->getList($filters, null, 20000);
        $summary = $model->getSummary($filters);
        $filename = 'Laporan-BestCopyCenter-' . str_replace('-', '', $filters['start']) . '-' . str_replace('-', '', $filters['end']) . '.pdf';

        require_once BASE_PATH . '/vendor/fpdf/fpdf.php';

        $pdf = new class('L', 'mm', 'A4') extends FPDF {
            public $reportTitle = 'Laporan Transaksi';
            public function Footer(): void
            {
                $this->SetY(-12);
                $this->SetFont('Helvetica', 'I', 8);
                $this->SetTextColor(120, 128, 145);
                $this->Cell(0, 6, 'Best Copy Center - TEFA MPLB SMKN 1 Ciamis  |  ' . $this->reportTitle . '  |  Halaman ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
            }
        };
        $pdf->reportTitle = 'Laporan ' . format_tanggal_pendek($filters['start']) . ' - ' . format_tanggal_pendek($filters['end']);
        $pdf->AliasNbPages();
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->AddPage();

        // Header
        $pdf->SetFillColor(15, 42, 86);
        $pdf->Rect(0, 0, 297, 30, 'F');
        $logo = product_image_path('images/logo.png');
        if ($logo) {
            $pdf->Image($logo, 11, 5.5, 19, 19);
        }
        $pdf->SetXY(34, 6);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 17);
        $pdf->Cell(150, 8, $this->pdfText('BEST COPY CENTER'), 0, 1, 'L');
        $pdf->SetX(34);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->Cell(180, 6, $this->pdfText('TEFA MPLB - SMKN 1 CIAMIS'), 0, 1, 'L');
        $pdf->SetX(34);
        $pdf->SetFont('Helvetica', '', 8);
        $pdf->Cell(180, 5, $this->pdfText('Laporan & Rekap Transaksi'), 0, 1, 'L');

        $pdf->SetTextColor(18, 41, 91);
        $pdf->SetY(36);
        $pdf->SetFont('Helvetica', 'B', 13);
        $pdf->Cell(0, 7, $this->pdfText('REKAP LAPORAN TRANSAKSI'), 0, 1);

        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetTextColor(80, 88, 105);
        $periode = 'Periode: ' . format_tanggal_pendek($filters['start']) . ' s/d ' . format_tanggal_pendek($filters['end']);
        if ($filters['status'] !== '') {
            $periode .= '  |  Status: ' . status_label($filters['status']);
        }
        if ($filters['search'] !== '') {
            $periode .= '  |  Pencarian: ' . $filters['search'];
        }
        $pdf->Cell(0, 5, $this->pdfText($periode), 0, 1);
        $pdf->Ln(3);

        // Ringkasan
        $cards = [
            ['Total Transaksi', (string) $summary['total_transaksi'], [234, 240, 251], [18, 41, 91]],
            ['Total Pendapatan', format_rupiah($summary['total_pendapatan']), [226, 247, 236], [22, 122, 76]],
            ['Total Piutang', format_rupiah($summary['total_piutang']), [253, 235, 235], [150, 42, 42]],
        ];
        $x = 10;
        foreach ($cards as $card) {
            $pdf->SetFillColor($card[2][0], $card[2][1], $card[2][2]);
            $pdf->Rect($x, $pdf->GetY(), 88, 18, 'F');
            $pdf->SetXY($x + 4, $pdf->GetY() + 2.5);
            $pdf->SetFont('Helvetica', '', 8);
            $pdf->SetTextColor(85, 95, 115);
            $pdf->Cell(80, 4, $this->pdfText($card[0]), 0, 2);
            $pdf->SetX($x + 4);
            $pdf->SetFont('Helvetica', 'B', 12);
            $pdf->SetTextColor($card[3][0], $card[3][1], $card[3][2]);
            $pdf->Cell(80, 7, $this->pdfText($card[1]), 0, 0);
            $x += 93;
        }
        $pdf->SetY($pdf->GetY() + 24);

        // Header tabel
        $headers = [
            ['No', 9], ['No. Invoice', 40], ['Produk', 70], ['Kategori', 22],
            ['Waktu', 34], ['Item', 10], ['Total', 27], ['Status', 23], ['Metode', 19],
        ];
        $this->drawTableHeader($pdf, $headers);

        $pdf->SetFont('Helvetica', '', 7.5);
        $pdf->SetTextColor(45, 55, 72);
        $no = 0;
        $fill = false;
        foreach ($transactions as $transaction) {
            if ($pdf->GetY() > 184) {
                $pdf->AddPage();
                $pdf->SetY(16);
                $pdf->SetFont('Helvetica', 'B', 11);
                $pdf->SetTextColor(18, 41, 91);
                $pdf->Cell(0, 7, $this->pdfText('REKAP LAPORAN TRANSAKSI (lanjutan)'), 0, 1);
                $pdf->SetFont('Helvetica', '', 7.5);
                $pdf->SetTextColor(45, 55, 72);
                $this->drawTableHeader($pdf, $headers);
            }
            $no++;
            $row = [
                [$no, 'C'],
                [$transaction['invoice_number'], 'L'],
                [short_text($transaction['product_names'], 40), 'L'],
                [short_text($transaction['category_name'], 14), 'L'],
                [$transaction['waktu'], 'L'],
                [$transaction['item_count'], 'C'],
                [format_rupiah($transaction['total_amount']), 'R'],
                [status_label($transaction['status']), 'C'],
                [$transaction['payment_method'], 'C'],
            ];
            $pdf->SetFillColor($fill ? 247 : 255, $fill ? 249 : 255, $fill ? 253 : 255);
            foreach ($headers as $index => $header) {
                $pdf->Cell($header[1], 7, $this->pdfText((string) $row[$index][0]), 0, 0, $row[$index][1], true);
            }
            $pdf->Ln();
            $fill = !$fill;
        }

        if (empty($transactions)) {
            $pdf->SetFont('Helvetica', 'I', 9);
            $pdf->Cell(254, 10, $this->pdfText('Tidak ada transaksi pada periode/filter yang dipilih.'), 0, 1, 'C');
        }

        $pdf->Ln(3);
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->SetTextColor(18, 41, 91);
        $pdf->Cell(214, 8, $this->pdfText('TOTAL PENDAPATAN (TRANSAKSI SELESAI)'), 0, 0, 'R');
        $pdf->Cell(40, 8, $this->pdfText(format_rupiah($summary['total_pendapatan'])), 0, 1, 'R');

        $pdf->SetFont('Helvetica', '', 8);
        $pdf->SetTextColor(110, 118, 135);
        $pdf->Cell(0, 6, $this->pdfText('Dicetak pada ' . format_tanggal(date('Y-m-d H:i:s'), true) . ' oleh ' . Auth::user()['name']), 0, 1);

        $pdf->Output('D', $filename);
        exit;
    }

    public function exportExcel(): void
    {
        Auth::requireAdmin();
        $filters = $this->filters();
        $model = new Transaction();
        $transactions = $model->getList($filters, null, 20000);
        $summary = $model->getSummary($filters);
        $filename = 'Laporan-BestCopyCenter-' . str_replace('-', '', $filters['start']) . '-' . str_replace('-', '', $filters['end']) . '.xlsx';

        $rows = [
            [['value' => 'BEST COPY CENTER - TEFA MPLB SMKN 1 CIAMIS', 'style' => 1]],
            [['value' => 'Laporan & Rekap Transaksi', 'style' => 6]],
            [['value' => 'Periode: ' . format_tanggal_pendek($filters['start']) . ' s/d ' . format_tanggal_pendek($filters['end']), 'style' => 6]],
            [],
            [
                ['value' => 'Total Transaksi', 'style' => 5],
                ['value' => 'Total Pendapatan', 'style' => 5],
                ['value' => 'Total Piutang', 'style' => 5],
            ],
            [
                ['value' => $summary['total_transaksi'], 'style' => 4],
                ['value' => $summary['total_pendapatan'], 'style' => 3],
                ['value' => $summary['total_piutang'], 'style' => 3],
            ],
            [],
            [
                ['value' => 'No', 'style' => 2],
                ['value' => 'No. Invoice', 'style' => 2],
                ['value' => 'Produk', 'style' => 2],
                ['value' => 'Kategori', 'style' => 2],
                ['value' => 'Waktu', 'style' => 2],
                ['value' => 'Item', 'style' => 2],
                ['value' => 'Total', 'style' => 2],
                ['value' => 'Status', 'style' => 2],
                ['value' => 'Metode', 'style' => 2],
                ['value' => 'Kasir', 'style' => 2],
            ],
        ];

        $no = 0;
        foreach ($transactions as $transaction) {
            $no++;
            $rows[] = [
                ['value' => $no, 'style' => 7],
                ['value' => $transaction['invoice_number'], 'style' => 4],
                ['value' => $transaction['product_names'], 'style' => 4],
                ['value' => $transaction['category_name'], 'style' => 4],
                ['value' => $transaction['waktu'], 'style' => 4],
                ['value' => $transaction['item_count'], 'style' => 7],
                ['value' => $transaction['total_amount'], 'style' => 3],
                ['value' => status_label($transaction['status']), 'style' => 7],
                ['value' => $transaction['payment_method'], 'style' => 7],
                ['value' => $transaction['cashier_name'], 'style' => 4],
            ];
        }

        if ($no === 0) {
            $rows[] = [['value' => 'Tidak ada transaksi pada periode/filter yang dipilih.', 'style' => 4]];
        } else {
            $rows[] = [];
            $rows[] = [
                ['value' => 'TOTAL PENDAPATAN', 'style' => 5],
                ['value' => '', 'style' => 5],
                ['value' => '', 'style' => 5],
                ['value' => '', 'style' => 5],
                ['value' => '', 'style' => 5],
                ['value' => '', 'style' => 5],
                ['value' => $summary['total_pendapatan'], 'style' => 8],
                ['value' => '', 'style' => 5],
                ['value' => '', 'style' => 5],
                ['value' => '', 'style' => 5],
            ];
        }

        $rows[] = [];
        $rows[] = [['value' => 'Dicetak pada ' . format_tanggal(date('Y-m-d H:i:s'), true) . ' oleh ' . Auth::user()['name'], 'style' => 6]];

        require_once BASE_PATH . '/app/helpers/SimpleXlsx.php';
        SimpleXlsx::output($filename, $rows, [6, 24, 48, 18, 24, 8, 16, 14, 12, 20], 'Laporan', 8);
    }

    private function filters(): array
    {
        $start = input_string($_GET['start'] ?? '', 10);
        $end = input_string($_GET['end'] ?? '', 10);
        $status = input_string($_GET['status'] ?? '', 20);
        $search = input_string($_GET['search'] ?? '', 100);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
            $start = first_day_of_month();
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            $end = today_date();
        }
        if (strtotime($start) > strtotime($end)) {
            [$start, $end] = [$end, $start];
        }
        if (!in_array($status, ['selesai', 'piutang', 'dibatalkan'], true)) {
            $status = '';
        }

        return [
            'start'  => $start,
            'end'    => $end,
            'status' => $status,
            'search' => $search,
        ];
    }

    private function drawTableHeader(FPDF $pdf, array $headers): void
    {
        $pdf->SetFillColor(238, 242, 251);
        $pdf->SetTextColor(59, 73, 105);
        $pdf->SetFont('Helvetica', 'B', 7.5);
        foreach ($headers as $header) {
            $pdf->Cell($header[1], 8, $this->pdfText($header[0]), 0, 0, 'C', true);
        }
        $pdf->Ln();
        $pdf->SetDrawColor(220, 226, 238);
        $pdf->Line(10, $pdf->GetY(), 287, $pdf->GetY());
    }

    private function pdfText(string $text): string
    {
        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT', $text);
        return $converted !== false ? $converted : $text;
    }
}
