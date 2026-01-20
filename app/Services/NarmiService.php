<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NarmiService
{
    protected $http;
    protected $baseUrl;
    protected $apiToken;

    public function __construct()
    {
        $this->baseUrl = config('services.narmi.base_url');
        $this->apiToken = config('services.narmi.api_token');

        $this->http = Http::baseUrl($this->baseUrl)
            ->acceptJson()
            ->timeout(30);

        // Add authentication if token exists (for real Narmi)
        if (!empty($this->apiToken)) {
            $this->http = $this->http->withToken($this->apiToken);
        }
    }

    /**
     * Get all accounts for a user
     */
    public function getAccounts(?string $userId = null)
    {
        try {
            $query = $userId ? ['user_id' => $userId] : [];
            $response = $this->http->get('/accounts', $query);
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            Log::warning('Narmi API - getAccounts failure', [
                'status' => $response->status(),
                'response' => $response->json()
            ]);

            return [
                'success' => false,
                'error' => $response->json('message', 'Failed to fetch accounts from Narmi')
            ];
        } catch (\Exception $e) {
            Log::error('Narmi API Error - getAccounts: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Narmi service unavailable: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get a single account by ID
     */
    public function getAccount(string $accountId)
    {
        try {
            $response = $this->http->get("/accounts/{$accountId}");
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => $response->json('message', 'Account not found on Narmi')
            ];
        } catch (\Exception $e) {
            Log::error('Narmi API Error - getAccount: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Service unavailable'
            ];
        }
    }

    /**
     * Create a payment (ACH transfer)
     */
    public function createPayment(array $data)
    {
        try {
            $response = $this->http->post('/payments', $data);
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            Log::error('Narmi API - createPayment failure', [
                'status' => $response->status(),
                'response' => $response->json(),
                'request' => $data
            ]);

            return [
                'success' => false,
                'error' => $response->json('message', 'Payment creation failed on Narmi')
            ];
        } catch (\Exception $e) {
            Log::error('Narmi API Error - createPayment: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Internal Narmi service error'
            ];
        }
    }

    /**
     * Get payment status
     */
    public function getPaymentStatus(string $paymentId)
    {
        try {
            $response = $this->http->get("/payments/{$paymentId}");
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => $response->json('message', 'Payment not found on Narmi')
            ];
        } catch (\Exception $e) {
            Log::error('Narmi API Error - getPaymentStatus: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Service unavailable'
            ];
        }
    }

    /**
     * Cancel a payment (if still in PENDING status)
     */
    public function cancelPayment(string $paymentId)
    {
        try {
            $response = $this->http->post("/payments/{$paymentId}/cancel");
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => $response->json('message', 'Payment cancellation failed on Narmi')
            ];
        } catch (\Exception $e) {
            Log::error('Narmi API Error - cancelPayment: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Service unavailable'
            ];
        }
    }

    /**
     * Get transaction history
     */
    public function getTransactions(string $accountId, array $filters = [])
    {
        try {
            $response = $this->http->get("/accounts/{$accountId}/transactions", $filters);
            
            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => $response->json('message', 'Failed to fetch transactions from Narmi')
            ];
        } catch (\Exception $e) {
            Log::error('Narmi API Error - getTransactions: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Service unavailable'
            ];
        }
    }

    /**
     * Verify webhook signature
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $expectedSignature = hash_hmac(
            'sha256',
            $payload,
            config('services.narmi.webhook_secret')
        );

        return hash_equals($expectedSignature, $signature);
    }
}
