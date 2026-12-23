{{--
    Own-made illustration: desk with a laptop, two plants, a coin and an invoice sheet.
    Colors come from CSS classes (see auth.css), never from values written here.
    Motion (resources/css/motion.css):
    - The classes ill-enter-* are the entrance. desk-scene, the plants and the floating objects come in one after another.
    - plant-left, plant-right, coin and invoice-paper move slowly after the entrance (ambient motion).
      They sit inside a wrapper group, so the entrance and the ambient motion never move the same element.
    - desk-scene stays still.
    The pause button stops the ambient motion (resources/js/auth-motion.js).
--}}
<div class="auth-illustration">
    <button type="button" class="ill-pause" aria-pressed="false" aria-label="Pause animation" data-ill-pause>
        <x-icon name="pause" class="icon-lg icon-pause" />
        <x-icon name="play" class="icon-lg icon-play" />
    </button>

    <svg viewBox="0 80 480 270" xmlns="http://www.w3.org/2000/svg" focusable="false" aria-hidden="true">
        <g id="desk-scene" class="ill-enter">
            <circle cx="240" cy="215" r="128" class="ill-surface" fill-opacity="0.12" />
            <ellipse cx="240" cy="332" rx="200" ry="8" class="ill-secondary"
                fill-opacity="0.25" />

            {{-- Desk --}}
            <rect x="84" y="252" width="312" height="16" rx="8" class="ill-secondary" />
            <rect x="104" y="268" width="14" height="58" rx="4" class="ill-secondary" />
            <rect x="362" y="268" width="14" height="58" rx="4" class="ill-secondary" />
            <rect x="290" y="268" width="72" height="44" rx="6" class="ill-primary-strong" />
            <rect x="312" y="286" width="28" height="5" rx="2.5" class="ill-surface" />

            {{-- Laptop --}}
            <rect x="160" y="240" width="130" height="12" rx="6" class="ill-neutral" />
            <rect x="207" y="240" width="36" height="4" rx="2" class="ill-border" />
            <rect x="172" y="146" width="106" height="96" rx="8" class="ill-neutral" />
            <rect x="180" y="154" width="90" height="80" rx="4" class="ill-primary-soft" />
            <rect x="188" y="162" width="40" height="5" rx="2.5" class="ill-secondary"
                fill-opacity="0.35" />
            <rect x="188" y="174" width="64" height="4" rx="2" class="ill-secondary"
                fill-opacity="0.2" />
            <rect x="188" y="184" width="48" height="4" rx="2" class="ill-secondary"
                fill-opacity="0.2" />
            <rect x="188" y="216" width="10" height="12" rx="2" class="ill-primary-strong" />
            <rect x="203" y="208" width="10" height="20" rx="2" class="ill-primary-strong" />
            <rect x="218" y="198" width="10" height="30" rx="2" class="ill-primary-strong" />
            <circle cx="249" cy="210" r="12" class="ill-success" />
            <path d="M243 210l4 4 8-9" class="ill-stroke-surface" stroke-width="3" stroke-linecap="round"
                stroke-linejoin="round" />

            {{-- Mug --}}
            <rect x="316" y="224" width="26" height="28" rx="5" class="ill-surface" />
            <path d="M342 231h5a6 6 0 0 1 0 12h-5" class="ill-stroke-surface" stroke-width="3" stroke-linecap="round" />
        </g>

        <g class="ill-enter ill-enter-1">
        <g id="plant-left">
            <polygon points="22,326 58,326 54,296 26,296" class="ill-primary-soft" />
            <rect x="22" y="290" width="36" height="8" rx="3" class="ill-surface" />
            <path d="M40 290C18 280 4 258 6 236C26 242 38 262 40 290Z" class="ill-success-bg" />
            <path d="M40 290C62 280 76 258 74 236C54 242 42 262 40 290Z" class="ill-success-bg" />
            <path d="M40 290C26 260 26 220 40 186C54 220 54 260 40 290Z" class="ill-success" />
        </g>

        </g>

        <g class="ill-enter ill-enter-2">
        <g id="plant-right">
            <polygon points="422,326 458,326 454,300 426,300" class="ill-warning-bg" />
            <rect x="422" y="294" width="36" height="8" rx="3" class="ill-surface" />
            <path d="M440 296V236" class="ill-stroke-success" stroke-width="4" stroke-linecap="round" />
            <circle cx="422" cy="248" r="14" class="ill-success-bg" />
            <circle cx="458" cy="252" r="14" class="ill-success-bg" />
            <circle cx="440" cy="224" r="18" class="ill-success" />
            <circle cx="440" cy="262" r="12" class="ill-success" />
        </g>

        </g>

        <g class="ill-enter ill-enter-3">
        <g id="coin">
            <circle cx="338" cy="150" r="22" class="ill-warning-bg" />
            <circle cx="338" cy="150" r="16" class="ill-stroke-warning" stroke-width="2" />
            <text x="338" y="157" text-anchor="middle" font-size="20" class="ill-coin-text">$</text>
        </g>

        <g id="invoice-paper">
            <path d="M98 100H140L160 120V184A6 6 0 0 1 154 190H98A6 6 0 0 1 92 184V106A6 6 0 0 1 98 100Z"
                class="ill-surface" />
            <path d="M140 100V114A6 6 0 0 0 146 120H160Z" class="ill-primary-soft" />
            <rect x="102" y="112" width="24" height="6" rx="3" class="ill-primary-strong" />
            <rect x="102" y="130" width="48" height="4" rx="2" class="ill-muted" />
            <rect x="102" y="140" width="48" height="4" rx="2" class="ill-muted" />
            <rect x="102" y="150" width="32" height="4" rx="2" class="ill-muted" />
            <rect x="102" y="166" width="20" height="5" rx="2.5" class="ill-secondary"
                fill-opacity="0.4" />
            <rect x="124" y="164" width="28" height="9" rx="4.5" class="ill-primary-strong" />
        </g>
        </g>
    </svg>
</div>
