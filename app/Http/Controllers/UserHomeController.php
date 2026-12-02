<?php

namespace App\Http\Controllers;

use App\Services\AvailableBalanceService;
use App\Services\MonthlyRankingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserHomeController extends Controller
{
    public function __invoke(
        Request $request,
        AvailableBalanceService $balanceService,
        MonthlyRankingService $monthlyRanking,
    ): View {
        $user = $request->user();
        $rankingData = $monthlyRanking->build((int) $user->id_pengguna);

        return view('user.home', [
            'balance' => $balanceService->forUser((int) $user->id_pengguna),
            'topContributors' => $rankingData['rankings']->take(3)->values(),
            'topRankings' => $rankingData['topRankings'],
            'wasteRankings' => $rankingData['wasteRankings'],
            'currentUser' => $rankingData['currentUser'],
        ]);
    }
}
