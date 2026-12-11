<?php

namespace App\Http\Controllers;

use App\Models\SimulationRun;
use App\Models\ZeoliteModule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SimulationController extends Controller
{
    public function start(Request $request)
    {
        $data = $request->validate([
            'zeolite_module_id' => 'required|exists:zeolite_modules,id',
            'scenario' => 'required|in:normal,high_co2,breakthrough',
        ]);

        $run = DB::transaction(function () use ($request, $data) {

            $request->user()
                ->newQuery()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            SimulationRun::where('user_id', $request->user()->id)
                ->where('status', 'running')
                ->update([
                    'status' => 'stopped',
                    'ended_at' => now(),
                ]);

            return SimulationRun::create([
                'user_id' => $request->user()->id,
                'zeolite_module_id' => $data['zeolite_module_id'],
                'run_name' => 'Simulation ' . now()->format('Y-m-d H:i:s'),
                'scenario' => $data['scenario'],
                'status' => 'running',
                'interval_seconds' => 5,
                'started_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Simulation started.',
            'data' => $run->load('zeoliteModule'),
        ], 201);
    }

    public function stop(Request $request)
    {
        $data = $request->validate([
            'simulation_run_id' => 'required|integer',
        ]);

        $run = SimulationRun::where(
            'id',
            $data['simulation_run_id']
        )
            ->where('user_id', $request->user()->id)
            ->where('status', 'running')
            ->firstOrFail();

        $run->update([
            'status' => 'stopped',
            'ended_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Simulation stopped.',
            'data' => $run,
        ]);
    }

    public function status(Request $request)
    {
        $run = SimulationRun::with('zeoliteModule')
            ->where('user_id', $request->user()->id)
            ->where('status', 'running')
            ->latest('id')
            ->first();

        return response()->json([
            'success' => true,
            'running' => $run !== null,
            'data' => $run,
        ]);
    }

    public function modules()
    {
        return response()->json([
            'success' => true,
            'data' => ZeoliteModule::orderBy('module_code')->get(),
        ]);
    }
}