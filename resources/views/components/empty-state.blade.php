@props(['title', 'message' => null, 'actionLabel' => null, 'actionUrl' => null])

<div {{ $attributes->class(['empty-state']) }}>
    <h2 class="empty-state-title h3">{{ $title }}</h2>

    @if ($message)
        <p class="empty-state-message">{{ $message }}</p>
    @endif

    @if ($actionLabel && $actionUrl)
        <div class="empty-state-action">
            <a href="{{ $actionUrl }}" class="btn btn-primary">{{ $actionLabel }}</a>
        </div>
    @endif
</div>
