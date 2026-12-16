<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body>
    {{-- Minimal shell for now. The sidebar and bottom menu are added in a later stage. --}}
    @yield('content')
</body>

</html>
