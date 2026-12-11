<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sensor Calibration</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#e8f1f5;color:#103952;font:15px system-ui,sans-serif}main{max-width:1100px;margin:auto;padding:30px}header{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}h1{margin:0;font-size:28px}p{line-height:1.6}.panel{background:white;border:1px solid #d5e2eb;border-radius:10px;overflow:hidden;margin:18px 0;box-shadow:0 3px 10px #1039520a}h2{background:#103952;color:white;margin:0;padding:14px 18px;font-size:16px}.content{padding:20px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}label{display:block;font-weight:600;margin:12px 0 5px}input{width:100%;padding:10px;border:1px solid #d5e2eb;border-radius:5px;font:inherit;color:inherit}.btn{display:inline-block;background:#103952;color:white;padding:10px 15px;border:0;border-radius:5px;text-decoration:none;font:inherit;cursor:pointer}.secondary{background:#dfe8ef;color:#103952}.result{background:#edf3f7;padding:14px;border-radius:6px;margin-top:15px;font-weight:600}.notice{padding:12px;background:#fff3cd;border-radius:6px}.success{background:#dcfce7;padding:12px}.error{background:#fee2e2;padding:12px}.actions{display:flex;gap:10px;flex-wrap:wrap}@media(max-width:700px){.grid{grid-template-columns:1fr}main{padding:15px}}
</style></head><body><main>
<header><div><h1>Sensor Calibration</h1><p>Real-Time Carbon Dioxide Monitoring System</p></div><a class="btn" href="{{ route('dashboard') }}">Back to Dashboard</a></header>
<p class="notice">Simulation only. These coefficients are not experimentally verified. Stop all simulations before saving. Previously stored readings will not be recalculated.</p>
@if(session('success'))<p class="success">{{ session('success') }}</p>@endif
@if($errors->any())<div class="error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<section class="panel"><h2>Linear CO₂ Calibration</h2><div class="content">Corrected CO₂ (ppm) = slope × raw CO₂ (ppm) + intercept (ppm). Identity coefficients: slope = 1, intercept = 0.</div></section>
<form method="POST" action="{{ route('calibration.update') }}">@csrf @method('PUT')
<div class="grid">
@foreach(['inlet','outlet'] as $location)
<section class="panel"><h2>{{ ucfirst($location) }} SCD41</h2><div class="content">
<label for="{{ $location }}_slope">Slope (m)</label><input required type="number" step="0.000001" min="0.000001" max="10" id="{{ $location }}_slope" name="{{ $location }}_slope" value="{{ old($location.'_slope', $offsets->get($location)?->slope ?? 1) }}">
<label for="{{ $location }}_intercept">Intercept (b), ppm</label><input required type="number" step="0.000001" min="-10000" max="10000" id="{{ $location }}_intercept" name="{{ $location }}_intercept" value="{{ old($location.'_intercept', $offsets->get($location)?->intercept ?? 0) }}">
<label for="{{ $location }}_raw">Example raw CO₂ (ppm) — preview only</label><input type="number" step="any" min="0" max="40000" id="{{ $location }}_raw" value="{{ $location === 'inlet' ? 800 : 560 }}">
<div class="result" id="{{ $location }}_result" aria-live="polite"></div>
<p>Last configuration update: {{ $offsets->get($location)?->updated_at?->format('Y-m-d H:i:s') ?? 'Not saved' }}</p>
</div></section>
@endforeach
</div><div class="actions">@can('manage-system')<button class="btn" type="submit">Save Calibration</button>@else<span>Preview only — administrator access required to save.</span>@endcan<button class="btn secondary" type="button" id="reset">Set Identity Values</button></div></form>
<script>
const locations=['inlet','outlet'];const el=id=>document.getElementById(id);function preview(){for(const l of locations){const inputs=['slope','intercept','raw'].map(k=>el(l+'_'+k));const [m,b,r]=inputs.map(i=>i.valueAsNumber);const c=m*r+b;el(l+'_result').textContent=inputs.every(i=>i.validity.valid)&&Number.isFinite(c)&&c>=0&&c<=40000?'Corrected CO₂: '+c.toFixed(2)+' ppm':'Invalid or out-of-range preview';}}document.querySelectorAll('input').forEach(i=>i.addEventListener('input',preview));el('reset').addEventListener('click',()=>{for(const l of locations){el(l+'_slope').value=1;el(l+'_intercept').value=0;}preview();});preview();
</script></main></body></html>
