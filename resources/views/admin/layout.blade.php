<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Админ-панель')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg bg-white border-bottom mb-4">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="{{ route('admin.recipes.index') }}">Админ-панель</a>
        @auth
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('admin.recipes.index') }}" class="btn btn-sm btn-outline-primary">Рецепты</a>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-outline-primary">Категории</a>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-primary">Заказы</a>
                <form action="{{ route('admin.logout') }}" method="post">
                    @csrf
                    <button class="btn btn-outline-danger btn-sm">Выйти</button>
                </form>
            </div>
        @endauth
    </div>
</nav>

<main class="container pb-4">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</main>
</body>
</html>
