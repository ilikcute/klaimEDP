<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpbuLocation extends Model
{
    protected $fillable = [
        'code',
        'name',
        'wilayah',
        'address',
        'latitude',
        'longitude',
        'radius_meters',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'radius_meters' => 'integer',
        'is_active' => 'boolean',
    ];
}
