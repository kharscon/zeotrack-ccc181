<?php

namespace App\Http\Controllers;

use App\Http\Requests\TelemetryRequest;
use App\Models\SensorReading;
use App\Models\CalibrationOffset;
use App\Models\SimulationRun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TelemetryController extends Controller
{
    public function store(TelemetryRequest $request)
    {
        $data = $request->validated();

        $reading = DB::transaction(function () use ($data, $request) {

            if ($data['is_simulated']) {
                $run = SimulationRun::where(
                    'id',
                    $data['simulation_run_id'] ?? null
                )
                    ->where('user_id', $request->user()->id)
                    ->where('zeolite_module_id', $data['zeolite_module_id'])
                    ->where('status', 'running')
                    ->lockForUpdate()
                    ->first();

                if (!$run) {
                    throw ValidationException::withMessages([
                        'simulation_run_id' => 'No valid active simulation run.'
                    ]);
                }
            } elseif (!empty($data['simulation_run_id'])) {
                throw ValidationException::withMessages([
                    'simulation_run_id' => 'Hardware readings cannot belong to a simulation.'
                ]);
            }

            $inletCalibration = CalibrationOffset::where(
                'sensor_name', 'SCD41'
            )->where('location', 'inlet')->first();

            $outletCalibration = CalibrationOffset::where(
                'sensor_name', 'SCD41'
            )->where('location', 'outlet')->first();

            $inlet = $inletCalibration
                ? $inletCalibration->calibrate($data['inlet_co2_raw'])
                : $data['inlet_co2_raw'];

            $outlet = $outletCalibration
                ? $outletCalibration->calibrate($data['outlet_co2_raw'])
                : $data['outlet_co2_raw'];

            $inlet = round($inlet, 2);
            $outlet = round($outlet, 2);

            if (
                $inlet <= 0 ||
                $outlet < 0 ||
                $inlet > 40000 ||
                $outlet > 40000
            ) {
                throw ValidationException::withMessages([
                    'co2' => 'Invalid calibrated CO2 concentration.'
                ]);
            }

            $efficiency = (($inlet - $outlet) / $inlet) * 100;

            $data['inlet_co2_ppm'] = $inlet;
            $data['outlet_co2_ppm'] = $outlet;
            $data['removal_efficiency'] = round($efficiency, 2);
            $data['recorded_at'] = now();

            return SensorReading::create($data);
        });

        return response()->json([
            'success' => true,
            'message' => 'Sensor reading stored successfully.',
            'data' => $reading
        ], 201);
    }

    public function getLatest(Request $request)
    {
        $reading = SensorReading::with('zeoliteModule')
            ->where('is_simulated', true)
            ->whereHas('simulationRun', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'success' => true,
            'data' => $reading
        ]);
    }

    public function getHistorical(Request $request)
    {
        $filters = $request->validate([
            'simulation_run_id' => 'nullable|integer',
            'limit' => 'nullable|integer|min:1|max:1000',
        ]);

        $query = SensorReading::with('zeoliteModule')
            ->where('is_simulated', true)
            ->whereHas('simulationRun', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            });

        if (!empty($filters['simulation_run_id'])) {
            $query->where(
                'simulation_run_id',
                $filters['simulation_run_id']
            );
        }

        $readings = $query
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->limit($filters['limit'] ?? 100)
            ->get()
            ->reverse()
            ->values();

        return response()->json([
            'success' => true,
            'data' => $readings
        ]);
    }
}