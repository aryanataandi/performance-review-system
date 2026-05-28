<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['competency_id', 'question', 'type', 'weight', 'is_active'])]
class Question extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPE_RATING = 'rating';

    public const TYPE_TEXT = 'text';

    public const TYPE_YES_NO = 'yes_no';

    public const TYPES = [
        self::TYPE_RATING,
        self::TYPE_TEXT,
        self::TYPE_YES_NO,
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(Competency::class);
    }
}
