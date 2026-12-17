@props(['label', 'value', 'icon'])

<x-card {{ $attributes }}>
    <div class="stat-card-body">
        <span class="stat-icon" aria-hidden="true">
            <x-icon :name="$icon" class="icon-lg" />
        </span>

        <div>
            <p class="stat-value">{{ $value }}</p>
            <p class="stat-label">{{ $label }}</p>
        </div>
    </div>
</x-card>
