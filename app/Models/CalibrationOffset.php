<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CalibrationOffset extends Model
{
    use HasFactory;

    protected $fillable = [
        'sensor_name',
        'location',
        'slope',
        'intercept',
        'calibrated_at',
    ];

    protected $casts = [
        'slope' => 'float',
        'intercept' => 'float',
        'calibrated_at' => 'datetime',
    ];

    public function calibrate(float $rawValue): float
    {
        return ($this->slope * $rawValue) + $this->intercept;
    }
}