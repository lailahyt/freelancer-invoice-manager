@props(['type' => 'success'])

@php
    throw_unless(
        in_array($type, ['success', 'error'], true),
        \InvalidArgumentException::class,
        'Unknown alert type: ' . $type,
    );

    $isError = $type === 'error';
@endphp

{{-- Success disappears by itself (data-alert-auto-dismiss). Error stays until it is closed. --}}
<div data-alert @unless ($isError) data-alert-auto-dismiss @endunless
    {{ $attributes->class(['alert', 'app-alert', 'alert-danger' => $isError, 'alert-success' => !$isError]) }}
    role="{{ $isError ? 'alert' : 'status' }}">
    <div class="app-alert-message">{{ $slot }}</div>

    <button type="button" class="app-alert-close" data-alert-close aria-label="Close message">
        <x-icon name="x" />
    </button>
</div>
