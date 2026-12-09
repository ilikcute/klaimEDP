<?php

namespace App\Models;

use App\Enums\VehicleType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'vehicle_type',
        'plate_number',
        'assigned_user_id',
        'initial_odometer_km',
        'is_active',
    ];

    protected $casts = [
        'vehicle_type' => VehicleType::class,
        'is_active' => 'boolean',
        'assigned_user_id' => 'integer',
        'initial_odometer_km' => 'float',
    ];

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /** Active vehicles a user may claim BBM for: own vehicles only, ADMIN sees all. Pool vehicles stay hidden. */
    public function scopeUsableBy(Builder $query, User $user): Builder
    {
        $query->where('is_active', true);

        return $user->hasRole('ADMIN') ? $query : $query->where('assigned_user_id', $user->id);
    }
}
