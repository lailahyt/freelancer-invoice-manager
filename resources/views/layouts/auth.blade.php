<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="auth-body">
    <x-flash-alerts />

    <div class="auth-layout">
        {{-- The picture itself is hidden from screen readers (aria-hidden on the svg). The pause button is not. --}}
        <aside class="auth-panel" aria-label="Illustration">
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

                @yield('content')
            </div>
        </main>
    </div>
</body>

</html>
