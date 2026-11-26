<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class MonthlyRankingService
{
    public function build(?int $userId = null): array
    {
        $periodStart = now()->startOfMonth();
        $periodEnd = $periodStart->copy()->addMonth();
        $activeStatuses = ['pending', 'pickup_confirmed', 'weighing'];
        $eligibleTransactions = static function () use ($periodStart, $periodEnd, $activeStatuses) {
            return DB::table('Transaksi as transactions')
                ->join('user as users', 'users.ID_User', '=', 'transactions.ID_User')
                ->join('Detail_Transaksi as details', 'details.ID_Transaksi', '=', 'transactions.ID_Transaksi')
                ->where('users.Role', 'user')
                ->whereIn('transactions.status', [...$activeStatuses, 'approved'])
                ->where('transactions.Tanggal', '>=', $periodStart)
                ->where('transactions.Tanggal', '<', $periodEnd);
        };

        $rankings = $eligibleTransactions()
            ->select(
                'users.ID_User AS id',
                'users.Nama AS name',
                DB::raw('SUM(details.Berat_Kg) AS weight_kg'),
                DB::raw("SUM(CASE WHEN transactions.status <> 'approved' THEN details.Berat_Kg ELSE 0 END) AS pending_weight_kg"),
            )
            ->groupBy('users.ID_User', 'users.Nama')
            ->orderByDesc('weight_kg')
            ->orderBy('users.Nama')
            ->limit(100)
            ->get()
            ->values()
            ->map(function (object $entry, int $index): array {
                $name = trim($entry->name) ?: 'Kontributor';
                $weight = (float) $entry->weight_kg;
                $pendingWeight = (float) $entry->pending_weight_kg;

                return [
                    'id' => (int) $entry->id,
                    'rank' => $index + 1,
                    'name' => $name,
                    'initials' => mb_strtoupper(mb_substr($name, 0, 1)),
                    'weight' => $weight,
                    'weight_label' => $this->formatWeight($weight),
                    'has_pending' => $pendingWeight > 0,
                    'pending_weight' => $pendingWeight,
                    'pending_weight_label' => $this->formatWeight($pendingWeight),
                ];
            });

        $wasteRankings = $eligibleTransactions()
            ->join('Sampah as waste_types', 'waste_types.ID_Sampah', '=', 'details.ID_Sampah')
            ->select('waste_types.Jenis_Sampah AS name', DB::raw('SUM(details.Berat_Kg) AS weight_kg'))
            ->groupBy('waste_types.Jenis_Sampah')
            ->orderByDesc('weight_kg')
            ->orderBy('waste_types.Jenis_Sampah')
            ->limit(4)
            ->get()
            ->map(function (object $entry): array {
                $weight = (float) $entry->weight_kg;

                return [
                    'name' => $entry->name,
                    'weight' => $weight,
                    'weight_label' => $this->formatWeight($weight),
                ];
            });

        $totalContributors = $eligibleTransactions()->distinct()->count('users.ID_User');
        $totalWeight = (float) $eligibleTransactions()->sum('details.Berat_Kg');
        $materialCount = $eligibleTransactions()->distinct()->count('details.ID_Sampah');
        $highestWeight = (float) ($rankings->first()['weight'] ?? 0);
        $currentUserWeight = $userId === null
            ? 0.0
            : (float) $eligibleTransactions()->where('transactions.ID_User', $userId)->sum('details.Berat_Kg');
        $currentUserPendingWeight = $userId === null
            ? 0.0
            : (float) $eligibleTransactions()
                ->where('transactions.ID_User', $userId)
                ->whereIn('transactions.status', $activeStatuses)
                ->sum('details.Berat_Kg');
        $currentUserRanking = $rankings->firstWhere('id', $userId);

        return [
            'rankings' => $rankings,
            'topRankings' => $rankings->keyBy('rank'),
            'totalContributors' => $totalContributors,
            'totalWeightLabel' => $this->formatWeight($totalWeight),
            'highestWeightLabel' => $this->formatWeight($highestWeight),
            'materialCount' => $materialCount,
            'wasteRankings' => $wasteRankings,
            'currentUser' => [
                'hasContribution' => $currentUserWeight > 0,
                'rank' => $currentUserRanking['rank'] ?? null,
                'weight' => $currentUserWeight,
                'weight_label' => $this->formatWeight($currentUserWeight),
                'hasPending' => $currentUserPendingWeight > 0,
                'pendingWeightLabel' => $this->formatWeight($currentUserPendingWeight),
            ],
        ];
    }

    private function formatWeight(float $weight): string
    {
        return rtrim(rtrim(number_format($weight, 2, ',', '.'), '0'), ',');
    }
}
