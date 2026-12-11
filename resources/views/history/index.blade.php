
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Historical Sensor Data</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #e8f1f5;
            color: #103952;
            font-family: system-ui, sans-serif;
        }

        main {
            max-width: 1500px;
            margin: auto;
            padding: 30px;
        }

        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        h1 {
            font-size: 28px;
            font-weight: 700;
            margin: 0;
        }

        .subtitle {
            font-size: 14px;
            margin-top: 5px;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 18px;
        }

        .card, .panel {
            background: white;
            border: 1px solid #d5e2eb;
            border-radius: 10px;
            box-shadow: 0 3px 10px #1039520a;
        }

        .card { padding: 20px; }

        .card strong {
            display: block;
            font-size: 26px;
            margin-top: 8px;
        }

        .panel {
            margin-bottom: 18px;
            overflow: hidden;
        }

        .panel h2 {
            background: #103952;
            color: white;
            padding: 13px 18px;
            font-weight: 700;
            margin: 0;
        }

        .filters {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 12px;
            padding: 18px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 6px;
        }

        select, input {
            border: 1px solid #d5e2eb;
            border-radius: 5px;
            padding: 9px;
            background: white;
            font-size: 14px;
        }

        .btn {
            display: inline-block;
            padding: 10px 15px;
            border: 0;
            border-radius: 5px;
            background: #103952;
            color: white;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
        }

        .btn:hover { background: #146982; }

        .btn-secondary {
            background: #e1e8ef;
            color: #103952;
        }

        .btn-export { background: #146982; }

        .table-wrapper { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            white-space: nowrap;
            font-size: 13px;
        }

        th, td {
            padding: 12px;
            text-align: center;
            border-bottom: 1px solid #e0e8ef;
        }

        th {
            background: #edf3f7;
            font-weight: 700;
        }

        tbody tr:hover { background: #f3f8fb; }

        .low {
            background: #fee2e2;
            color: #991b1b;
        }

        .moderate {
            background: #fef3c7;
            color: #854d0e;
        }

        .high {
            background: #dcfce7;
            color: #166534;
        }

        .indicator {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 5px;
            font-weight: 600;
        }

        .pagination { padding: 18px; }

        .notice {
            font-size: 13px;
            margin: 15px 0;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 6px;
        }

        @media (max-width: 700px) {
            main { padding: 15px; }
            .summary { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>
<main>

    <header>
        <div>
            <h1>Historical Sensor Data</h1>
            <p class="subtitle">
                Real-Time Carbon Dioxide Monitoring System
            </p>
        </div>

        <a href="{{ route('dashboard') }}" class="btn">
            Back to Dashboard
        </a>
    </header>

    <div class="summary">

        <div class="card">
            Total Readings
            <strong>{{ number_format($totalReadings) }}</strong>
        </div>

        <div class="card">
            Average Apparent Removal
            <strong>
                {{ $averageEfficiency === null
                    ? '—'
                    : number_format($averageEfficiency, 2).'%' }}
            </strong>
        </div>

        <div class="card">
            Data Source
            <strong>Simulation</strong>
        </div>

    </div>

    @if ($errors->any())
        <div class="error">
            {{ $errors->first() }}
        </div>
    @endif

    <section class="panel">

        <h2>Filter Records</h2>

        <form method="GET"
              action="{{ route('history.index') }}"
              class="filters">

            <div>
                <label>Zeolite Module</label>

                <select name="module_id">
                    <option value="">All Modules</option>

                    @foreach ($modules as $module)
                        <option value="{{ $module->id }}"
                            @selected(request('module_id') == $module->id)>
                            {{ $module->module_code }}
                            — {{ $module->zeolite_type }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Simulation Session</label>

                <select name="run_id">
                    <option value="">All Sessions</option>

                    @foreach ($runs as $run)
                        <option value="{{ $run->id }}"
                            @selected(request('run_id') == $run->id)>
                            #{{ $run->id }} — {{ $run->scenario }}
                            — {{ $run->started_at?->format('M d, H:i') }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label>Date From</label>
                <input type="date"
                       name="date_from"
                       value="{{ request('date_from') }}">
            </div>

            <div>
                <label>Date To</label>
                <input type="date"
                       name="date_to"
                       value="{{ request('date_to') }}">
            </div>

            <button type="submit" class="btn">
                Apply Filters
            </button>

            <a href="{{ route('history.index') }}"
               class="btn btn-secondary">
                Reset
            </a>

            <a href="{{ route('history.export', request()->only([
                'module_id', 'run_id', 'date_from', 'date_to'
            ])) }}"
               class="btn btn-export">
                Export CSV
            </a>

        </form>

    </section>

    <section class="panel">

        <h2>Stored Sensor Readings</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Recorded At</th>
                        <th>Module</th>
                        <th>Session</th>
                        <th>Inlet CO₂ (ppm)</th>
                        <th>Outlet CO₂ (ppm)</th>
                        <th>Removal (%)</th>
                        <th>Mass (g)</th>
                        <th>Inlet Temp (°C)</th>
                        <th>Outlet Temp (°C)</th>
                        <th>Inlet RH (%)</th>
                        <th>Outlet RH (%)</th>
                        <th>Inlet PM1.0 (µg/m³)</th>
                        <th>Outlet PM1.0 (µg/m³)</th>
                        <th>Inlet PM2.5 (µg/m³)</th>
                        <th>Outlet PM2.5 (µg/m³)</th>
                        <th>Inlet PM10 (µg/m³)</th>
                        <th>Outlet PM10 (µg/m³)</th>
                        <th>Source</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($readings as $reading)

                        @php
                            $efficiency = $reading->removal_efficiency;

                            $state = $efficiency === null
                                ? ''
                                : ($efficiency <= 15
                                    ? 'low'
                                    : ($efficiency <= 45
                                        ? 'moderate'
                                        : 'high'));
                        @endphp

                        <tr>
                            <td>{{ $reading->id }}</td>

                            <td>
                                {{ $reading->recorded_at->format('Y-m-d H:i:s') }}
                            </td>

                            <td>
                                {{ $reading->zeoliteModule?->module_code ?? '—' }}
                            </td>

                            <td>{{ $reading->simulation_run_id }}</td>

                            <td>{{ $reading->inlet_co2_ppm }}</td>
                            <td>{{ $reading->outlet_co2_ppm }}</td>

                            <td>
                                <span class="indicator {{ $state }}">
                                    {{ $efficiency === null
                                        ? '—'
                                        : number_format($efficiency, 2).'%' }}
                                </span>
                            </td>

                            <td>{{ $reading->mass_g }}</td>
                            <td>{{ $reading->inlet_temperature_c }}</td>
                            <td>{{ $reading->outlet_temperature_c }}</td>
                            <td>{{ $reading->inlet_humidity_rh }}</td>
                            <td>{{ $reading->outlet_humidity_rh }}</td>
                            <td>{{ $reading->inlet_pm1_0 }}</td>
                            <td>{{ $reading->outlet_pm1_0 }}</td>
                            <td>{{ $reading->inlet_pm2_5 }}</td>
                            <td>{{ $reading->outlet_pm2_5 }}</td>
                            <td>{{ $reading->inlet_pm10 }}</td>
                            <td>{{ $reading->outlet_pm10 }}</td>

                            <td>Simulation</td>
                        </tr>

                    @empty

                        <tr>
                            <td colspan="19">
                                No sensor readings found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="pagination">
            {{ $readings->links() }}
        </div>

    </section>

    <p class="notice">
        All displayed readings are synthetic simulation data
        for CCC181 demonstration purposes and do not represent
        actual experimental results.
        Scroll horizontally to view all sensor measurements.
    </p>

</main>
</body>
</html>
