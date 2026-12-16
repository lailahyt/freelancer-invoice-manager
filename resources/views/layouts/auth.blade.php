<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="auth-body">
    <div class="auth-layout">
        <aside class="auth-panel" aria-hidden="true">
            @include('partials.auth-illustration')
        </aside>

        <main class="auth-main">
            <div class="auth-form">
                <header class="auth-brand">
                    <p class="auth-logo">
                        <x-icon name="document" class="icon-lg" />
                        <span>{{ config('app.name') }}</span>
                    </p>
                    <h1 class="auth-tagline">@yield('tagline')</h1>
                </header>

                @if (session('error'))
                    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                @endif

                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
</body>

</html>
