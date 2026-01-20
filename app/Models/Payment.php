<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'payment_id',
        'user_id',
        'from_account_id',
        'to_account_id',
        'amount',
        'currency',
        'status',
        'type',
        'description',
        'recipient_name',
        'meta',
        'completed_at',
        'failed_at',
        'failure_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'meta' => 'array',
        'completed_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    // Relationship with User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Status check methods
    public function isPending()
    {
        return in_array($this->status, ['CREATED', 'PENDING', 'PROCESSING']);
    }

    public function isCompleted()
    {
        return $this->status === 'COMPLETED';
    }

    public function isFailed()
    {
        return $this->status === 'FAILED';
    }

    public function isCancelled()
    {
        return $this->status === 'CANCELLED';
    }

    // State transition methods
    public function markAsPending()
    {
        $this->update(['status' => 'PENDING']);
    }

    public function markAsProcessing()
    {
        $this->update(['status' => 'PROCESSING']);
    }

    public function markAsCompleted()
    {
        $this->update([
            'status' => 'COMPLETED',
            'completed_at' => now(),
        ]);
    }

    public function markAsFailed($reason = null)
    {
        $this->update([
            'status' => 'FAILED',
            'failed_at' => now(),
            'failure_reason' => $reason,
        ]);
    }

    public function markAsCancelled()
    {
        $this->update([
            'status' => 'CANCELLED',
        ]);
    }

    // Scopes for querying
    public function scopePending($query)
    {
        return $query->whereIn('status', ['CREATED', 'PENDING', 'PROCESSING']);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'COMPLETED');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'FAILED');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }
}
