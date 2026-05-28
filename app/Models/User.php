<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'username', 'position_id', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function reviewAssignmentsGiven(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class, 'reviewer_id');
    }

    public function reviewAssignmentsReceived(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class, 'reviewee_id');
    }

    public function reviewAssignmentsCreated(): HasMany
    {
        return $this->hasMany(ReviewAssignment::class, 'assigned_by');
    }

    public function cendolsGiven(): HasMany
    {
        return $this->hasMany(Cendol::class, 'giver_id');
    }

    public function cendolsReceived(): HasMany
    {
        return $this->hasMany(Cendol::class, 'receiver_id');
    }

    public function bataReportsSubmitted(): HasMany
    {
        return $this->hasMany(BataReport::class, 'reporter_id');
    }

    public function bataReportsReceived(): HasMany
    {
        return $this->hasMany(BataReport::class, 'reported_user_id');
    }

    public function weeklyLimit(): HasOne
    {
        return $this->hasOne(UserWeeklyLimit::class);
    }
}
