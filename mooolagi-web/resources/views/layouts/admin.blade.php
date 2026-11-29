<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin — Mooolagi')</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/mooolagi.css') }}" rel="stylesheet">
    <link href="{{ asset('css/sprint2.css') }}" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
</head>
<body class="mo-adm">
@php $admin = Auth::guard('admin')->user(); @endphp
    <header class="adm-top">
        <a href="{{ route('admin.dashboard') }}"><img src="{{ asset('images/logo.png') }}" alt="Mooolagi"></a>
        <div class="adm-user">
            <span class="d-none d-sm-inline">{{ $admin->nama }}</span>
            <span class="adm-avatar">{{ strtoupper(substr($admin->nama, 0, 2)) }}</span>
            <form action="{{ route('admin.logout') }}" method="POST">@csrf
                <button type="submit" class="adm-btn">Keluar</button>
            </form>
        </div>
    </header>
    <div class="adm-wrap">
        <aside class="adm-side">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'aktif' : '' }}">Dashboard</a>
            <h6>Konten</h6>
            <span class="nonaktif">Portfolios <small>Sprint 3</small></span>
            <span class="nonaktif">Testimonials <small>Sprint 3</small></span>
            <h6>Katalog</h6>
            <span class="nonaktif">Categories <small>Sprint 3</small></span>
            <span class="nonaktif">Products <small>Sprint 3</small></span>
            <h6>Pesanan</h6>
            <a href="{{ route('admin.pesanan.index') }}" class="{{ request()->routeIs('admin.pesanan.*') ? 'aktif' : '' }}">Order</a>
        </aside>
        <main class="adm-main">
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
            @yield('content')
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
