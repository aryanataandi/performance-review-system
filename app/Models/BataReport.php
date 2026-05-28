<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'reporter_id',
    'reported_user_id',
    'category',
    'description',
    'week_start_date',
    'status',
    'admin_notes',
    'reviewed_by',
    'reviewed_at',
])]
class BataReport extends Model
{
    use HasFactory, SoftDeletes;

    public const CATEGORY_CONDUCT = 'conduct';

    public const CATEGORY_HARASSMENT = 'harassment';

    public const CATEGORY_FRAUD = 'fraud';

    public const CATEGORY_SAFETY = 'safety';

    public const CATEGORY_OTHER = 'other';

    public const CATEGORIES = [
        self::CATEGORY_CONDUCT,
        self::CATEGORY_HARASSMENT,
        self::CATEGORY_FRAUD,
        self::CATEGORY_SAFETY,
        self::CATEGORY_OTHER,
    ];

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_REVIEWING = 'reviewing';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_REVIEWING,
        self::STATUS_RESOLVED,
        self::STATUS_REJECTED,
    ];

    protected function casts(): array
    {
        return [
            'week_start_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
