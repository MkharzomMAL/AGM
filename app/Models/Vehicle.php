<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Vehicle extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'type',
        'license_plate',
        'brand',
        'model',
        'year',
        'color',
        'vehicle_image',
    ];

    /**
     * The attributes that should be cast to native types.
     */
    protected $casts = [
        'year' => 'integer',
    ];

    /**
     * One vehicle belongs to one driver profile.
     */
    public function driverProfile()
    {
        return $this->hasOne(DriverProfile::class, 'vehicle_id');
    }
}
