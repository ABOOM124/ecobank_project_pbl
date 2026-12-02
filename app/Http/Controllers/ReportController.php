<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $month = (string) $request->query('month', '');
        $valid = preg_match('/^\d{4}-\d{2}$/', $month) === 1
            && Carbon::createFromFormat('!Y-m', $month)->format('Y-m') === $month;

        return redirect()->route('admin.transactions', [
            'month' => $valid ? $month : now()->format('Y-m'),
        ]);
    }

    public function transactions(Request $request): View
    {
        [$month, $start, $end] = $this->monthPeriod($request);

        $periodQuery = DB::table('transaksi')
            ->where('tanggal', '>=', $start)
            ->where('tanggal', '<', $end);

        $approvedDetails = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->where('transaksi.tanggal', '>=', $start)
            ->where('transaksi.tanggal', '<', $end)
            ->where('transaksi.status', 'approved');

        $search = trim((string) $request->query('q', ''));
        $allowedStages = ['all', 'requested', 'pickup_confirmed', 'weighing'];
        $stageFilter = (string) $request->query('stage', 'all');
        if (! in_array($stageFilter, $allowedStages, true)) {
            $stageFilter = 'all';
        }

        $allowedTypes = ['all', ...config('ecobank.kategori_sampah')];
        $typeFilter = (string) $request->query('type', 'all');
        if (! in_array($typeFilter, $allowedTypes, true)) {
            $typeFilter = 'all';
        }

        $allPending = Transaction::with(['details.wasteType', 'user'])
            ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->limit(200)
            ->get()
            ->map(fn (Transaction $transaction): array => TransactionController::present($transaction));

        $keyword = mb_strtolower($search, 'UTF-8');
        $pendingTransactions = $allPending->filter(function (array $transaksi) use ($keyword, $stageFilter, $typeFilter): bool {
            if ($keyword !== '') {
                $haystack = mb_strtolower(
                    "{$transaksi['name']} {$transaksi['id']} {$transaksi['waste']} {$transaksi['detail']}",
                    'UTF-8',
                );
                if (! str_contains($haystack, $keyword)) {
                    return false;
                }
            }

            if ($stageFilter !== 'all' && $transaksi['stage'] !== $stageFilter) {
                return false;
            }

            if ($typeFilter !== 'all' && ! in_array($typeFilter, $transaksi['wasteCategories'], true)) {
                return false;
            }

            return true;
        })->values();

        $recentTransactions = Transaction::with(['details.wasteType', 'user'])
            ->where('tanggal', '>=', $start)
            ->where('tanggal', '<', $end)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->limit(3)
            ->get()
            ->map(fn (Transaction $transaction): array => TransactionController::present($transaction));

        return view('admin.transactions', [
            'reportMonth' => $month,
            'monthSummary' => [
                'transactionCount' => (clone $periodQuery)->count(),
                'pendingCount' => (clone $periodQuery)
                    ->whereIn('status', ['pending', 'pickup_confirmed', 'weighing'])
                    ->count(),
                'approvedWeight' => (float) (clone $approvedDetails)->sum('detail_transaksi.berat_kg'),
                'approvedValue' => (int) (clone $approvedDetails)->sum('detail_transaksi.subtotal'),
            ],
            'pendingTransactions' => $pendingTransactions,
            'totalActivePendingCount' => $allPending->count(),
            'recentTransactions' => $recentTransactions,
            'hasAnyTransactions' => Transaction::exists(),
            'search' => $search,
            'stageFilter' => $stageFilter,
            'typeFilter' => $typeFilter,
        ]);
    }

    public function history(Request $request): View
    {
        [$month, $start, $end] = $this->monthPeriod($request);

        $transactions = Transaction::with(['details.wasteType'])
            ->where('tanggal', '>=', $start)
            ->where('tanggal', '<', $end)
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi')
            ->get()
            ->map(function (Transaction $transaction): object {
                $items = $transaction->details->map(fn ($detail): array => [
                    'id' => (int) $detail->id_detail,
                    'name' => $detail->wasteType?->nama_sampah ?? 'Jenis sampah dihapus',
                    'category' => $detail->wasteType?->kategori ?? '—',
                    'weight' => (float) $detail->berat_kg,
                    'value' => (int) $detail->subtotal,
                    'unitPrice' => (int) ($detail->harga_saat_transaksi ?: $detail->wasteType?->harga_per_kg ?? 0),
                ])->values();

                return (object) [
                    'transaction_code' => $transaction->kode_transaksi,
                    'customer_name' => $transaction->nama_pelanggan,
                    'status' => $transaction->status,
                    'process_stage' => $transaction->tahap_proses,
                    'created_at' => $transaction->tanggal,
                    'weight_kg' => (float) $transaction->details->sum('berat_kg'),
                    'total_value' => (int) $transaction->details->sum('subtotal'),
                    'items' => $items,
                ];
            });

        return view('admin.history', [
            'reportMonth' => $month,
            'transactions' => $transactions,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$month, $start, $end] = $this->monthPeriod($request);

        $query = DB::table('transaksi')
            ->join('detail_transaksi', 'detail_transaksi.id_transaksi', '=', 'transaksi.id_transaksi')
            ->leftJoin('jenis_sampah', 'jenis_sampah.id_sampah', '=', 'detail_transaksi.id_sampah')
            ->where('transaksi.tanggal', '>=', $start)
            ->where('transaksi.tanggal', '<', $end)
            ->select([
                'detail_transaksi.id_detail AS row_id',
                'transaksi.kode_transaksi',
                'transaksi.nama_pelanggan',
                'jenis_sampah.nama_sampah',
                'jenis_sampah.kategori',
                'detail_transaksi.berat_kg',
                'detail_transaksi.subtotal',
                'transaksi.status',
                'transaksi.tanggal',
            ])
            ->orderBy('transaksi.id_transaksi')
            ->orderBy('detail_transaksi.id_detail');

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'Kode transaksi',
                'Nama anggota',
                'Jenis sampah',
                'Kategori',
                'Berat (kg)',
                'Nilai (Rp)',
                'Status',
                'Tanggal',
            ]);

            $query->chunkById(500, function ($rows) use ($stream): void {
                foreach ($rows as $row) {
                    fputcsv($stream, [
                        $this->escapeCsv($row->kode_transaksi),
                        $this->escapeCsv($row->nama_pelanggan),
                        $this->escapeCsv($row->nama_sampah),
                        $this->escapeCsv($row->kategori),
                        $row->berat_kg,
                        $row->subtotal,
                        $this->escapeCsv($row->status),
                        $row->tanggal,
                    ]);
                }
            }, 'detail_transaksi.id_detail', 'row_id');

            fclose($stream);
        }, "laporan-ecobank-{$month}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function escapeCsv(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = ltrim($value, " \t\r\n\0\x0B\xEF\xBB\xBF");
        if (in_array($trimmed[0] ?? '', ['=', '+', '-', '@'], true) || str_starts_with($value, "\t") || str_starts_with($value, "\r")) {
            return "'".$value;
        }

        return $value;
    }

    private function monthPeriod(Request $request): array
    {
        $month = Validator::make(
            ['month' => $request->query('month', now()->format('Y-m'))],
            ['month' => ['required', 'date_format:Y-m']],
        )->validate()['month'];

        $start = Carbon::createFromFormat('!Y-m', $month);

        return [$month, $start, $start->copy()->addMonth()];
    }
}
