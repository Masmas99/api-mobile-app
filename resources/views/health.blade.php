<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $appName }} — API Health</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
        }
        .card {
            width: min(440px, 92vw);
            padding: 32px;
            border-radius: 16px;
            background: #1e293b;
            border: 1px solid #334155;
            text-align: center;
        }
        .dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
            vertical-align: middle;
            background: {{ $isHealthy ? '#22c55e' : '#ef4444' }};
            box-shadow: 0 0 12px {{ $isHealthy ? '#22c55e' : '#ef4444' }};
        }
        h1 {
            margin: 0 0 8px;
            font-size: 24px;
        }
        .status {
            font-size: 20px;
            font-weight: 600;
            color: {{ $isHealthy ? '#22c55e' : '#ef4444' }};
            margin: 16px 0 24px;
        }
        dl {
            margin: 0;
            text-align: left;
            font-size: 14px;
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 8px 16px;
            border-top: 1px solid #334155;
            padding-top: 20px;
        }
        dt { color: #94a3b8; }
        dd { margin: 0; text-align: right; }
    </style>
</head>
<body>
    <div class="card">
        <h1>{{ $appName }}</h1>
        <div class="status">
            <span class="dot"></span>
            {{ $isHealthy ? 'API Sehat' : 'API Tidak Sehat' }}
        </div>
        <dl>
            <dt>Database</dt>
            <dd>{{ $isHealthy ? 'Connected' : 'Disconnected' }}</dd>
            <dt>Environment</dt>
            <dd>{{ $environment }}</dd>
            <dt>Laravel</dt>
            <dd>{{ $laravelVersion }}</dd>
            <dt>PHP</dt>
            <dd>{{ $phpVersion }}</dd>
            <dt>Checked at</dt>
            <dd>{{ $checkedAt }}</dd>
        </dl>
    </div>
</body>
</html>
