@props(['label', 'value', 'icon', 'cents' => null])

<x-card {{ $attributes }}>
    <div class="stat-card-body">
        <span class="stat-icon" aria-hidden="true">
            <x-icon :name="$icon" class="icon-lg" />
        </span>

        <div>
            {{-- The text is the final value. data-value (cents) is the same value for the count-up animation. --}}
            <p class="stat-value"{!! $cents !== null ? ' data-value="' . e($cents) . '"' : '' !!}>{{ $value }}</p>
            <p class="stat-label">{{ $label }}</p>
        </div>
    </div>
</x-card>
