<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'review_period_id',
    'reviewer_id',
    'reviewee_id',
    'relation',
    'status',
    'notes',
    'assigned_by',
])]
class ReviewAssignment extends Model
{
    use HasFactory, SoftDeletes;

    public const RELATION_SELF = 'self';

    public const RELATION_MANAGER = 'manager';

    public const RELATION_PEER = 'peer';

    public const RELATION_SUBORDINATE = 'subordinate';

    public const RELATION_OTHER = 'other';

    public const RELATIONS = [
        self::RELATION_SELF,
        self::RELATION_MANAGER,
        self::RELATION_PEER,
        self::RELATION_SUBORDINATE,
        self::RELATION_OTHER,
    ];

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_ACTIVE,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    public function reviewPeriod(): BelongsTo
    {
        return $this->belongsTo(ReviewPeriod::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewee_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function responses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReviewResponse::class);
    }
}

