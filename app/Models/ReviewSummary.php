<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewSummary extends Model
{
    protected $fillable = [
        'review_period_id',
        'reviewee_id',
        'self_score',
        'manager_score',
        'peer_score',
        'subordinate_score',
        'final_score',
        'weight_breakdown',
        'status',
    ];

    protected $casts = [
        'self_score' => 'decimal:2',
        'manager_score' => 'decimal:2',
        'peer_score' => 'decimal:2',
        'subordinate_score' => 'decimal:2',
        'final_score' => 'decimal:2',
        'weight_breakdown' => 'array',
    ];

    public function reviewPeriod(): BelongsTo
    {
        return $this->belongsTo(ReviewPeriod::class);
    }

    public function reviewee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewee_id');
    }
}
