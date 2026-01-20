<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\NarmiService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    protected $narmiService;

    public function __construct(NarmiService $narmiService)
    {
        $this->narmiService = $narmiService;
    }

    /**
     * Display the transaction page
     */
    public function index()
    {
        // Fetch accounts for dropdown selection
        $accountsResponse = $this->narmiService->getAccounts();
        $accounts = $accountsResponse['success'] ? $accountsResponse['data'] : [];

        // Fetch user's recent transactions
        $transactions = Payment::forUser(auth()->id())
            ->latest()
            ->take(10)
            ->get();

        return view('transaction', compact('accounts', 'transactions'));
    }

    /**
     * Create a new transaction (will be called via AJAX)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'from_account_id' => 'required|string',
            'to_account_id' => 'nullable|string',
            'amount' => 'required|numeric|min:0.01',
            'type' => 'required|in:ACH,WIRE,INTERNAL',
            'description' => 'nullable|string|max:255',
            'recipient_name' => 'nullable|string|max:255',
        ]);

        // Create local payment record
        $payment = Payment::create([
            'user_id' => auth()->id(),
            'from_account_id' => $validated['from_account_id'],
            'to_account_id' => $validated['to_account_id'] ?? null,
            'amount' => $validated['amount'],
            'type' => $validated['type'],
            'description' => $validated['description'] ?? null,
            'recipient_name' => $validated['recipient_name'] ?? null,
            'status' => 'CREATED',
        ]);

        // Send to Narmi API
        $narmiResponse = $this->narmiService->createPayment([
            'from_account_id' => $payment->from_account_id,
            'to_account_id' => $payment->to_account_id,
            'amount' => $payment->amount,
            'type' => $payment->type,
            'description' => $payment->description,
            'reference_id' => $payment->id,
        ]);

        if ($narmiResponse['success']) {
            $narmiData = $narmiResponse['data'];
            
            $payment->update([
                'payment_id' => $narmiData['payment_id'],
                'status' => $narmiData['status'] ?? 'PENDING',
                'meta' => $narmiData,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Transaction created successfully',
                'data' => $payment->fresh()
            ]);
        } else {
            $payment->markAsFailed($narmiResponse['error']);

            return response()->json([
                'success' => false,
                'message' => 'Transaction creation failed',
                'error' => $narmiResponse['error'],
            ], 422);
        }
    }

    /**
     * Get transaction status (for polling)
     */
    public function show($id)
    {
        $payment = Payment::forUser(auth()->id())->findOrFail($id);
        
        return response()->json([
            'success' => true,
            'data' => $payment
        ]);
    }
}
