<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Magyar keresztnevek') – Magyar nevek kliens</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f6f7f9; }
        .letter-bar .btn { min-width: 2.4rem; }
        .stat-bar { height: .6rem; background: #0d6efd; border-radius: .3rem; }
        .name-title { letter-spacing: -.02em; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand bg-white border-bottom">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="{{ route('names.index') }}">Magyar nevek</a>

        <form class="d-flex ms-auto" action="{{ route('names.lookup') }}" method="GET" role="search">
            <input class="form-control me-2" type="search" name="nev" placeholder="Név, pl. Réka"
                   value="{{ request('nev') }}" aria-label="Név keresése" required>
            <button class="btn btn-primary" type="submit">Keresés</button>
        </form>
    </div>
</nav>

<main class="container py-4">
  
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if (session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<footer class="container pb-4 small text-secondary">
    Adatforrás: <a href="https://magyarnevek.hu" target="_blank" rel="noopener">Magyarnevek.hu – Magyar Keresztnevek Tára</a>
    nyilvános API
</footer>
</body>
</html>
