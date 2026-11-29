<?php

namespace App\Http\Controllers;

use App\Services\MonthlyRankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RankingController extends Controller
{
    public function __invoke(MonthlyRankingService $monthlyRanking): View
    {
        return view('ranking', [
            ...$monthlyRanking->build(),
            'isUserView' => false,
        ]);
    }

    public function user(Request $request, MonthlyRankingService $monthlyRanking): View
    {
        return view('ranking', [
            ...$monthlyRanking->build($request->user()->id_pengguna),
            'isUserView' => true,
        ]);
    }

    public function data(Request $request, MonthlyRankingService $monthlyRanking): JsonResponse
    {
        return response()->json([
            'data' => $monthlyRanking->build($request->user()->id_pengguna),
        ]);
    }
}
