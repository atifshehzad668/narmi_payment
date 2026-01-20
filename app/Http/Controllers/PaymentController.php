<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\NarmiService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    protected $narmiService;

    public function __construct(NarmiService $narmiService)
    {
        $this->narmiService = $narmiService;
    }

    /**
     * Get all payments for authenticated user
     */
    public function index(Request $request)
    {
        $query = Payment::forUser(auth()->id());

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by type if provided
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $payments = $query->latest()->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $payments
        ]);
    }

    /**
     * Get a single payment by ID
     */
    public function show($id)
    {
        $payment = Payment::forUser(auth()->id())->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $payment
        ]);
    }

    /**
     * Create a new payment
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
                'message' => 'Payment created successfully',
                'data' => $payment->fresh()
            ], 201);
        } else {
            $payment->markAsFailed($narmiResponse['error']);

            return response()->json([
                'success' => false,
                'message' => 'Payment creation failed',
                'error' => $narmiResponse['error'],
                'data' => $payment->fresh()
            ], 422);
        }
    }

    /**
     * Get payment status from Narmi
     */
    public function status($id)
    {
        $payment = Payment::forUser(auth()->id())->findOrFail($id);

        if (!$payment->payment_id) {
            return response()->json([
                'success' => false,
                'message' => 'Payment not yet submitted to Narmi'
            ], 400);
        }

        $narmiResponse = $this->narmiService->getPaymentStatus($payment->payment_id);

        if ($narmiResponse['success']) {
            $narmiData = $narmiResponse['data'];
            
            // Update local status
            $payment->update([
                'status' => $narmiData['status'],
                'meta' => array_merge($payment->meta ?? [], $narmiData),
            ]);

            // Mark as completed if status changed
            if ($narmiData['status'] === 'COMPLETED' && !$payment->completed_at) {
                $payment->markAsCompleted();
            }

            return response()->json([
                'success' => true,
                'data' => $payment->fresh()
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch payment status',
            'error' => $narmiResponse['error']
        ], 500);
    }

    /**
     * Cancel a payment
     */
    public function cancel($id)
    {
        $payment = Payment::forUser(auth()->id())->findOrFail($id);

        // Can only cancel pending payments
        if (!$payment->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending payments can be cancelled'
            ], 400);
        }

        if ($payment->payment_id) {
            $narmiResponse = $this->narmiService->cancelPayment($payment->payment_id);

            if ($narmiResponse['success']) {
                $payment->markAsCancelled();

                return response()->json([
                    'success' => true,
                    'message' => 'Payment cancelled successfully',
                    'data' => $payment->fresh()
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel payment',
                'error' => $narmiResponse['error']
            ], 500);
        } else {
            // If not yet sent to Narmi, just mark as cancelled locally
            $payment->markAsCancelled();

            return response()->json([
                'success' => true,
                'message' => 'Payment cancelled successfully',
                'data' => $payment->fresh()
            ]);
        }
    }
}
