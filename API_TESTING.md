# API Testing Examples

## Quick Start Guide

### 1. Install and Start Server
```bash
cd c:\wamp64\www\google_wallet\app_goog_wallet
php artisan serve
```

Your API will be available at: `http://127.0.0.1:8000`

---

## Testing with cURL

### Create Test User (First Time Setup)
```bash
php artisan tinker
```
Then in tinker:
```php
$user = User::factory()->create(['email' => 'test@example.com', 'name' => 'Test User']);
$token = $user->createToken('test-token')->plainTextToken;
echo "Token: " . $token . "\n";
exit
```

Save the token for authentication!

---

## Mock Narmi API Tests (No Authentication Required)

### 1. Get All Accounts
```bash
curl http://127.0.0.1:8000/api/mock/narmi/accounts
```

**Expected Response:**
```json
[
  {
    "id": "acct_checking_001",
    "account_number": "****1234",
    "type": "checking",
    "balance": 10000.00,
    "currency": "USD"
  },
  {
    "id": "acct_savings_002",
    "account_number": "****5678",
    "type": "savings",
    "balance": 25000.00,
    "currency": "USD"
  }
]
```

### 2. Get Single Account
```bash
curl http://127.0.0.1:8000/api/mock/narmi/accounts/acct_checking_001
```

### 3. Create Mock Payment
```bash
curl -X POST http://127.0.0.1:8000/api/mock/narmi/payments \
  -H "Content-Type: application/json" \
  -d "{\"from_account_id\":\"acct_checking_001\",\"to_account_id\":\"acct_external_456\",\"amount\":500.00,\"type\":\"ACH\",\"description\":\"Test payment\"}"
```

**Expected Response:**
```json
{
  "payment_id": "pay_XXXXXX",
  "status": "PENDING",
  "amount": 500.00,
  "created_at": "2026-01-19T08:30:00Z"
}
```

### 4. Get Account Transactions
```bash
curl http://127.0.0.1:8000/api/mock/narmi/accounts/acct_checking_001/transactions
```

---

## Payment Management Tests (Authentication Required)

Replace `YOUR_TOKEN_HERE` with your actual Sanctum token.

### 1. Create Payment
```bash
curl -X POST http://127.0.0.1:8000/api/payments \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d "{\"from_account_id\":\"acct_checking_001\",\"to_account_id\":\"acct_external_456\",\"amount\":250.50,\"type\":\"ACH\",\"description\":\"Payment for services\",\"recipient_name\":\"John Doe\"}"
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Payment created successfully",
  "data": {
    "id": 1,
    "payment_id": "pay_XXXXX",
    "user_id": 1,
    "from_account_id": "acct_checking_001",
    "to_account_id": "acct_external_456",
    "amount": "250.50",
    "status": "PENDING",
    "type": "ACH",
    "description": "Payment for services",
    "recipient_name": "John Doe"
  }
}
```

### 2. Get All Payments
```bash
curl http://127.0.0.1:8000/api/payments \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### 3. Get Payments by Status
```bash
# Get only COMPLETED payments
curl "http://127.0.0.1:8000/api/payments?status=COMPLETED" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"

# Get only PENDING payments
curl "http://127.0.0.1:8000/api/payments?status=PENDING" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### 4. Get Single Payment
```bash
curl http://127.0.0.1:8000/api/payments/1 \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### 5. Check Payment Status
```bash
curl http://127.0.0.1:8000/api/payments/1/status \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### 6. Cancel Payment
```bash
curl -X POST http://127.0.0.1:8000/api/payments/1/cancel \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

**Expected Response:**
```json
{
  "success": true,
  "message": "Payment cancelled successfully",
  "data": {
    "id": 1,
    "status": "CANCELLED"
  }
}
```

---

## Webhook Testing

### Simulate Payment Completion
```bash
curl -X POST http://127.0.0.1:8000/api/webhook/narmi \
  -H "Content-Type: application/json" \
  -d "{\"event_type\":\"payment.completed\",\"payment_id\":\"pay_XXXXX\",\"status\":\"COMPLETED\",\"completed_at\":\"2026-01-19T10:00:00Z\"}"
```

### Simulate Payment Failure
```bash
curl -X POST http://127.0.0.1:8000/api/webhook/narmi \
  -H "Content-Type: application/json" \
  -d "{\"event_type\":\"payment.failed\",\"payment_id\":\"pay_XXXXX\",\"status\":\"FAILED\",\"failure_reason\":\"Insufficient funds\"}"
```

### Simulate Payment Processing
```bash
curl -X POST http://127.0.0.1:8000/api/webhook/narmi \
  -H "Content-Type: application/json" \
  -d "{\"event_type\":\"payment.processing\",\"payment_id\":\"pay_XXXXX\",\"status\":\"PROCESSING\"}"
```

---

## Complete Testing Workflow

### Step 1: Create a Test User and Get Token
```bash
php artisan tinker
```

```php
$user = User::factory()->create(['email' => 'demo@bank.com', 'name' => 'Demo User']);
$token = $user->createToken('demo-token')->plainTextToken;
echo $token;
exit
```

### Step 2: Check Available Accounts
```bash
curl http://127.0.0.1:8000/api/mock/narmi/accounts
```

### Step 3: Create a Payment
```bash
curl -X POST http://127.0.0.1:8000/api/payments \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d "{\"from_account_id\":\"acct_checking_001\",\"amount\":100.00,\"type\":\"ACH\",\"description\":\"Test payment\"}"
```

Note the `payment_id` from the response (e.g., `pay_ABC123`)

### Step 4: Check Payment Status
```bash
curl http://127.0.0.1:8000/api/payments/1/status \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Step 5: Simulate Webhook (Payment Completed)
```bash
curl -X POST http://127.0.0.1:8000/api/webhook/narmi \
  -H "Content-Type: application/json" \
  -d "{\"event_type\":\"payment.completed\",\"payment_id\":\"pay_ABC123\",\"status\":\"COMPLETED\"}"
```

### Step 6: Verify Status Updated
```bash
curl http://127.0.0.1:8000/api/payments/1 \
  -H "Authorization: Bearer YOUR_TOKEN"
```

You should see `status: "COMPLETED"`!

---

## PowerShell Examples (Windows)

If using PowerShell instead of bash:

### Create Payment
```powershell
$headers = @{
    "Content-Type" = "application/json"
    "Authorization" = "Bearer YOUR_TOKEN"
}

$body = @{
    from_account_id = "acct_checking_001"
    amount = 500.00
    type = "ACH"
    description = "Test payment"
} | ConvertTo-Json

Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/payments" -Method Post -Headers $headers -Body $body
```

### Get All Payments
```powershell
$headers = @{
    "Authorization" = "Bearer YOUR_TOKEN"
}

Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/payments" -Method Get -Headers $headers
```

---

## Postman Collection

Import the file `Mock_Narmi_API.postman_collection.json` into Postman:

1. Open Postman
2. Click **Import**
3. Select the `Mock_Narmi_API.postman_collection.json` file
4. Update the `auth_token` variable with your Sanctum token
5. Start testing!

---

## Common Response Codes

| Code | Meaning |
|------|---------|
| 200 | Success |
| 201 | Resource created |
| 400 | Bad request (e.g., can't cancel completed payment) |
| 401 | Unauthorized (missing/invalid token) |
| 404 | Resource not found |
| 422 | Validation error |
| 500 | Server error |

---

## Database Queries for Verification

Check payment status directly in database:

```bash
php artisan tinker
```

```php
// Get all payments
$payments = \App\Models\Payment::all();

// Get pending payments
$pending = \App\Models\Payment::pending()->get();

// Get completed payments
$completed = \App\Models\Payment::completed()->get();

// Get specific payment
$payment = \App\Models\Payment::find(1);
echo "Status: " . $payment->status;
```

---

## Tips for Testing

1. **Use JSON viewers**: Install a JSON viewer browser extension for better response readability
2. **Save tokens**: Keep your auth tokens in a text file for quick access
3. **Check logs**: Monitor `storage/logs/laravel.log` for errors
4. **Database check**: Use `php artisan tinker` to verify data directly
5. **Postman Tests**: Use the provided collection for organized testing

---

## Next Steps

✅ Test all endpoints
✅ Verify webhook handling
✅ Check payment state transitions
✅ Test error scenarios (invalid amounts, cancelled payments, etc.)
✅ Monitor database changes
