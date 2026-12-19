@props(['type' => 'success', 'title' => null])

@php
    throw_unless(
        in_array($type, ['success', 'error'], true),
        \InvalidArgumentException::class,
        'Unknown alert type: ' . $type,
    );

    $isError = $type === 'error';
    $title ??= $isError ? 'Something went wrong' : 'Success';
@endphp

{{-- A toast. Success disappears by itself (data-alert-auto-dismiss). Error stays until it is closed. --}}
<div data-alert @unless ($isError) data-alert-auto-dismiss @endunless
    {{ $attributes->class(['alert', 'app-alert', 'app-toast', 'alert-danger' => $isError, 'alert-success' => !$isError]) }}
    role="{{ $isError ? 'alert' : 'status' }}">
    <x-icon :name="$isError ? 'alert' : 'check-circle'" class="icon-lg app-alert-icon" />

    <div class="app-alert-message">
        <p class="app-alert-title">{{ $title }}</p>
        <p class="app-alert-text">{{ $slot }}</p>
    </div>

    <button type="button" class="app-alert-close" data-alert-close aria-label="Close message">
        <x-icon name="x" />
    </button>
</div>
