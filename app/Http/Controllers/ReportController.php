<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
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
        $monthValidator = Validator::make(
            ['month' => $request->query('month')],
            ['month' => ['required', 'date_format:Y-m']],
        );
        $month = $monthValidator->passes()
            ? $monthValidator->validated()['month']
            : now()->format('Y-m');

        return redirect()->route('admin.transactions', ['month' => $month]);
    }

    public function transactions(Request $request): View
    {
        [$month, $periodStart, $periodEnd] = $this->period($request);
        $transactions = $this->transactionsForPeriod($periodStart, $periodEnd);

        return view('transaksi', [
            'reportMonth' => $month,
            'monthSummary' => [
                'transactionCount' => (clone $transactions)->count(),
                'pendingCount' => (clone $transactions)
                    ->whereIn('transactions.status', ['pending', 'pickup_confirmed', 'weighing'])
                    ->count(),
                'approvedWeight' => (float) (clone $transactions)
                    ->where('transactions.status', 'approved')->sum('details.Berat_Kg'),
                'approvedValue' => (int) (clone $transactions)
                    ->where('transactions.status', 'approved')->sum('details.Subtotal'),
            ],
        ]);
    }

    public function history(Request $request): View
    {
        [$month, $periodStart, $periodEnd] = $this->period($request);
        $transactions = $this->transactionsForPeriod($periodStart, $periodEnd)
            ->select([
                'transactions.ID_Transaksi AS id',
                'transactions.transaction_code',
                'transactions.request_group_code',
                'transactions.customer_name',
                'details.ID_Sampah AS waste_type_id',
                'waste_types.Jenis_Sampah AS waste_name',
                'waste_types.category AS waste_category',
                'waste_types.Harga_Per_Kg AS current_unit_price',
                'details.Berat_Kg AS weight_kg',
                'details.Subtotal AS total_value',
                'details.Harga_Saat_Transaksi AS unit_price',
                'transactions.status',
                'transactions.process_stage',
                'transactions.Tanggal AS created_at',
            ])
            ->orderByDesc('transactions.Tanggal')
            ->orderByDesc('transactions.ID_Transaksi')
            ->get()
            ->groupBy(fn (object $transaction): string => $transaction->request_group_code
                ?: $transaction->transaction_code)
            ->map(function ($items, string $groupId): object {
                $first = $items->first();
                $wasteItems = $items->map(fn (object $item): array => [
                    'id' => (int) $item->id,
                    'name' => $item->waste_name ?? 'Jenis sampah dihapus',
                    'category' => $item->waste_category ?? '—',
                    'weight' => (float) $item->weight_kg,
                    'value' => (int) $item->total_value,
                    'unitPrice' => (int) ($item->unit_price ?? $item->current_unit_price ?? 0),
                ])->values();

                return (object) [
                    'transaction_code' => $items->count() > 1
                        ? $groupId
                        : $first->transaction_code,
                    'customer_name' => $first->customer_name,
                    'status' => $first->status,
                    'process_stage' => $first->process_stage,
                    'created_at' => $first->created_at,
                    'weight_kg' => (float) $items->sum('weight_kg'),
                    'total_value' => (int) $items->sum('total_value'),
                    'items' => $wasteItems,
                ];
            })
            ->values();

        return view('admin_riwayat', [
            'reportMonth' => $month,
            'transactions' => $transactions,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$month, $periodStart, $periodEnd] = $this->period($request);
        $transactions = $this->transactionsForPeriod($periodStart, $periodEnd)
            ->select([
                'transactions.ID_Transaksi AS transaction_id',
                'transactions.transaction_code',
                'transactions.customer_name',
                'waste_types.Jenis_Sampah AS waste_name',
                'waste_types.category AS waste_category',
                'details.Berat_Kg AS weight_kg',
                'details.Subtotal AS total_value',
                'transactions.status',
                'transactions.Tanggal AS created_at',
            ])
            ->orderBy('transactions.ID_Transaksi');

        return response()->streamDownload(function () use ($transactions): void {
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

            $transactions->chunkById(500, function ($rows) use ($stream): void {
                foreach ($rows as $transaction) {
                    fputcsv($stream, [
                        $this->safeCsvText($transaction->transaction_code),
                        $this->safeCsvText($transaction->customer_name),
                        $this->safeCsvText($transaction->waste_name),
                        $this->safeCsvText($transaction->waste_category),
                        $transaction->weight_kg,
                        $transaction->total_value,
                        $this->safeCsvText($transaction->status),
                        $transaction->created_at,
                    ]);
                }
            }, 'transactions.ID_Transaksi', 'transaction_id');

            fclose($stream);
        }, "laporan-ecobank-{$month}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function safeCsvText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $startsWithFormula = preg_match('/^[\p{Z}\x00-\x20\x{FEFF}]*[=+\-@]/u', $value);
        if ($startsWithFormula !== 0 || str_starts_with($value, "\t") || str_starts_with($value, "\r")) {
            return "'".$value;
        }

        return $value;
    }

    private function period(Request $request): array
    {
        $month = $request->query('month', now()->format('Y-m'));
        $validatedMonth = Validator::make(
            ['month' => $month],
            ['month' => ['required', 'date_format:Y-m']],
        )->validate()['month'];
        $periodStart = Carbon::createFromFormat('!Y-m', $validatedMonth);

        return [
            $validatedMonth,
            $periodStart,
            $periodStart->copy()->addMonth(),
        ];
    }

    private function transactionsForPeriod(Carbon $periodStart, Carbon $periodEnd): Builder
    {
        return DB::table('Transaksi as transactions')
            ->join('Detail_Transaksi as details', 'details.ID_Transaksi', '=', 'transactions.ID_Transaksi')
            ->leftJoin('Sampah as waste_types', 'waste_types.ID_Sampah', '=', 'details.ID_Sampah')
            ->where('transactions.Tanggal', '>=', $periodStart)
            ->where('transactions.Tanggal', '<', $periodEnd);
    }
}
