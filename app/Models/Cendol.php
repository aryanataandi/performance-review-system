<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['giver_id', 'receiver_id', 'category', 'message', 'week_start_date'])]
class Cendol extends Model
{
    use HasFactory, SoftDeletes;

    public const CATEGORY_TEAMWORK = 'teamwork';

    public const CATEGORY_HELPFUL = 'helpful';

    public const CATEGORY_INNOVATION = 'innovation';

    public const CATEGORY_OWNERSHIP = 'ownership';

    public const CATEGORY_CUSTOMER_FOCUS = 'customer_focus';

    public const CATEGORIES = [
        self::CATEGORY_TEAMWORK,
        self::CATEGORY_HELPFUL,
        self::CATEGORY_INNOVATION,
        self::CATEGORY_OWNERSHIP,
        self::CATEGORY_CUSTOMER_FOCUS,
    ];

    protected function casts(): array
    {
        return [
            'week_start_date' => 'date',
        ];
    }

    public function giver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'giver_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }
}
