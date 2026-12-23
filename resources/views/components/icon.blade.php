@props(['name'])

<svg {{ $attributes->merge(['class' => 'icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('envelope')
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="M3 7l9 6 9-6" />
        @break

        @case('lock')
            <rect x="5" y="11" width="14" height="10" rx="2" />
            <path d="M8 11V8a4 4 0 0 1 8 0v3" />
        @break

        @case('user')
            <circle cx="12" cy="8" r="4" />
            <path d="M4 21a8 8 0 0 1 16 0" />
        @break

        @case('arrow-right')
            <path d="M5 12h12" />
            <path d="M13 7l5 5-5 5" />
        @break

        @case('document')
            <path d="M7 3h7l5 5v11a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" />
            <path d="M14 3v5h5" />
            <path d="M9 13h6M9 17h4" />
        @break

        @case('home')
            <path d="M3 11l9-8 9 8" />
            <path d="M5 10v10h14V10" />
            <path d="M10 20v-6h4v6" />
        @break

        @case('users')
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2.5 20a6.5 6.5 0 0 1 13 0" />
            <circle cx="17" cy="9" r="2.5" />
            <path d="M17 14.5a5 5 0 0 1 4.5 5" />
        @break

        @case('settings')
            <path d="M4 7h10" />
            <path d="M18 7h2" />
            <circle cx="16" cy="7" r="2" />
            <path d="M4 17h2" />
            <path d="M10 17h10" />
            <circle cx="8" cy="17" r="2" />
        @break

        @case('logout')
            <path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3" />
            <path d="M16 8l4 4-4 4" />
            <path d="M20 12H9" />
        @break

        @case('clock')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
        @break

        @case('alert')
            <path d="M12 3.5l9.5 16.5h-19L12 3.5z" />
            <path d="M12 10v4" />
            <path d="M12 17h.01" />
        @break

        @case('check-circle')
            <circle cx="12" cy="12" r="9" />
            <path d="M8 12.5l3 3 5-6" />
        @break

        @case('pause')
            <rect x="6" y="5" width="4" height="14" rx="1" />
            <rect x="14" y="5" width="4" height="14" rx="1" />
        @break

        @case('play')
            <path d="M8 5l11 7-11 7z" />
        @break

        @case('x')
            <path d="M6 6l12 12" />
            <path d="M18 6L6 18" />
        @break
    @endswitch
</svg>
