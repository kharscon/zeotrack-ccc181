<?php

namespace App\Http\Controllers;

use App\Models\ZeoliteModule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ZeoliteModuleController extends Controller
{
    public function index()
    {
        $modules = ZeoliteModule::withCount(['sensorReadings', 'simulationRuns'])->orderBy('module_code')->get();
        return view('modules.index', compact('modules'));
    }

    private function validated(Request $request, ?ZeoliteModule $module = null): array
    {
        $unique = Rule::unique('zeolite_modules', 'module_code');
        if ($module) { $unique->ignore($module->id); }
        return $request->validate([
            'module_code' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/', $unique],
            'zeolite_type' => ['required', Rule::in(['13X', '5A'])],
            'initial_mass_g' => ['required', 'numeric', 'gt:0', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    public function store(Request $request)
    {
        ZeoliteModule::create($this->validated($request) + ['status' => 'available']);
        return back()->with('success', 'Module registered.');
    }

    public function update(Request $request, ZeoliteModule $module)
    {
        $data = $this->validated($request, $module);
        return DB::transaction(function () use ($module, $data) {
            $module = ZeoliteModule::lockForUpdate()->findOrFail($module->id);
            if ($module->simulationRuns()->where('status', 'running')->exists()) {
                return back()->withErrors(['module' => 'Stop the active simulation before editing this module.']);
            }
            if ($module->simulationRuns()->exists() || $module->sensorReadings()->exists()) {
                // Preserve the identity and baseline of historical measurements.
                $module->update(['notes' => $data['notes'] ?? null]);
                return back()->with('success', 'Notes updated. Historical module identity and mass preserved.');
            }
            $module->update($data);
            return back()->with('success', 'Module updated.');
        });
    }

    public function destroy(ZeoliteModule $module)
    {
        return DB::transaction(function () use ($module) {
            $module = ZeoliteModule::lockForUpdate()->findOrFail($module->id);
            if ($module->simulationRuns()->exists() || $module->sensorReadings()->exists()) {
                return back()->withErrors(['module' => 'This module has historical records and cannot be deleted.']);
            }
            $module->delete();
            return back()->with('success', 'Unused module deleted.');
        });
    }
}
