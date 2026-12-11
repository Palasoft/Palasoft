<!DOCTYPE html>
<html>
<head>
    <title>GasTrack_Pro</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        body{font-family:Arial;background:#f4f4f4;margin:0;padding:0}
        a{color:#e65100;text-decoration:none}
        .topbar{background:#1a1a1a;color:#fff;padding:12px 15px;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:99}
        .topbar b{font-size:17px}
        .topbar a{color:#fff;font-size:13px;background:#e65100;padding:7px 12px;border-radius:6px}
        .wrap{max-width:1000px;margin:auto;padding:15px}
        @media(max-width:600px){ .wrap{padding:10px} .topbar b{font-size:15px} }
    </style>
</head>
<body>
    <div class="topbar">
        <b>🔥 GasTrack_Pro</b>
        <div style="display:flex;gap:8px;align-items:center">
            <span style="font-size:13px">{{ auth()->user()->name ?? '' }}</span>
            <a href="{{ route('dashboard') }}">🏠 Home</a>
        </div>
    </div>
    <div class="wrap">
        @yield('content')
    </div>
</body>
</html>