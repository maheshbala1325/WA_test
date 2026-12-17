<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Super Admin — Multi-Tenant Portal')</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: #f3f6fb;
            color: #111827;
            line-height: 1.5;
        }
        a { color: #0284c7; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .topbar {
            background: #0f172a;
            color: #f8fafc;
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .15);
        }
        .topbar-brand { font-size: 17px; font-weight: 700; letter-spacing: -0.01em; display: flex; align-items: center; gap: 10px; }
        .badge-sa { background: #0ea5e9; color: #fff; font-size: 11px; padding: 2px 8px; border-radius: 999px; font-weight: 600; text-transform: uppercase; }
        .container { width: 100%; max-width: none; margin: 16px 0; padding: 0 16px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 1px 3px rgba(15, 23, 42, .05); overflow: hidden; }
        .card-header { padding: 16px 22px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .card-body { padding: 22px; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 8px 15px; border-radius: 7px; font-size: 13px; font-weight: 600;
            border: 1px solid transparent; cursor: pointer; text-decoration: none; transition: all .15s;
        }
        .btn:hover { text-decoration: none; }
        .btn-primary { background: #0284c7; color: #fff; }
        .btn-primary:hover { background: #0369a1; }
        .btn-secondary { background: #fff; color: #334155; border-color: #cbd5e1; }
        .btn-secondary:hover { background: #f8fafc; }
        .btn-warning { background: #fff7ed; color: #c2410c; border-color: #fed7aa; }
        .btn-warning:hover { background: #ffedd5; }
        .btn-success { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .btn-success:hover { background: #d1fae5; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 14px; border: 1px solid; }
        .alert-success { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .alert-error { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
        .alert-info { background: #eff6ff; border-color: #bfdbfe; color: #1e3a8a; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        th { background: #f8fafc; text-align: left; font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.04em; color: #475569; padding: 11px 16px; border-bottom: 1px solid #e2e8f0; }
        td { padding: 13px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        tr:hover td { background: #fafcff; }
        .pill { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11.5px; font-weight: 600; }
        .pill-active { background: #dcfce7; color: #166534; }
        .pill-trial { background: #dbeafe; color: #1e40af; }
        .pill-suspended { background: #fee2e2; color: #991b1b; }
        .pill-muted { background: #f1f5f9; color: #475569; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        @media (max-width: 768px) {
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
        }
        .form-group { margin-bottom: 14px; }
        .form-label { display: block; font-size: 12.5px; font-weight: 600; color: #334155; margin-bottom: 5px; }
        .form-control {
            width: 100%; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 7px;
            font-size: 13.5px; color: #0f172a; background: #fff;
        }
        .form-control:focus { outline: none; border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2, 132, 199, .15); }
        .help-text { font-size: 12px; color: #64748b; margin-top: 4px; }
        .section-title { font-size: 14px; font-weight: 700; color: #0f172a; margin: 22px 0 12px; padding-bottom: 6px; border-bottom: 1px solid #e2e8f0; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 12.5px; }
    </style>
</head>
<body>
    @if (auth()->guard('super_admin')->check())
        <header class="topbar">
            <div class="topbar-brand">
                <a href="{{ route('super_admin.dashboard') }}" style="color:#fff; text-decoration:none;">
                    {{ config('app.name', 'WA_test') }}
                </a>
                <span class="badge-sa">Super Admin</span>
            </div>

            <div style="display:flex; align-items:center; gap:16px; font-size:13px;">
                <span style="color:#cbd5e1;">{{ auth()->guard('super_admin')->user()->email }}</span>
                <form method="POST" action="{{ route('super_admin.logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">Logout</button>
                </form>
            </div>
        </header>
    @endif

    <main class="container">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                <strong>Please fix the following:</strong>
                <ul style="margin:6px 0 0 18px; padding:0;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
