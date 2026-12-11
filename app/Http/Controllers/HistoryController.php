<?php

namespace App\Http\Controllers;

use App\Models\SensorReading;
use App\Models\ZeoliteModule;
use App\Models\SimulationRun;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    private function filteredReadings(Request $request)
    {
        $request->validate([
            'module_id' => 'nullable|integer|exists:zeolite_modules,id',
            'run_id' => 'nullable|integer',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        $query = SensorReading::with([
            'zeoliteModule',
            'simulationRun'
        ])
        ->where('is_simulated', true)
        ->whereHas('simulationRun', function ($q) {
            $q->where('user_id', auth()->id());
        });

        if ($request->filled('module_id')) {
            $query->where(
                'zeolite_module_id',
                $request->module_id
            );
        }

        if ($request->filled('run_id')) {
            $query->where(
                'simulation_run_id',
                $request->run_id
            );
        }

        if ($request->filled('date_from')) {
            $query->whereDate(
                'recorded_at',
                '>=',
                $request->date_from
            );
        }

        if ($request->filled('date_to')) {
            $query->whereDate(
                'recorded_at',
                '<=',
                $request->date_to
            );
        }

        return $query;
    }

    public function index(Request $request)
    {
        $query = $this->filteredReadings($request);

        $totalReadings = (clone $query)->count();

        $averageEfficiency = (clone $query)
            ->avg('removal_efficiency');

        $readings = $query
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $modules = ZeoliteModule::orderBy('module_code')->get();

        $runs = SimulationRun::where('user_id', auth()->id())
            ->latest()
            ->get();

        return view('history.index', compact(
            'readings',
            'modules',
            'runs',
            'totalReadings',
            'averageEfficiency'
        ));
    }

    public function export(Request $request)
    {
        $query = $this->filteredReadings($request);

        $filename = 'sensor_readings_' .
            now()->format('Y-m-d_H-i-s') . '.csv';

        return response()->streamDownload(
            function () use ($query) {

                $file = fopen('php://output', 'w');

                fwrite($file, "\xEF\xBB\xBF");

                fputcsv($file, [
                    'ID',
                    'Recorded At',
                    'Module ID',
                    'Simulation Run ID',
                    'Inlet Raw CO2 (ppm)',
                    'Outlet Raw CO2 (ppm)',
                    'Inlet CO2 (ppm)',
                    'Outlet CO2 (ppm)',
                    'Inlet Temperature (C)',
                    'Outlet Temperature (C)',
                    'Inlet Humidity (%RH)',
                    'Outlet Humidity (%RH)',
                    'Inlet PM1.0 (ug/m3)',
                    'Outlet PM1.0 (ug/m3)',
                    'Inlet PM2.5 (ug/m3)',
                    'Outlet PM2.5 (ug/m3)',
                    'Inlet PM10 (ug/m3)',
                    'Outlet PM10 (ug/m3)',
                    'Mass (g)',
                    'Apparent Removal (%)',
                    'Data Source'
                ], ',', '"', '');

                foreach ($query->lazyById(500) as $reading) {

                    fputcsv($file, [
                        $reading->id,
                        $reading->recorded_at->format('Y-m-d H:i:s'),
                        $reading->zeolite_module_id,
                        $reading->simulation_run_id,
                        $reading->inlet_co2_raw,
                        $reading->outlet_co2_raw,
                        $reading->inlet_co2_ppm,
                        $reading->outlet_co2_ppm,
                        $reading->inlet_temperature_c,
                        $reading->outlet_temperature_c,
                        $reading->inlet_humidity_rh,
                        $reading->outlet_humidity_rh,
                        $reading->inlet_pm1_0,
                        $reading->outlet_pm1_0,
                        $reading->inlet_pm2_5,
                        $reading->outlet_pm2_5,
                        $reading->inlet_pm10,
                        $reading->outlet_pm10,
                        $reading->mass_g,
                        $reading->removal_efficiency,
                        'Simulation'
                    ], ',', '"', '');
                }

                fclose($file);
            },
            $filename,
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }
}
