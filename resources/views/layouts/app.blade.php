<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body>
    @php
        $user = auth()->user();

        // label: sidebar text, shortLabel: bottom menu text, active: route name pattern
        $navItems = [
            [
                'label' => 'Dashboard',
                'shortLabel' => 'Dashboard',
                'route' => 'dashboard',
                'active' => 'dashboard',
                'icon' => 'home',
            ],
            [
                'label' => 'Invoices',
                'shortLabel' => 'Invoices',
                'route' => 'invoices.index',
                'active' => 'invoices.*',
                'icon' => 'document',
            ],
            [
                'label' => 'Clients',
                'shortLabel' => 'Clients',
                'route' => 'clients.index',
                'active' => 'clients.*',
                'icon' => 'users',
            ],
            [
                'label' => 'Business Settings',
                'shortLabel' => 'Settings',
                'route' => 'settings.edit',
                'active' => 'settings.*',
                'icon' => 'settings',
            ],
        ];
    @endphp

    <div class="app-shell">
        {{-- Desktop: sidebar (hidden on small screens) --}}
        <aside class="app-sidebar">
            <div class="sidebar-profile">
                <span class="sidebar-avatar" aria-hidden="true">{{ $user->initials() }}</span>
                <div class="sidebar-profile-text">
                    <p class="sidebar-profile-name">{{ $user->displayName() }}</p>
                    <p class="sidebar-profile-email">{{ $user->email }}</p>
                </div>
            </div>

            <nav class="sidebar-nav" aria-label="Main">
                @foreach ($navItems as $item)
                    @php $isActive = request()->routeIs($item['active']); @endphp
                    <a href="{{ route($item['route']) }}" @class(['sidebar-nav-item', 'is-active' => $isActive])
                        @if ($isActive) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" class="icon-lg" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="POST" action="{{ route('logout') }}" class="sidebar-logout">
                @csrf

                <button type="submit" class="sidebar-nav-item">
                    <x-icon name="logout" class="icon-lg" />
                    <span>Logout</span>
                </button>
            </form>
        </aside>

        <div class="app-main">
            <header class="app-topbar">
                {{-- "heading" is optional: the dashboard shows a greeting here and keeps "Dashboard" as the page title. --}}
                <h1 class="app-topbar-title">{!! $__env->yieldContent('heading') ?: $__env->yieldContent('title') !!}</h1>
            </header>

            <main class="app-content">
                {{-- One alert at a time. An error wins over a success message. --}}
                @if (session('error'))
                    <x-alert type="error">{{ session('error') }}</x-alert>
                @elseif (session('success'))
                    <x-alert type="success">{{ session('success') }}</x-alert>
                @endif

                @yield('content')
            </main>
        </div>

        {{-- Phone and tablet: bottom menu (hidden on large screens) --}}
        <nav class="bottom-nav" aria-label="Main">
            @foreach ($navItems as $item)
                @php $isActive = request()->routeIs($item['active']); @endphp
                <a href="{{ route($item['route']) }}" @class(['bottom-nav-item', 'is-active' => $isActive])
                    @if ($isActive) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" class="icon-lg" />
                    <span>{{ $item['shortLabel'] }}</span>
                </a>
            @endforeach
        </nav>
    </div>
</body>

</html>
