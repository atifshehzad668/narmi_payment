<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Payment routes (protected by auth)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::post('/payments', [PaymentController::class, 'store']);
    Route::get('/payments/{id}', [PaymentController::class, 'show']);
    Route::get('/payments/{id}/status', [PaymentController::class, 'status']);
    Route::post('/payments/{id}/cancel', [PaymentController::class, 'cancel']);
});

// ============================================
// MOCK NARMI API (Remove when using real Narmi)
// ============================================
Route::prefix('mock/narmi')->group(function () {
    
    /**
     * Get all accounts
     * Endpoint: GET /api/mock/narmi/accounts
     */
    Route::get('/accounts', function (Request $request) {
        return response()->json([
            [
                'id' => 'acct_checking_001',
                'account_number' => '****1234',
                'routing_number' => '021000021',
                'type' => 'checking',
                'balance' => 10000.00,
                'available_balance' => 9500.00,
                'currency' => 'USD',
                'status' => 'active',
                'created_at' => now()->subMonths(6)->toIso8601String(),
            ],
            [
                'id' => 'acct_savings_002',
                'account_number' => '****5678',
                'routing_number' => '021000021',
                'type' => 'savings',
                'balance' => 25000.00,
                'available_balance' => 25000.00,
                'currency' => 'USD',
                'status' => 'active',
                'created_at' => now()->subYears(1)->toIso8601String(),
            ],
        ]);
    });

    /**
     * Get single account
     * Endpoint: GET /api/mock/narmi/accounts/{id}
     */
    Route::get('/accounts/{id}', function ($id) {
        return response()->json([
            'id' => $id,
            'account_number' => '****1234',
            'routing_number' => '021000021',
            'type' => 'checking',
            'balance' => 10000.00,
            'available_balance' => 9500.00,
            'currency' => 'USD',
            'status' => 'active',
            'created_at' => now()->subMonths(6)->toIso8601String(),
        ]);
    });

    /**
     * Create payment
     * Endpoint: POST /api/mock/narmi/payments
     */
    Route::post('/payments', function (Request $request) {
        $paymentId = 'pay_' . strtoupper(uniqid());
        
        return response()->json([
            'payment_id' => $paymentId,
            'from_account_id' => $request->from_account_id,
            'to_account_id' => $request->to_account_id,
            'amount' => $request->amount,
            'type' => $request->type ?? 'ACH',
            'status' => 'PENDING',
            'description' => $request->description,
            'reference_id' => $request->reference_id,
            'created_at' => now()->toIso8601String(),
            'estimated_completion' => now()->addBusinessDays(3)->toIso8601String(),
        ], 201);
    });

    /**
     * Get payment status
     * Endpoint: GET /api/mock/narmi/payments/{id}
     */
    Route::get('/payments/{id}', function ($id) {
        // Simulate different statuses
        $statuses = ['PENDING', 'PROCESSING', 'COMPLETED'];
        $status = $statuses[array_rand($statuses)];
        
        return response()->json([
            'payment_id' => $id,
            'status' => $status,
            'amount' => 500.00,
            'type' => 'ACH',
            'created_at' => now()->subHours(2)->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
            'completed_at' => $status === 'COMPLETED' ? now()->toIso8601String() : null,
        ]);
    });

    /**
     * Cancel payment
     * Endpoint: POST /api/mock/narmi/payments/{id}/cancel
     */
    Route::post('/payments/{id}/cancel', function ($id) {
        return response()->json([
            'payment_id' => $id,
            'status' => 'CANCELLED',
            'cancelled_at' => now()->toIso8601String(),
            'message' => 'Payment cancelled successfully',
        ]);
    });

    /**
     * Get account transactions
     * Endpoint: GET /api/mock/narmi/accounts/{id}/transactions
     */
    Route::get('/accounts/{id}/transactions', function ($id, Request $request) {
        $transactions = [];
        
        for ($i = 0; $i < 10; $i++) {
            $transactions[] = [
                'id' => 'txn_' . strtoupper(uniqid()),
                'account_id' => $id,
                'type' => ['debit', 'credit'][rand(0, 1)],
                'amount' => rand(10, 500),
                'description' => 'Sample Transaction ' . ($i + 1),
                'status' => 'COMPLETED',
                'created_at' => now()->subDays(rand(1, 30))->toIso8601String(),
            ];
        }
        
        return response()->json([
            'data' => $transactions,
            'pagination' => [
                'total' => 50,
                'per_page' => 10,
                'current_page' => 1,
            ]
        ]);
    });
});

// ============================================
// NARMI WEBHOOK HANDLER
// ============================================

/**
 * Handle webhook from Narmi
 * Endpoint: POST /api/webhook/narmi
 */
Route::post('/webhook/narmi', function (Request $request) {
    // Verify webhook signature (in production)
    // $signature = $request->header('X-Narmi-Signature');
    // $narmiService = app(\App\Services\NarmiService::class);
    // if (!$narmiService->verifyWebhookSignature($request->getContent(), $signature)) {
    //     return response()->json(['error' => 'Invalid signature'], 401);
    // }

    $eventType = $request->input('event_type');
    $paymentId = $request->input('payment_id');
    $status = $request->input('status');

    // Find the payment by Narmi payment_id
    $payment = \App\Models\Payment::where('payment_id', $paymentId)->first();

    if (!$payment) {
        \Log::warning("Webhook received for unknown payment: {$paymentId}");
        return response()->json(['error' => 'Payment not found'], 404);
    }

    // Update payment status based on webhook event
    switch ($eventType) {
        case 'payment.pending':
            $payment->markAsPending();
            break;
        
        case 'payment.processing':
            $payment->markAsProcessing();
            break;
        
        case 'payment.completed':
            $payment->markAsCompleted();
            break;
        
        case 'payment.failed':
            $payment->markAsFailed($request->input('failure_reason'));
            break;
        
        case 'payment.cancelled':
            $payment->markAsCancelled();
            break;
        
        default:
            \Log::info("Unknown webhook event type: {$eventType}");
    }

    // Update metadata
    $payment->update([
        'meta' => array_merge($payment->meta ?? [], $request->all())
    ]);

    return response()->json(['success' => true, 'message' => 'Webhook processed']);
});
