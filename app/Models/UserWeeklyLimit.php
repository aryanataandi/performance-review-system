<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'cendol_limit_per_week', 'bata_limit_per_week', 'is_active', 'notes'])]
class UserWeeklyLimit extends Model
{
    use HasFactory, SoftDeletes;

    public const DEFAULT_CENDOL_LIMIT = 5;

    public const DEFAULT_BATA_LIMIT = 2;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
