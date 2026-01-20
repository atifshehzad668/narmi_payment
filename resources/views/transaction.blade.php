<x-narmi-layout>
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Proceed with Transaction</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item active">New Transaction</li>
            </ol>
        </nav>
    </div>

    <div class="row">
        <!-- Transaction Form -->
        <div class="col-lg-7 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 px-4">
                    <h5 class="fw-bold mb-0 text-primary"><i class="fas fa-paper-plane me-2"></i> Initiate Transfer</h5>
                    <p class="text-muted small mt-1">Fill out the details below to proceed with your Narmi transaction.</p>
                </div>
                <div class="card-body p-4">
                    <form id="narmiTransactionForm">
                        @csrf
                        <div class="row g-3">
                            <!-- From Account -->
                            <div class="col-md-12">
                                <label for="from_account_id" class="form-label fw-semibold">Source Account</label>
                                <select id="from_account_id" name="from_account_id" class="form-select" required>
                                    <option value="" disabled selected>Select the account to pay from</option>
                                    @foreach($accounts as $account)
                                        <option value="{{ $account['id'] }}">
                                            {{ ucfirst($account['type']) }} ({{ $account['account_number'] }}) - Balance: ${{ number_format($account['available_balance'], 2) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- To Account -->
                            <div class="col-md-12">
                                <label for="to_account_id" class="form-label fw-semibold">Destination Account (Optional)</label>
                                <select id="to_account_id" name="to_account_id" class="form-select">
                                    <option value="" selected>External or Saved Recipient</option>
                                    @foreach($accounts as $account)
                                        <option value="{{ $account['id'] }}">
                                            My {{ ucfirst($account['type']) }} ({{ $account['account_number'] }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Amount -->
                            <div class="col-md-6">
                                <label for="amount" class="form-label fw-semibold">Amount (USD)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">$</span>
                                    <input type="number" id="amount" name="amount" step="0.01" min="0.01" class="form-control" placeholder="0.00" required>
                                </div>
                            </div>

                            <!-- Type -->
                            <div class="col-md-6">
                                <label for="type" class="form-label fw-semibold">Transfer Type</label>
                                <select id="type" name="type" class="form-select" required>
                                    <option value="ACH" selected>ACH (Standard)</option>
                                    <option value="WIRE">Wire Transfer (Instant)</option>
                                    <option value="INTERNAL">Internal Transfer</option>
                                </select>
                            </div>

                            <!-- Recipient Name -->
                            <div class="col-md-12">
                                <label for="recipient_name" class="form-label fw-semibold">Recipient Name</label>
                                <input type="text" id="recipient_name" name="recipient_name" class="form-control" placeholder="Who are you sending to?">
                            </div>

                            <!-- Description -->
                            <div class="col-md-12">
                                <label for="description" class="form-label fw-semibold">Memo / Description</label>
                                <textarea id="description" name="description" rows="2" class="form-control" placeholder="What is this payment for?"></textarea>
                            </div>

                            <!-- Submit Button -->
                            <div class="col-md-12 mt-4">
                                <button type="submit" id="submitBtn" class="btn btn-narmi w-100 py-3">
                                    <span id="btnText">Proceed with Transaction</span>
                                    <span id="btnLoader" class="d-none">
                                        <span class="spinner-border spinner-border-sm me-2" role="status"></span> Processing...
                                    </span>
                                </button>
                                <p class="text-center text-muted small mt-2">
                                    <i class="fas fa-shield-alt me-1"></i> Securely processed by Narmi Banking Services
                                </p>
                            </div>
                        </div>
                    </form>

                    <!-- Feedback Area -->
                    <div id="responseAlert" class="mt-4 d-none">
                        <div class="alert alert-dismissible fade show" role="alert">
                            <i id="alertIcon" class="me-2 h5 mb-0 align-middle"></i>
                            <span id="alertMessage"></span>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Info -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm border-start border-4 border-warning mb-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3"><i class="fas fa-info-circle me-2 text-warning"></i> Quick Instructions</h6>
                    <ul class="small text-muted mb-0 ps-3">
                        <li class="mb-2">Enter the exact <strong>amount</strong> you wish to transfer.</li>
                        <li class="mb-2">Select the <strong>source account</strong> from your Narmi dashboard.</li>
                        <li class="mb-2">Choose the transfer <strong>type</strong> (ACH usually takes 1-3 days).</li>
                        <li>Verify the recipient name before clicking "Proceed".</li>
                    </ul>
                </div>
            </div>

            <!-- Recent Activity Table (Embedded in sidebar for better UX) -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 px-4">
                    <h6 class="fw-bold mb-0">Transaction History</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="bg-light">
                                <tr class="small text-uppercase">
                                    <th class="ps-3 py-2">ID</th>
                                    <th class="py-2">Amount</th>
                                    <th class="pe-3 py-2">Status</th>
                                </tr>
                            </thead>
                            <tbody id="historyTableBody">
                                @forelse($transactions as $transaction)
                                    <tr class="small">
                                        <td class="ps-3 fw-bold text-muted">{{ substr($transaction->payment_id ?? 'N/A', 0, 10) }}...</td>
                                        <td class="fw-bold">${{ number_format($transaction->amount, 2) }}</td>
                                        <td class="pe-3">
                                            <span class="badge badge-{{ strtolower($transaction->status) }} py-1 px-2 border-0">
                                                {{ $transaction->status }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">No transactions yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.getElementById('narmiTransactionForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnLoader = document.getElementById('btnLoader');
            const responseAlert = document.getElementById('responseAlert');
            const alertDiv = responseAlert.querySelector('.alert');
            const alertIcon = document.getElementById('alertIcon');
            const alertMessage = document.getElementById('alertMessage');
            
            // UI State: Loading
            submitBtn.disabled = true;
            btnText.classList.add('d-none');
            btnLoader.classList.remove('d-none');
            responseAlert.classList.add('d-none');
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());
            
            try {
                const response = await fetch('{{ route("transactions.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Success UI
                    alertDiv.className = 'alert alert-success alert-dismissible fade show';
                    alertIcon.className = 'fas fa-check-circle me-2 h5 mb-0 align-middle';
                    alertMessage.textContent = 'Transaction Successful! ID: ' + result.data.payment_id;
                    
                    // Reset form
                    this.reset();
                    
                    // Add to table
                    const tbody = document.getElementById('historyTableBody');
                    const emptyRow = tbody.querySelector('tr td[colspan="3"]');
                    if (emptyRow) emptyRow.closest('tr').remove();
                    
                    const row = document.createElement('tr');
                    row.className = 'small fw-bold bg-light';
                    row.innerHTML = `
                        <td class="ps-3 fw-bold text-muted">${result.data.payment_id.substring(0, 10)}...</td>
                        <td class="fw-bold">$${parseFloat(result.data.amount).toFixed(2)}</td>
                        <td class="pe-3"><span class="badge badge-${result.data.status.toLowerCase()} py-1 px-2 border-0">${result.data.status}</span></td>
                    `;
                    tbody.prepend(row);
                } else {
                    // Error UI
                    alertDiv.className = 'alert alert-danger alert-dismissible fade show';
                    alertIcon.className = 'fas fa-exclamation-triangle me-2 h5 mb-0 align-middle';
                    alertMessage.textContent = result.message || 'Transaction could not be completed.';
                }
            } catch (error) {
                console.error('Error:', error);
                alertDiv.className = 'alert alert-danger alert-dismissible fade show';
                alertIcon.className = 'fas fa-bolt me-2 h5 mb-0 align-middle';
                alertMessage.textContent = 'A system error occurred. Please verify your connection.';
            } finally {
                // UI State: Reset
                submitBtn.disabled = false;
                btnText.classList.remove('d-none');
                btnLoader.classList.add('d-none');
                responseAlert.classList.remove('d-none');
                
                // Scroll to alert
                responseAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    </script>
    @endpush
</x-narmi-layout>
