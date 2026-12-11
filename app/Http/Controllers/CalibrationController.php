<?php

namespace App\Http\Controllers;

use App\Models\CalibrationOffset;
use App\Models\SimulationRun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CalibrationController extends Controller
{
    public function index()
    {
        $offsets = CalibrationOffset::where('sensor_name', 'SCD41')->get()->keyBy('location');
        return view('calibration.index', compact('offsets'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'inlet_slope' => 'required|numeric|min:0.000001|max:10',
            'outlet_slope' => 'required|numeric|min:0.000001|max:10',
            'inlet_intercept' => 'required|numeric|between:-10000,10000',
            'outlet_intercept' => 'required|numeric|between:-10000,10000',
        ]);
        DB::transaction(function () use ($data) {
            if (SimulationRun::where('status', 'running')->exists()) {
                throw ValidationException::withMessages(['calibration' => 'Stop all active simulations before changing calibration.']);
            }
            foreach (['inlet', 'outlet'] as $location) {
                CalibrationOffset::updateOrCreate(
                    ['sensor_name' => 'SCD41', 'location' => $location],
                    ['slope' => $data[$location.'_slope'], 'intercept' => $data[$location.'_intercept'], 'calibrated_at' => null]
                );
            }
        });
        return redirect()->route('calibration.index')->with('success', 'Simulation coefficients saved. Existing readings are unchanged.');
    }
}
