<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Zeolite Module Management</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#e8f1f5;color:#103952;font:15px system-ui,sans-serif}main{max-width:1400px;margin:auto;padding:28px}header,.actions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}header{justify-content:space-between;margin-bottom:20px}h1{margin:0;font-size:28px}p{line-height:1.5}.panel{background:white;border:1px solid #d5e2eb;border-radius:10px;overflow:hidden;margin-bottom:18px;box-shadow:0 3px 10px #1039520a}h2{background:#103952;color:white;font-size:16px;margin:0;padding:13px 18px}.content{padding:18px}.fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;align-items:end}label{display:block;font-weight:600;font-size:13px;margin-bottom:5px}input,select,textarea{width:100%;padding:9px;border:1px solid #d5e2eb;border-radius:5px;background:white;color:inherit;font:inherit}textarea{min-height:65px}button,.btn{display:inline-block;border:0;border-radius:5px;background:#103952;color:white;padding:10px 14px;text-decoration:none;font:inherit;cursor:pointer}.danger{background:#991b1b}button:disabled{opacity:.5;cursor:not-allowed}.notice{padding:12px;border-radius:6px;background:#dcfce7;margin-bottom:14px}.error{background:#fee2e2;color:#991b1b}.module{border-bottom:1px solid #d5e2eb;padding:18px}.module:last-child{border-bottom:0}.module h3{margin:0 0 8px}.muted{color:#526b7a;font-size:13px}.actions{margin-top:12px}details{margin-top:12px}summary{cursor:pointer;font-weight:600}details form{margin-top:12px}@media(max-width:700px){main{padding:14px}}
</style>
</head>
<body><main>
<header><div><h1>Zeolite Module Management</h1><p>Real-Time Carbon Dioxide Monitoring System · Simulation records</p></div><a class="btn" href="{{ route('dashboard') }}">Back to Dashboard</a></header>
@if(session('success'))<div class="notice">{{ session('success') }}</div>@endif
@if($errors->any())<div class="notice error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
@can('manage-system')
<section class="panel"><h2>Register New Module</h2><div class="content">
<form method="POST" action="{{ route('modules.store') }}">@csrf
<div class="fields">
<div><label for="code">Module code</label><input id="code" name="module_code" required maxlength="100" placeholder="ZM-003"></div>
<div><label for="type">Zeolite type</label><select id="type" name="zeolite_type"><option>13X</option><option>5A</option></select></div>
<div><label for="mass">Initial module mass (g)</label><input id="mass" name="initial_mass_g" type="number" min="0.01" max="5000" step="0.01" required></div>
</div><p><label for="notes">Notes</label><textarea id="notes" name="notes" maxlength="2000" placeholder="Simulation module observations"></textarea></p><button>Register Module</button></form>
</div></section>
@else<p>Read-only access. Contact an administrator to manage modules.</p>@endcan
<section class="panel"><h2>Registered Modules ({{ $modules->count() }})</h2>
@forelse($modules as $module)
@php($used = $module->simulation_runs_count > 0 || $module->sensor_readings_count > 0)
<div class="module"><h3>{{ $module->module_code }} — Zeolite {{ $module->zeolite_type }}</h3>
<p>Initial mass: {{ $module->initial_mass_g }} g · Status: {{ $module->status }} · Sessions: {{ $module->simulation_runs_count }} · Readings: {{ $module->sensor_readings_count }}</p>
<p class="muted">{{ $module->notes ?? 'No notes' }}</p>
@can('manage-system')<details><summary>Edit module</summary>
<form method="POST" action="{{ route('modules.update', $module) }}">@csrf @method('PUT')
<div class="fields">
<div><label>Module code<input name="module_code" value="{{ $module->module_code }}" required @readonly($used)></label></div>
<div><label>Zeolite type<select name="zeolite_type" @disabled($used)><option @selected($module->zeolite_type === '13X')>13X</option><option @selected($module->zeolite_type === '5A')>5A</option></select></label>@if($used)<input type="hidden" name="zeolite_type" value="{{ $module->zeolite_type }}">@endif</div>
<div><label>Initial mass (g)<input name="initial_mass_g" type="number" min="0.01" max="5000" step="0.01" value="{{ $module->initial_mass_g }}" required @readonly($used)></label></div>
</div><p><label>Notes<textarea name="notes" maxlength="2000">{{ $module->notes }}</textarea></label></p><button>Save Changes</button></form></details>
<div class="actions"><form method="POST" action="{{ route('modules.destroy', $module) }}" onsubmit="return confirm('Delete this unused module?')">@csrf @method('DELETE')<button class="danger" @disabled($used)>Delete</button></form>@if($used)<span class="muted">Historical records protected; only notes may be edited.</span>@endif</div>@endcan</div>
@empty<div class="content">No modules registered.</div>@endforelse
</section><p class="muted">Module masses are demonstration inputs, not verified experimental measurements.</p>
</main></body></html>
