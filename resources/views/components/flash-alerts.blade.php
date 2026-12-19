@php
    // One toast at a time. An error wins over a success message.
    // "status" is the key the login pages use for a success message.
    $error = session('error');
    $success = session('success') ?? session('status');
@endphp

@if ($error || $success)
    <div class="toast-region">
        @if ($error)
            <x-alert type="error">{{ $error }}</x-alert>
        @else
            <x-alert type="success">{{ $success }}</x-alert>
        @endif
    </div>
@endif
