<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SimulationRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'zeolite_module_id',
        'run_name',
        'scenario',
        'status',
        'interval_seconds',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function zeoliteModule()
    {
        return $this->belongsTo(ZeoliteModule::class);
    }

    public function sensorReadings()
    {
        return $this->hasMany(SensorReading::class);
    }
}