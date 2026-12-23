{{-- $updated: the status was just changed (Mark as paid / unpaid), so the badge plays a short animation once. --}}
@props(['status', 'updated' => false])

@php
    $label = match ($status) {
        'paid' => 'Paid',
        'unpaid' => 'Unpaid',
        'overdue' => 'Overdue',
        default => throw new \InvalidArgumentException('Unknown invoice status: ' . $status),
    };
@endphp

<span {{ $attributes->class(['status-badge', 'status-badge-' . $status, 'is-updated' => $updated]) }}>{{ $label }}</span>
