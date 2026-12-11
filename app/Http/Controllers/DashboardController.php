<?php

namespace App\Http\Controllers;

use App\Models\SensorReading;
use App\Models\SimulationRun;
use App\Models\ZeoliteModule;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $modules = ZeoliteModule::orderBy('module_code')->get();

        $readings = SensorReading::where('is_simulated', true)
            ->whereHas('simulationRun', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            });

        $latest = (clone $readings)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        $totalReadings = (clone $readings)->count();

        $averageEfficiency = (clone $readings)
            ->avg('removal_efficiency') ?? 0;

        $activeRun = SimulationRun::with('zeoliteModule')
            ->where('user_id', $request->user()->id)
            ->where('status', 'running')
            ->latest('id')
            ->first();

        return view('dashboard', compact(
            'modules',
            'latest',
            'totalReadings',
            'averageEfficiency',
            'activeRun'
        ));
    }
}