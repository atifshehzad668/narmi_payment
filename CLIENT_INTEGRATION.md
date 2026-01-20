# Client Integration Guide - What You Need from Frontend

## 🔑 Authentication Setup

### Step 1: User Login/Registration
Your client needs to authenticate first and get a Sanctum token.

**Client sends:**
```json
POST /api/login
{
  "email": "user@example.com",
  "password": "password123"
}
```

**Server responds:**
```json
{
  "token": "1|abcdef123456...",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "user@example.com"
  }
}
```

**Client must store this token** and send it with every subsequent request in the header:
```
Authorization: Bearer 1|abcdef123456...
```

---

## 📡 Payment Endpoints - What Client Sends

### 1. Create Payment

**Endpoint:** `POST /api/payments`

**Client must send:**
```json
{
  "from_account_id": "acct_checking_001",     // Required - Source account ID
  "to_account_id": "acct_external_456",       // Optional - Destination account
  "amount": 500.00,                           // Required - Payment amount (number)
  "type": "ACH",                              // Required - "ACH", "WIRE", or "INTERNAL"
  "description": "Payment for services",      // Optional - Payment description
  "recipient_name": "John Doe"                // Optional - Recipient name
}
```

**Headers required:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Server responds:**
```json
{
  "success": true,
  "message": "Payment created successfully",
  "data": {
    "id": 1,
    "payment_id": "pay_ABC123",              // Narmi's ID
    "user_id": 1,
    "from_account_id": "acct_checking_001",
    "to_account_id": "acct_external_456",
    "amount": "500.00",
    "currency": "USD",
    "status": "PENDING",                      // CREATED, PENDING, PROCESSING, COMPLETED, FAILED, CANCELLED
    "type": "ACH",
    "description": "Payment for services",
    "recipient_name": "John Doe",
    "created_at": "2026-01-19T08:30:00.000000Z",
    "updated_at": "2026-01-19T08:30:00.000000Z"
  }
}
```

**JavaScript Example:**
```javascript
const createPayment = async (paymentData) => {
  const response = await fetch('http://127.0.0.1:8000/api/payments', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Authorization': `Bearer ${token}`
    },
    body: JSON.stringify({
      from_account_id: paymentData.fromAccount,
      to_account_id: paymentData.toAccount,
      amount: parseFloat(paymentData.amount),
      type: paymentData.type,  // 'ACH', 'WIRE', or 'INTERNAL'
      description: paymentData.description,
      recipient_name: paymentData.recipientName
    })
  });
  
  const result = await response.json();
  return result;
};
```

---

### 2. Get All Payments (List)

**Endpoint:** `GET /api/payments`

**Client can send (optional query parameters):**
- `?status=PENDING` - Filter by status
- `?type=ACH` - Filter by type
- `?page=2` - Pagination

**Example URLs:**
```
GET /api/payments                          // All payments
GET /api/payments?status=COMPLETED         // Only completed
GET /api/payments?status=PENDING&type=ACH  // Pending ACH only
```

**Headers required:**
```
Authorization: Bearer {token}
```

**Server responds:**
```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "payment_id": "pay_ABC123",
        "amount": "500.00",
        "status": "COMPLETED",
        "type": "ACH",
        "description": "Payment for services",
        "created_at": "2026-01-19T08:30:00Z"
      },
      {
        "id": 2,
        "payment_id": "pay_DEF456",
        "amount": "250.00",
        "status": "PENDING",
        "type": "WIRE",
        "created_at": "2026-01-19T09:00:00Z"
      }
    ],
    "per_page": 20,
    "total": 2
  }
}
```

**JavaScript Example:**
```javascript
const getPayments = async (filters = {}) => {
  const params = new URLSearchParams();
  if (filters.status) params.append('status', filters.status);
  if (filters.type) params.append('type', filters.type);
  
  const response = await fetch(`http://127.0.0.1:8000/api/payments?${params}`, {
    headers: {
      'Authorization': `Bearer ${token}`
    }
  });
  
  const result = await response.json();
  return result.data.data; // Array of payments
};
```

---

### 3. Get Single Payment

**Endpoint:** `GET /api/payments/{id}`

**Client sends:**
- Just the payment ID in the URL
- No body required

**Example:**
```
GET /api/payments/1
```

**Headers required:**
```
Authorization: Bearer {token}
```

**Server responds:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "payment_id": "pay_ABC123",
    "user_id": 1,
    "from_account_id": "acct_checking_001",
    "to_account_id": "acct_external_456",
    "amount": "500.00",
    "currency": "USD",
    "status": "COMPLETED",
    "type": "ACH",
    "description": "Payment for services",
    "recipient_name": "John Doe",
    "completed_at": "2026-01-19T10:00:00Z",
    "created_at": "2026-01-19T08:30:00Z",
    "updated_at": "2026-01-19T10:00:00Z"
  }
}
```

**JavaScript Example:**
```javascript
const getPayment = async (paymentId) => {
  const response = await fetch(`http://127.0.0.1:8000/api/payments/${paymentId}`, {
    headers: {
      'Authorization': `Bearer ${token}`
    }
  });
  
  const result = await response.json();
  return result.data;
};
```

---

### 4. Check Payment Status

**Endpoint:** `GET /api/payments/{id}/status`

**Client sends:**
- Payment ID in URL
- No body required

**Example:**
```
GET /api/payments/1/status
```

**Headers required:**
```
Authorization: Bearer {token}
```

**Server responds:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "payment_id": "pay_ABC123",
    "status": "COMPLETED",
    "amount": "500.00",
    "completed_at": "2026-01-19T10:00:00Z",
    "updated_at": "2026-01-19T10:00:00Z"
  }
}
```

**JavaScript Example:**
```javascript
const checkPaymentStatus = async (paymentId) => {
  const response = await fetch(`http://127.0.0.1:8000/api/payments/${paymentId}/status`, {
    headers: {
      'Authorization': `Bearer ${token}`
    }
  });
  
  const result = await response.json();
  return result.data.status; // "PENDING", "COMPLETED", etc.
};
```

---

### 5. Cancel Payment

**Endpoint:** `POST /api/payments/{id}/cancel`

**Client sends:**
- Payment ID in URL
- No body required

**Example:**
```
POST /api/payments/1/cancel
```

**Headers required:**
```
Authorization: Bearer {token}
```

**Server responds (success):**
```json
{
  "success": true,
  "message": "Payment cancelled successfully",
  "data": {
    "id": 1,
    "payment_id": "pay_ABC123",
    "status": "CANCELLED",
    "updated_at": "2026-01-19T09:15:00Z"
  }
}
```

**Server responds (error - already completed):**
```json
{
  "success": false,
  "message": "Only pending payments can be cancelled"
}
```

**JavaScript Example:**
```javascript
const cancelPayment = async (paymentId) => {
  const response = await fetch(`http://127.0.0.1:8000/api/payments/${paymentId}/cancel`, {
    method: 'POST',
    headers: {
      'Authorization': `Bearer ${token}`
    }
  });
  
  const result = await response.json();
  if (result.success) {
    alert('Payment cancelled!');
  } else {
    alert(result.message);
  }
};
```

---

## 🔄 Complete Flow Diagram

```
CLIENT                              LARAVEL API                         NARMI API
  │                                      │                                  │
  ├─1. POST /api/payments────────────────>│                                  │
  │   {from_account, amount, type}       │                                  │
  │                                      │                                  │
  │                                      ├─2. Save to DB (status: CREATED)  │
  │                                      │                                  │
  │                                      ├─3. POST /mock/narmi/payments────>│
  │                                      │   {amount, account, type}        │
  │                                      │                                  │
  │                                      │<─4. {payment_id, status:PENDING}─┤
  │                                      │                                  │
  │                                      ├─5. Update DB with payment_id     │
  │                                      │   (status: PENDING)              │
  │                                      │                                  │
  │<─6. Response: {id, payment_id,───────┤                                  │
  │     status: PENDING}                 │                                  │
  │                                      │                                  │
  │                                      │                                  │
  │   [User waits...]                    │                                  │
  │                                      │                                  │
  │                                      │<─7. Webhook: payment.completed───┤
  │                                      │   POST /api/webhook/narmi        │
  │                                      │   {payment_id, status:COMPLETED} │
  │                                      │                                  │
  │                                      ├─8. Update DB (status: COMPLETED) │
  │                                      │   Set completed_at timestamp     │
  │                                      │                                  │
  │                                      ├─9. Respond to webhook────────────>│
  │                                      │   {success: true}                │
  │                                      │                                  │
  ├─10. GET /api/payments/1/status───────>│                                  │
  │                                      │                                  │
  │                                      ├─11. Query DB                     │
  │                                      │                                  │
  │<─12. {status: COMPLETED}─────────────┤                                  │
  │                                      │                                  │
```

---

## 📋 Data Requirements Summary

### From Client to Create Payment:
```
✅ from_account_id (string, required)
✅ to_account_id (string, optional)
✅ amount (number, required, min: 0.01)
✅ type (string, required, values: "ACH", "WIRE", "INTERNAL")
✅ description (string, optional, max: 255 chars)
✅ recipient_name (string, optional, max: 255 chars)
✅ Authorization header with Bearer token
```

### From Client to Get Payments:
```
✅ Authorization header with Bearer token
Optional query parameters:
  - status (CREATED, PENDING, PROCESSING, COMPLETED, FAILED, CANCELLED)
  - type (ACH, WIRE, INTERNAL)
  - page (number)
```

### From Client to Cancel Payment:
```
✅ Payment ID (in URL)
✅ Authorization header with Bearer token
```

---

## 🎨 Frontend Form Example

```html
<!-- Payment Form -->
<form id="paymentForm">
  <select name="from_account_id" required>
    <option value="">Select Account</option>
    <option value="acct_checking_001">Checking Account (****1234)</option>
    <option value="acct_savings_002">Savings Account (****5678)</option>
  </select>

  <input type="text" name="to_account_id" placeholder="Recipient Account" />

  <input type="number" name="amount" step="0.01" min="0.01" placeholder="Amount" required />

  <select name="type" required>
    <option value="ACH">ACH Transfer</option>
    <option value="WIRE">Wire Transfer</option>
    <option value="INTERNAL">Internal Transfer</option>
  </select>

  <input type="text" name="description" placeholder="Description (optional)" maxlength="255" />

  <input type="text" name="recipient_name" placeholder="Recipient Name (optional)" maxlength="255" />

  <button type="submit">Create Payment</button>
</form>

<script>
document.getElementById('paymentForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  
  const formData = new FormData(e.target);
  const paymentData = {
    from_account_id: formData.get('from_account_id'),
    to_account_id: formData.get('to_account_id') || null,
    amount: parseFloat(formData.get('amount')),
    type: formData.get('type'),
    description: formData.get('description') || null,
    recipient_name: formData.get('recipient_name') || null
  };

  try {
    const response = await fetch('http://127.0.0.1:8000/api/payments', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${localStorage.getItem('auth_token')}`
      },
      body: JSON.stringify(paymentData)
    });

    const result = await response.json();
    
    if (result.success) {
      alert(`Payment created! ID: ${result.data.payment_id}, Status: ${result.data.status}`);
      // Redirect or update UI
    } else {
      alert(`Error: ${result.message}`);
    }
  } catch (error) {
    console.error('Error:', error);
    alert('Failed to create payment');
  }
});
</script>
```

---

## 🔴 Error Handling

### Validation Errors (422)
```json
{
  "message": "The amount field is required.",
  "errors": {
    "amount": [
      "The amount field is required."
    ],
    "type": [
      "The selected type is invalid."
    ]
  }
}
```

**Client should display:**
```javascript
if (response.status === 422) {
  const errors = await response.json();
  Object.keys(errors.errors).forEach(field => {
    console.error(`${field}: ${errors.errors[field][0]}`);
    // Display error next to form field
  });
}
```

### Authentication Errors (401)
```json
{
  "message": "Unauthenticated."
}
```

**Client should:**
```javascript
if (response.status === 401) {
  // Token expired or invalid
  localStorage.removeItem('auth_token');
  window.location.href = '/login';
}
```

### Not Found (404)
```json
{
  "message": "Payment not found"
}
```

---

## 📱 Complete React Example

```jsx
import React, { useState } from 'react';

const PaymentForm = () => {
  const [formData, setFormData] = useState({
    from_account_id: '',
    to_account_id: '',
    amount: '',
    type: 'ACH',
    description: '',
    recipient_name: ''
  });
  
  const [loading, setLoading] = useState(false);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setLoading(true);

    try {
      const response = await fetch('http://127.0.0.1:8000/api/payments', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${localStorage.getItem('auth_token')}`
        },
        body: JSON.stringify({
          ...formData,
          amount: parseFloat(formData.amount)
        })
      });

      const result = await response.json();

      if (result.success) {
        alert(`Payment created! Status: ${result.data.status}`);
        // Reset form or redirect
      } else {
        alert(`Error: ${result.message}`);
      }
    } catch (error) {
      console.error('Error:', error);
      alert('Failed to create payment');
    } finally {
      setLoading(false);
    }
  };

  return (
    <form onSubmit={handleSubmit}>
      <select 
        value={formData.from_account_id}
        onChange={(e) => setFormData({...formData, from_account_id: e.target.value})}
        required
      >
        <option value="">Select Account</option>
        <option value="acct_checking_001">Checking (****1234)</option>
        <option value="acct_savings_002">Savings (****5678)</option>
      </select>

      <input
        type="number"
        step="0.01"
        placeholder="Amount"
        value={formData.amount}
        onChange={(e) => setFormData({...formData, amount: e.target.value})}
        required
      />

      <select
        value={formData.type}
        onChange={(e) => setFormData({...formData, type: e.target.value})}
        required
      >
        <option value="ACH">ACH Transfer</option>
        <option value="WIRE">Wire Transfer</option>
        <option value="INTERNAL">Internal Transfer</option>
      </select>

      <button type="submit" disabled={loading}>
        {loading ? 'Processing...' : 'Create Payment'}
      </button>
    </form>
  );
};

export default PaymentForm;
```

---

## ✅ Checklist for Client Integration

- [ ] Get authentication token from login
- [ ] Store token in localStorage or secure storage
- [ ] Send token in Authorization header for all requests
- [ ] Collect required fields: `from_account_id`, `amount`, `type`
- [ ] Validate amount is positive number
- [ ] Validate type is one of: ACH, WIRE, INTERNAL
- [ ] Handle loading states while request is processing
- [ ] Handle success response and show payment ID
- [ ] Handle validation errors (422)
- [ ] Handle authentication errors (401)
- [ ] Implement payment status polling or webhooks for real-time updates

---

## 🎯 Summary

**Your client needs to send:**
1. **Authentication**: Bearer token in header
2. **Create Payment**: account ID, amount, type (ACH/WIRE/INTERNAL)
3. **Optional**: description, recipient name, destination account

**Your API returns:**
- Payment ID from Narmi
- Current status
- All payment details
- Error messages if validation fails

**Flow:**
1. Client creates payment → Server saves to DB → Server calls Narmi → Returns payment_id
2. Narmi processes → Sends webhook → Server updates DB
3. Client polls status → Gets updated status
