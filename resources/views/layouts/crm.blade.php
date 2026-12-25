<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ config('app.name', 'CRM') }}</title>
    <style>
        :root{--ink:#25233a;--muted:#858397;--line:#e9e8f0;--accent:#7063a8;--soft:#f6f5fa;--page:#f5f6fa;--green:#138a64;--red:#bd4d69}*{box-sizing:border-box}body{margin:0;background:var(--page);color:var(--ink);font:13px/1.5 'Instrument Sans',Inter,system-ui,sans-serif}.topbar{height:66px;background:#494786;color:#fff;display:flex;align-items:center;padding:0 18px;gap:20px;position:sticky;top:0;z-index:20}.brand{display:flex;align-items:center;gap:9px;color:#fff;text-decoration:none;font-size:15px;font-weight:750;letter-spacing:-.03em;min-width:205px}.brand-mark{width:32px;height:32px;border-radius:8px;background:#fff;color:#5a5694;display:grid;place-items:center;font-size:16px}.menu-toggle{border:0;background:transparent;color:#fff;font-size:20px;cursor:pointer;padding:7px}.top-actions{display:flex;align-items:center;gap:9px}.top-actions a{color:#f7f6fc;text-decoration:none;font-weight:600;padding:9px 11px;border-radius:8px}.top-actions a:hover{background:#ffffff1a}.top-right{margin-left:auto;display:flex;align-items:center;gap:14px;color:#f4f3fc}.project-switcher select{max-width:250px;min-width:150px;border:1px solid #ffffff70;border-radius:7px;background:#fff;color:#333145;padding:7px 9px;font:inherit;font-size:11px}.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}.fullscreen-button{border:0;background:transparent;color:#fff;font-size:18px;cursor:pointer}.avatar{width:33px;height:33px;border-radius:50%;display:grid;place-items:center;background:#dedcf0;color:#494786;font-weight:750}.logout-button{border:0;background:transparent;color:#fff;font:inherit;font-size:11px;cursor:pointer}.layout{display:flex;min-height:calc(100vh - 66px)}.sidebar{width:230px;padding:22px 10px;background:#fff;border-right:1px solid var(--line);flex:none;transition:width .2s,padding .2s}.side-label{margin:5px 12px 13px;color:#aaa8b7;font-size:10px;letter-spacing:.12em;font-weight:700;text-transform:uppercase}.nav-link{display:flex;align-items:center;gap:12px;color:#777589;padding:11px 13px;margin:3px 0;text-decoration:none;border-radius:0 24px 24px 0;font-weight:570}.nav-link:hover{background:#f7f6fb}.nav-link .icon{width:18px;text-align:center;font-size:15px}.nav-link.active{background:#e8e7f2;color:#514a91;font-weight:700}.sidebar-collapsed .sidebar{width:0;padding-left:0;padding-right:0;overflow:hidden;border:0}.main{width:min(1440px,100%);padding:30px 32px 55px;margin:0 auto;min-width:0}.crumb{color:#9996a8;font-size:12px;margin-bottom:8px}.title-row{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:20px}.title-row h1{font-size:24px;letter-spacing:-.04em;margin:0;font-weight:720}.title-row p{margin:5px 0 0;color:var(--muted)}.actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:20px;margin-bottom:16px;box-shadow:0 3px 15px #38305208}.card h2{font-size:16px;margin:0 0 15px}.card h3{font-size:13px;margin:0 0 12px}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px 16px}.field{min-width:0}.span2{grid-column:span 2}.full{grid-column:1/-1}label{display:block;color:#555267;font-weight:650;font-size:11px;margin:0 0 6px}.control{width:100%;min-height:37px;border:1px solid #dfdee8;border-radius:7px;background:#fff;padding:8px 10px;color:#333145;font:inherit;outline:0}.control:focus{border-color:#9284c1;box-shadow:0 0 0 3px #7567aa18}.control.textarea{height:78px;resize:vertical}.help{font-size:11px;color:#9996a8;margin-top:5px}.required{color:#d04f70}.btn{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:7px;padding:9px 14px;font:inherit;font-weight:650;cursor:pointer;text-decoration:none;white-space:nowrap}.btn-primary{background:var(--accent);color:white}.btn-soft{background:#f0edf8;color:#695d9d}.btn-outline{border:1px solid #d9d6e6;color:#6d609e;background:#fff}.btn-danger{color:#a43d56;background:#fff0f2}.btn-small{padding:6px 9px;font-size:11px}.banner{padding:11px 14px;border-radius:8px;margin-bottom:15px}.banner.ok{background:#eaf7f1;color:#16764f}.banner.fail{background:#fff0f2;color:#a43d56}.error{color:#b23f5c;font-size:11px;margin-top:5px}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:760px}th,td{text-align:left;padding:11px 10px;border-bottom:1px solid #efedf4;vertical-align:middle}th{color:#777489;font-size:10px;text-transform:uppercase;letter-spacing:.06em;white-space:nowrap}td{font-size:12px}tbody tr:last-child td{border-bottom:0}.table-link{color:#635791;font-weight:700;text-decoration:none}.pill{display:inline-block;padding:4px 8px;border-radius:999px;background:#f0edf8;color:#695d9d;font-size:10px;font-weight:700;text-transform:capitalize}.pill.active,.pill.available,.pill.completed{background:#eaf7f1;color:#16764f}.pill.inactive,.pill.cancelled,.pill.released{background:#f2f1f5;color:#777489}.pill.on_hold,.pill.reserved,.pill.under_construction,.pill.planning{background:#fff5e9;color:#9b6418}.pill.booked{background:#fff0f2;color:#a43d56}.stats{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;margin-bottom:16px}.stat{padding:14px;border:1px solid var(--line);border-radius:10px;background:#fff}.stat strong{display:block;font-size:21px;letter-spacing:-.03em}.stat span{color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.06em}.inline-form{display:flex;align-items:end;gap:10px;flex-wrap:wrap}.inline-form .field{flex:1;min-width:130px}.actions-cell{display:flex;gap:6px;flex-wrap:wrap}.section-nav{display:flex;gap:7px;flex-wrap:wrap;margin-bottom:15px}.section-nav a{color:#695d9d;background:#f0edf8;border-radius:8px;padding:7px 10px;text-decoration:none;font-size:11px;font-weight:700}.nested{border:1px solid #eeedf3;border-radius:9px;padding:14px;margin:12px 0}.nested-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}.nested-head h3{margin:0}.muted{color:var(--muted)}.empty{color:var(--muted);padding:18px;text-align:center}.pagination{margin-top:16px}.legal-note{font-size:11px;color:#8a8799;background:#faf9fc;padding:9px 11px;border-radius:7px;margin-top:12px}.check-line{display:flex;align-items:center;gap:8px;margin:8px 0;color:#6f6c81}.check-line input{accent-color:var(--accent)}@media(max-width:1000px){.main{padding:24px}.stats{grid-template-columns:repeat(3,minmax(0,1fr))}.grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:760px){.topbar{height:58px;padding:0 12px;gap:8px}.brand{min-width:auto}.organization-chip{display:none}.project-switcher select{min-width:112px;max-width:155px}.top-actions a{font-size:0;padding:9px}.top-actions a:first-letter{font-size:13px}.layout{display:block}.sidebar{width:100%;display:flex;overflow:auto;padding:8px;border-right:0;border-bottom:1px solid var(--line);gap:4px}.side-label{display:none}.nav-link{white-space:nowrap;padding:9px 10px;font-size:11px;border-radius:8px}.nav-link .icon{display:none}.sidebar-collapsed .sidebar{display:none}.main{padding:23px 13px 34px}.title-row{align-items:flex-start;flex-direction:column}.title-row h1{font-size:22px}.grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}.span2{grid-column:span 2}.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.card{padding:15px}}@media(max-width:480px){.top-right{gap:7px}.top-actions{gap:0}.layout .main{padding-left:12px;padding-right:12px}.grid{grid-template-columns:1fr}.span2{grid-column:auto}}
        .pager{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
        .pager-info{margin:0;color:var(--muted);font-size:12px}
        .pager-list{display:flex;align-items:center;gap:4px;list-style:none;margin:0;padding:0;flex-wrap:wrap}
        .pager-item{display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border:1px solid var(--line);border-radius:7px;background:#fff;color:#635791;font-size:12px;font-weight:650;text-decoration:none}
        a.pager-item:hover{background:#f0edf8}
        .pager-item.active{background:var(--accent);border-color:var(--accent);color:#fff}
        .pager-item.disabled{color:#b5b3c2;background:#faf9fc}
    </style>
    <style>
        .project-switcher select{max-width:250px;min-width:150px;border:1px solid #ffffff70;border-radius:7px;background:#fff;color:#333145;padding:7px 9px;font:inherit;font-size:11px}
        .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
        @media(max-width:760px){.project-switcher select{min-width:112px;max-width:155px}}
    </style>
    @stack('styles')
</head>
<body>
<header class="topbar">
    <a class="brand" href="{{ route('home') }}">
        <span class="brand-mark">B</span>{{ config('app.name', 'Real Estate CRM') }}
    </a>
    <button class="menu-toggle" id="menuToggle" type="button" aria-label="Toggle sidebar" aria-expanded="true">☰</button>
    <nav class="top-actions" aria-label="Quick actions">
        @if(auth()->user()->hasPermission('bookings.create'))
            <a href="{{ route('bookings.create') }}">＋ New Booking</a>
        @endif
        @if(auth()->user()->hasPermission('walk-ins.view') && auth()->user()->hasPermission('walk-ins.create'))
            <a href="{{ route('walk-ins.create') }}">＋ New Walk In</a>
        @endif
    </nav>
    <div class="top-right">
        @include('partials.project-switcher')
        <button class="fullscreen-button" type="button" aria-label="Toggle fullscreen" onclick="document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen()">⛶</button>
        <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">Sign out</button></form>
    </div>
</header>
<div class="layout" id="appLayout">
    <aside class="sidebar" aria-label="Workspace navigation">
        <div class="side-label">Workspace</div>
        @if(auth()->user()->hasPermission('dashboard.view'))
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="icon">▦</span>Dashboard</a>
        @endif
        @if(auth()->user()->hasPermission('walk-ins.view'))
            <a class="nav-link {{ request()->routeIs('walk-ins.*') ? 'active' : '' }}" href="{{ route('walk-ins.index') }}"><span class="icon">◷</span>Walk-In</a>
        @endif
        @if(auth()->user()->hasPermission('inventory.view'))
            <a class="nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}" href="{{ route('inventory.index') }}"><span class="icon">⌂</span>Inventory</a>
        @endif
        @if(auth()->user()->hasPermission('bookings.create') || auth()->user()->hasPermission('bookings.view'))
            <a class="nav-link {{ request()->routeIs('bookings.*') ? 'active' : '' }}" href="{{ auth()->user()->hasPermission('bookings.view') ? route('bookings.index') : route('bookings.create') }}"><span class="icon">▤</span>Bookings</a>
        @endif
        @if(auth()->user()->hasPermission('payments.view'))
            <a class="nav-link {{ request()->routeIs('payments.*') ? 'active' : '' }}" href="{{ route('payments.index') }}"><span class="icon">₹</span>Payments</a>
        @endif
        <div class="side-label" style="margin-top:24px">Management</div>
        @if(auth()->user()->hasPermission('payment-schemes.view'))
            <a class="nav-link {{ request()->routeIs('payment-schemes.*') ? 'active' : '' }}" href="{{ route('payment-schemes.index') }}"><span class="icon">◫</span>Payment Schemes</a>
        @endif
        @if(auth()->user()->hasPermission('projects.view'))
            <a class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}" href="{{ route('projects.index') }}"><span class="icon">▧</span>Project Management</a>
        @endif
        @if(auth()->user()->hasPermission('users.manage'))
            <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}"><span class="icon">♙</span>User Management</a>
        @endif
        <a class="nav-link" href="#"><span class="icon">?</span>Contact Us</a>
    </aside>
    <main class="main">
        @if(session('success'))
            <div class="banner ok" role="status">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="banner fail" role="alert">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
</div>
<script>
    const menuToggle = document.querySelector('#menuToggle');
    menuToggle?.addEventListener('click', () => {
        const collapsed = document.querySelector('#appLayout').classList.toggle('sidebar-collapsed');
        menuToggle.setAttribute('aria-expanded', String(!collapsed));
    });
</script>
@stack('scripts')
</body>
</html>
