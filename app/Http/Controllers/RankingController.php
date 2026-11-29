<?php

namespace App\Http\Controllers;

use App\Services\MonthlyRankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller halaman dan API Peringkat Kontributor & Material Bulanan.
 */
class RankingController extends Controller
{
    /**
     * Menampilkan halaman peringkat bulanan untuk admin (/admin/peringkat).
     */
    public function __invoke(MonthlyRankingService $monthlyRanking): View
    {
        return view('ranking', [
            ...$monthlyRanking->build(),
            'isUserView' => false,
        ]);
    }

    /**
     * Menampilkan halaman peringkat bulanan untuk anggota (/peringkat) beserta posisi dirinya.
     */
    public function user(Request $request, MonthlyRankingService $monthlyRanking): View
    {
        return view('ranking', [
            ...$monthlyRanking->build($request->user()->id_pengguna),
            'isUserView' => true,
        ]);
    }

    /**
     * Mengembalikan data peringkat bulanan dalam format JSON (GET /api/rankings).
     */
    public function data(Request $request, MonthlyRankingService $monthlyRanking): JsonResponse
    {
        return response()->json([
            'data' => $monthlyRanking->build($request->user()->id_pengguna),
        ]);
    }
}
