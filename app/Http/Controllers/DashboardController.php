<?php

namespace App\Http\Controllers;

use App\Services\NarmiService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    protected $narmiService;

    public function __construct(NarmiService $narmiService)
    {
        $this->narmiService = $narmiService;
    }

    /**
     * Display the dashboard
     */
    public function index()
    {
        // Fetch accounts from Narmi
        $accountsResponse = $this->narmiService->getAccounts();
        $accounts = $accountsResponse['success'] ? $accountsResponse['data'] : [];

        // Calculate total balance
        $totalBalance = collect($accounts)->sum('balance');
        $availableBalance = collect($accounts)->sum('available_balance');

        // Fetch recent transactions (from first account if available)
        $recentTransactions = [];
        if (!empty($accounts)) {
            $firstAccountId = $accounts[0]['id'];
            $transactionsResponse = $this->narmiService->getTransactions($firstAccountId);
            
            if ($transactionsResponse['success']) {
                $recentTransactions = array_slice(
                    $transactionsResponse['data']['data'] ?? [],
                    0,
                    5
                );
            }
        }

        // Get user's payment statistics
        $pendingPayments = \App\Models\Payment::forUser(auth()->id())
            ->pending()
            ->count();

        $completedPayments = \App\Models\Payment::forUser(auth()->id())
            ->completed()
            ->count();

        return view('dashboard', compact(
            'accounts',
            'totalBalance',
            'availableBalance',
            'recentTransactions',
            'pendingPayments',
            'completedPayments'
        ));
    }
}
