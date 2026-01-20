<x-narmi-layout>
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Banking Dashboard</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <a href="{{ route('transactions.index') }}" class="btn btn-sm btn-narmi">
                <i class="fas fa-plus me-1"></i> New Transaction
            </a>
        </div>
    </div>

    <!-- Account Balances -->
    <div class="row g-4 mb-4">
        @foreach($accounts as $account)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-subtitle text-muted text-uppercase fw-bold">{{ $account['type'] }} account</h6>
                            <i class="fas fa-wallet text-primary h4 mb-0"></i>
                        </div>
                        <h2 class="card-title mb-1 font-monospace fw-bold">
                            ${{ number_format($account['balance'], 2) }}
                        </h2>
                        <p class="text-secondary small mb-3">
                            Available: <span class="fw-bold text-success">${{ number_format($account['available_balance'], 2) }}</span>
                        </p>
                        <div class="d-flex align-items-center">
                            <div class="bg-light rounded px-2 py-1 small">
                                <span class="text-muted">No:</span> {{ $account['account_number'] }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="col-md-6 col-lg-4">
            <div class="card h-100 border-0 shadow-sm bg-light">
                <div class="card-body p-4 d-flex flex-column justify-content-center align-items-center">
                    <p class="text-muted mb-2">Total Combined Balance</p>
                    <h3 class="fw-bold text-dark">${{ number_format($totalBalance, 2) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Statistics -->
        <div class="col-lg-4 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-4 px-4">
                    <h5 class="fw-bold">Payment Overview</h5>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                        <span>Pending Transfers</span>
                        <span class="badge rounded-pill bg-warning text-dark">{{ $pendingPayments }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                        <span>Completed Transfers</span>
                        <span class="badge rounded-pill bg-success">{{ $completedPayments }}</span>
                    </div>
                    <div class="mt-4">
                        <p class="text-muted small">Your financial activity is summarized here. For full history, visit the transactions page.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="col-lg-8 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold m-0">Recent Activity</h5>
                    <a href="{{ route('transactions.index') }}" class="btn btn-sm btn-link text-decoration-none p-0">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Description</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th class="pe-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentTransactions as $transaction)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold">{{ $transaction['description'] }}</div>
                                            <div class="small text-muted">{{ strtoupper($transaction['type']) }}</div>
                                        </td>
                                        <td class="small">{{ \Carbon\Carbon::parse($transaction['created_at'])->format('M d, Y') }}</td>
                                        <td class="fw-bold {{ $transaction['type'] === 'credit' ? 'text-success' : 'text-danger' }}">
                                            {{ $transaction['type'] === 'credit' ? '+' : '-' }}${{ number_format($transaction['amount'], 2) }}
                                        </td>
                                        <td class="pe-4">
                                            <span class="badge rounded-pill badge-{{ strtolower($transaction['status']) }}">
                                                {{ $transaction['status'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">No recent activity detected.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-narmi-layout>
