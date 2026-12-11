<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Real-Time Carbon Dioxide Monitoring System</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
body.auth-body{margin:0;font-family:system-ui,sans-serif;color:#103952;background:radial-gradient(circle at 90% 10%,#ffffff20 0 120px,transparent 121px),radial-gradient(circle at 0% 100%,#ffffff12 0 200px,transparent 201px),linear-gradient(135deg,#071d32,#103952 48%,#168b99);min-height:100vh;min-height:100dvh;display:flex;align-items:center;justify-content:center;padding:24px;box-sizing:border-box}
.auth-card{width:100%;max-width:460px;background:#fff;border-radius:20px;padding:32px;box-sizing:border-box;box-shadow:0 24px 70px #001a3455}.auth-heading{text-align:center;margin-bottom:24px}.auth-heading small{color:#147987;font-size:11px;letter-spacing:2px;font-weight:700}.auth-heading h1{font-size:24px;font-weight:750;line-height:1.3;margin:12px 0}.auth-heading p{font-size:14px;color:#64748b}.auth-field{margin:16px 0}.auth-field label{display:block;font-size:14px;font-weight:600;margin-bottom:7px}.auth-field input{width:100%;box-sizing:border-box;padding:12px;border:1px solid #d7e2e8;border-radius:9px;background:#f6f9fb;color:#103952}.auth-card input:focus-visible,.auth-card a:focus-visible,.auth-card button:focus-visible{outline:2px solid #168b99;outline-offset:3px}.auth-options{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;font-size:13px;margin:18px 0}.auth-options label{display:flex;align-items:center;gap:6px}.auth-card a{color:#126d7a;text-decoration:underline}.auth-primary{display:block;width:100%;padding:13px;border:0;border-radius:9px;background:linear-gradient(100deg,#103952,#168b99);color:white;font-weight:650;cursor:pointer;margin-top:16px}.auth-primary:hover{filter:brightness(1.1)}.auth-switch{text-align:center;border-top:1px solid #e3eaf0;margin-top:24px;padding-top:18px;color:#64748b;font-size:14px}.auth-switch a{font-weight:700}.auth-card ul{color:#b91c1c;font-size:13px;margin-top:6px}@media(max-width:480px){body.auth-body{padding:16px}.auth-card{padding:24px}.auth-heading h1{font-size:21px}}
</style>
</head>

<style>
    body {
        font-family: 'Segoe UI', Arial, sans-serif;
        font-size: 16px;
    }

    h1, h2, h3 {
        color: #103952 !important;
        font-weight: 800 !important;
        line-height: 1.4;
    }

    h1 {
        font-size: 26px !important;
    }

    h2 {
        font-size: 23px !important;
    }

    form label {
        color: #172b3a !important;
        font-size: 15px !important;
        font-weight: 600 !important;
    }

    form input:not([type="checkbox"]) {
        color: #0f172a !important;
        background-color: #f8fafc !important;
        font-size: 16px !important;
        font-weight: 500 !important;
        border: 1px solid #94a3b8 !important;
        min-height: 46px;
    }

    input::placeholder {
        color: #64748b !important;
        opacity: 1 !important;
    }

    input:focus {
        border-color: #168b99 !important;
        box-shadow: 0 0 0 3px rgba(22, 139, 153, 0.15);
    }

    p {
        color: #334155 !important;
        font-size: 15px !important;
        font-weight: 500;
    }

    a {
        color: #105b70 !important;
        font-size: 15px !important;
        font-weight: 600 !important;
    }

    button[type="submit"] {
        background: linear-gradient(135deg, #103952, #147d89) !important;
        color: #ffffff !important;
        font-size: 16px !important;
        font-weight: 700 !important;
        letter-spacing: 0.5px;
        min-height: 46px;
    }

    .text-gray-400,
    .text-gray-500,
    .text-gray-600 {
        color: #334155 !important;
    }

    .text-red-600 {
        color: #b91c1c !important;
        font-weight: 600;
    }
</style>

<body class="auth-body"><main class="auth-card">{{ $slot }}</main></body>
</html>
