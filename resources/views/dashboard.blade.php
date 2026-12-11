<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Real-Time Carbon Dioxide Monitoring System</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      background: #eaf2f7;
      color: #153149;
      font: 15px system-ui, sans-serif;
    }
    main { max-width: 1440px; margin: auto; padding: 24px; }
    header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 16px;
      margin-bottom: 18px;
    }
    h1 { margin: 0; font-size: clamp(1.35rem, 3vw, 2rem); }
    .badges { display: flex; flex-wrap: wrap; gap: 8px; }
    .badge { padding: 8px 12px; border-radius: 8px; background: #dce6ee; }
    .badge:first-child { background: #d4eee6; color: #155b4d; }
    .measurements { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
    .panel {
      min-width: 0;
      overflow: hidden;
      border: 1px solid #d5e2eb;
      border-radius: 12px;
      background: #fff;
      box-shadow: 0 3px 10px #193d5410;
    }
    h2 {
      margin: 0;
      padding: 11px 15px;
      background: #103952;
      color: white;
      font-size: 1rem;
    }
    .measurements h2 { text-align: center; }
    .weight h2 { background: #146982; }
    .tiles { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; padding: 10px; }
    .tile {
      grid-column: 1 / -1;
      padding: 7px;
      border: 1px solid #e0e8ef;
      border-radius: 8px;
      background: #f8fafc;
      text-align: center;
    }
    .tile.half { grid-column: auto; }
    dt { font-weight: 650; font-size: .86rem; }
    dd {
      margin: 5px 0 0;
      padding: 6px;
      border-radius: 5px;
      background: #e1e8ef;
      font-variant-numeric: tabular-nums;
    }
    #reduction-card dd { font-size: 1.3rem; font-weight: 700; }
    #reduction-card[data-state="red"] dd { background: #fee2e2; color: #991b1b; }
    #reduction-card[data-state="yellow"] dd { background: #fef3c7; color: #854d0e; }
    #reduction-card[data-state="green"] dd { background: #dcfce7; color: #166534; }
    .reduction-note { display: block; margin-top: 6px; font-size: .75rem; }
    dl { margin: 0; }
    .trend { margin-top: 14px; }
    .plot { height: clamp(190px, 32vh, 330px); margin: 12px 16px; }
    #chart-status { margin: 0 16px 12px; }
    #chart-status:empty { display: none; }
    @media (max-width: 700px) {
      main { padding: 14px; }
      .measurements { grid-template-columns: 1fr; }
    }
    .sim-controls { display:flex; flex-wrap:wrap; align-items:center; gap:10px; margin-bottom:14px; padding:12px; }
    .sim-controls select, .sim-controls button { font:inherit; padding:7px 10px; border:1px solid #d5e2eb; border-radius:6px; }
    .sim-controls button { background:#103952; color:white; cursor:pointer; }
    .sim-controls button:disabled { opacity:.45; cursor:default; }
    .sim-controls form { margin-left:auto; }
    #sim-error { flex-basis:100%; color:#991b1b; margin:0; }
    #sim-error:empty { display:none; }
  </style>
  <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
</head>
<body>
  <main>
    <header>
      <h1>Real-Time Carbon Dioxide Monitoring System</h1>
      <div class="badges">
        <span class="badge" id="sim-status">Simulation mode — stopped</span>
        <span class="badge" id="last-reading" role="status">Last sample —</span>
      </div>
    </header>

    <section class="panel sim-controls">
      <label for="module">Zeolite module</label>
      <select id="module">
        @foreach ($modules as $module)
          <option value="{{ $module->id }}" data-mass="{{ $module->initial_mass_g }}">{{ $module->module_code }} — {{ $module->zeolite_type }}</option>
        @endforeach
      </select>
      <label for="scenario">Scenario</label>
      <select id="scenario"><option value="normal">Normal</option><option value="high_co2">High CO₂</option><option value="breakthrough">Breakthrough</option></select>
      <button id="start" disabled>Start Simulation</button>
      <button id="stop" disabled>Stop Simulation</button>
      <a href="{{ route('history.index') }}" style="background:#103952;color:white;padding:8px 12px;border-radius:5px;text-decoration:none;font-size:14px;">Historical Data</a>
      <a href="{{ route('modules.index') }}" style="background:#103952;color:white;padding:8px 12px;border-radius:5px;text-decoration:none;font-size:14px;">Zeolite Modules</a>
      <a href="{{ route('calibration.index') }}" style="background:#103952;color:white;padding:8px 12px;border-radius:5px;text-decoration:none;font-size:14px;">Sensor Calibration</a>
      <span style="font-size:13px">{{ auth()->user()->role === 'administrator' ? 'Administrator' : 'Laboratory Analyst' }}</span>
      @can('manage-system')
      <a href="{{ route('users.index') }}" style="background:#103952;color:white;padding:8px 12px;border-radius:5px;text-decoration:none;font-size:14px;">User Management</a>
      <a href="{{ route('activity.index') }}" style="background:#103952;color:white;padding:8px 12px;border-radius:5px;text-decoration:none;font-size:14px;">Activity Logs</a>
      @endcan
      <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit">Logout</button></form>
      <p id="sim-error" role="status"></p>
    </section>
    <div class="measurements">
      <section class="panel">
        <h2>Inlet Measurements</h2>
        <dl class="tiles">
          <div class="tile">
            <dt>CO₂</dt>
            <dd><span id="inlet-co2">—</span> ppm</dd>
          </div>
          <div class="tile half">
            <dt>Temperature</dt>
            <dd><span id="inlet-temperature">—</span> °C</dd>
          </div>
          <div class="tile half">
            <dt>Humidity</dt>
            <dd><span id="inlet-humidity">—</span> %RH</dd>
          </div>
          <div class="tile">
            <dt>Particulate Matter (PM2.5)</dt>
            <dd><span id="inlet-particulate">—</span> µg/m³</dd>
          </div>
        </dl>
      </section>
      <section class="panel weight">
        <h2>Weight Sensor</h2>
        <dl class="tiles">
          <div class="tile">
            <dt>Mass</dt>
            <dd><span id="mass">—</span> g</dd>
          </div>
          <div class="tile" id="reduction-card" data-state="unknown">
            <dt>CO₂ Reduction</dt>
            <dd aria-live="polite">
              <span id="co2-reduction">—</span> %
              <small class="reduction-note" id="reduction-status">Awaiting paired readings</small>
            </dd>
            <small class="reduction-note">Provisional removal thresholds · Red ≤15% · Yellow >15–45% · Green >45%</small>
          </div>
        </dl>
      </section>
      <section class="panel">
        <h2>Outlet Measurements</h2>
        <dl class="tiles">
          <div class="tile">
            <dt>CO₂</dt>
            <dd><span id="outlet-co2">—</span> ppm</dd>
          </div>
          <div class="tile half">
            <dt>Temperature</dt>
            <dd><span id="outlet-temperature">—</span> °C</dd>
          </div>
          <div class="tile half">
            <dt>Humidity</dt>
            <dd><span id="outlet-humidity">—</span> %RH</dd>
          </div>
          <div class="tile">
            <dt>Particulate Matter (PM2.5)</dt>
            <dd><span id="outlet-particulate">—</span> µg/m³</dd>
          </div>
        </dl>
      </section>
    </div>

    <section class="panel trend">
      <h2>Historical Trend Chart</h2>
      <div class="plot">
        <canvas id="co2-chart" aria-label="Inlet and outlet CO₂ trends" role="img"></canvas>
      </div>
      <p id="chart-status" role="status"></p>
    </section>
  </main>

  <script>
    const $ = id => document.getElementById(id);
    let run = null, timer = null, busy = false, count = 0;
    async function request(url, payload) {
      const response = await fetch(url, {
        method: payload === undefined ? 'GET' : 'POST',
        credentials: 'same-origin', cache: 'no-store',
        headers: {'Accept':'application/json','Content-Type':'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
        ...(payload === undefined ? {} : {body: JSON.stringify(payload)})
      });
      const result = await response.json();
      if (!response.ok) throw new Error(result.message || `HTTP ${response.status}`);
      return result;
    }
    function normalize(r) {
      return {...r, co2_ppm:Number(r.inlet_co2_ppm), outlet_co2_ppm:Number(r.outlet_co2_ppm),
        inlet_particulate_ug_m3:r.inlet_pm2_5, outlet_particulate_ug_m3:r.outlet_pm2_5, time:r.recorded_at};
    }
    async function getReadings(url) {
      const result = await request(url);
      const data = Object.prototype.hasOwnProperty.call(result, "data") ? result.data : result;
      if (data == null) throw new Error("No readings yet");
      return Array.isArray(data) ? data.map(normalize) : normalize(data);
    }

    function updateReduction(inlet, outlet) {
      const card = document.getElementById("reduction-card");
      const value = document.getElementById("co2-reduction");
      const label = document.getElementById("reduction-status");
      card.dataset.state = "unknown";
      value.textContent = "—";
      label.textContent = "Paired readings unavailable";
      if (!Number.isFinite(inlet) || inlet <= 0 || !Number.isFinite(outlet) || outlet < 0) {
        return;
      }
      const percentage = ((inlet - outlet) / inlet) * 100;
      if (!Number.isFinite(percentage)) {
        return;
      }
      value.textContent = percentage.toFixed(1);
      if (percentage < 0) {
        card.dataset.state = "red";
        label.textContent = "Outlet above inlet";
      } else if (percentage <= 15) {
        card.dataset.state = "red";
        label.textContent = "Low apparent removal";
      } else if (percentage <= 45) {
        card.dataset.state = "yellow";
        label.textContent = "Moderate apparent removal";
      } else {
        card.dataset.state = "green";
        label.textContent = "Higher apparent removal";
      }
    }

    async function loadLatest() {
      const status = document.getElementById("last-reading");
      try {
        const reading = await getReadings("/api/v1/telemetry/realtime");
        document.getElementById("inlet-co2").textContent = reading.co2_ppm;
        document.getElementById("outlet-co2").textContent = reading.outlet_co2_ppm ?? "—";
        document.getElementById("inlet-temperature").textContent = reading.inlet_temperature_c ?? "—";
        document.getElementById("outlet-temperature").textContent = reading.outlet_temperature_c ?? "—";
        document.getElementById("inlet-humidity").textContent = reading.inlet_humidity_rh ?? "—";
        document.getElementById("outlet-humidity").textContent = reading.outlet_humidity_rh ?? "—";
        document.getElementById("inlet-particulate").textContent = reading.inlet_particulate_ug_m3 ?? "—";
        document.getElementById("outlet-particulate").textContent = reading.outlet_particulate_ug_m3 ?? "—";
        document.getElementById("mass").textContent = reading.mass_g ?? "—";
        updateReduction(reading.co2_ppm, reading.outlet_co2_ppm);
        status.textContent = `Last sample ${new Date(reading.time).toLocaleString()}`;
      } catch {
        updateReduction(null, null);
        status.textContent = "Latest sample unavailable";
      }
    }

    let co2Chart;

    async function loadChart() {
      try {
        const readings = await getReadings("/api/v1/telemetry/history?limit=100");
        if (co2Chart) {
          co2Chart.data.labels = readings.map(reading => new Date(reading.time).toLocaleTimeString());
          co2Chart.data.datasets[0].data = readings.map(reading => reading.co2_ppm);
          co2Chart.data.datasets[1].data = readings.map(reading => reading.outlet_co2_ppm ?? null);
          co2Chart.update("none");
          document.getElementById("chart-status").textContent = "";
          return;
        }
        co2Chart = new Chart(document.getElementById("co2-chart"), {
          type: "line",
          data: {
            labels: readings.map(reading => new Date(reading.time).toLocaleTimeString()),
            datasets: [{
              label: "Inlet CO₂ (ppm)",
              data: readings.map(reading => reading.co2_ppm),
              borderColor: "#2878ef",
              backgroundColor: "#2878ef",
              tension: 0.2
            }, {
              label: "Outlet CO₂ (ppm)",
              data: readings.map(reading => reading.outlet_co2_ppm ?? null),
              borderColor: "#a855f7",
              backgroundColor: "#a855f7",
              tension: 0.2,
              spanGaps: false
            }]
          },
          options: { responsive: true, maintainAspectRatio: false }
        });
        document.getElementById("chart-status").textContent = "";
      } catch {
        document.getElementById("chart-status").textContent = "Could not load the CO₂ chart.";
      }
    }

    function controls() {
      $('start').disabled = !!run || busy || !$('module').value;
      $('stop').disabled = !run || busy;
      $('module').disabled = !!run || busy;
      $('scenario').disabled = !!run || busy;
      $('sim-status').textContent = run ? 'Simulation mode — running' : 'Simulation mode — stopped';
    }
    const random = (a,b) => +(a+Math.random()*(b-a)).toFixed(2);
    async function sample() {
      if (!run || busy) return;
      busy = true; controls();
      try {
        const inlet = run.scenario === 'high_co2' ? random(1300,2000) : run.scenario === 'breakthrough' ? random(950,1050) : random(750,850);
        const removal = run.scenario === 'breakthrough' ? Math.max(1,50-count*2) : random(28,35);
        const temp=random(27,31), rh=random(55,75), pm1=random(3,8), pm25=pm1+random(2,8), pm10=pm25+random(5,12);
        const mass=Number($('module').selectedOptions[0].dataset.mass);
        await request('/api/v1/telemetry', {
          zeolite_module_id:run.zeolite_module_id, simulation_run_id:run.id, is_simulated:true,
          inlet_co2_raw:inlet, outlet_co2_raw:+(inlet*(1-removal/100)).toFixed(2),
          inlet_temperature_c:temp, outlet_temperature_c:temp+random(-0.5,0.5),
          inlet_humidity_rh:rh, outlet_humidity_rh:rh+random(-1,5),
          inlet_pm1_0:pm1, inlet_pm2_5:pm25, inlet_pm10:pm10,
          outlet_pm1_0:pm1*.9, outlet_pm2_5:pm25*.9, outlet_pm10:pm10*.9,
          mass_g:Math.max(0,Math.min(5000,mass+random(-.2,.2)))
        });
        count++; $('sim-error').textContent='';
        await Promise.all([loadLatest(),loadChart()]);
      } catch(e) { $('sim-error').textContent=e.message; }
      finally { busy=false; controls(); }
    }
    function schedule() { clearInterval(timer); timer=setInterval(sample,5000); }
    $('start').addEventListener('click',async()=>{
      busy=true; controls();
      try {
        const result=await request('/simulation/start',{zeolite_module_id:Number($('module').value),scenario:$('scenario').value});
        run=result.data; count=0; $('sim-error').textContent=''; schedule();
      } catch(e) { $('sim-error').textContent=e.message; }
      finally {busy=false; controls();}
      if(run) await sample();
    });
    $('stop').addEventListener('click',async()=>{
      busy=true; controls(); clearInterval(timer);
      try {await request('/simulation/stop',{simulation_run_id:run.id}); run=null; $('sim-error').textContent='';}
      catch(e){$('sim-error').textContent=e.message; schedule();}
      finally{busy=false; controls();}
    });
    document.addEventListener('DOMContentLoaded',async()=>{
      try {
        const status=await request('/simulation/status');
        if(status.running && status.data){
          run=status.data; $('module').value=run.zeolite_module_id; $('scenario').value=run.scenario;
          const history=await request('/api/v1/telemetry/history?limit=1000&simulation_run_id='+run.id);
          count=(history.data ?? history).length; schedule();
        }
      }catch(e){$('sim-error').textContent=e.message;}
      controls(); await Promise.all([loadLatest(),loadChart()]);
    });
  </script>
</body>
</html>
