@props(['status'])

@php
    $label = match ($status) {
        'paid' => 'Paid',
        'unpaid' => 'Unpaid',
        'overdue' => 'Overdue',
        default => throw new \InvalidArgumentException('Unknown invoice status: ' . $status),
    };
@endphp

<span {{ $attributes->class(['status-badge', 'status-badge-' . $status]) }}>{{ $label }}</span>
