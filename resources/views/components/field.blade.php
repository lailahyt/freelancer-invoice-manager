@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'rows' => 3])

@php
    $hasError = $errors->has($name);
    $describedBy = trim(($help ? $name . '-help ' : '') . ($hasError ? $name . '-error' : ''));
@endphp

<div class="field">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>

    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}"
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            {{ $attributes->class(['form-control', 'is-invalid' => $hasError]) }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
            @if ($type !== 'file') value="{{ old($name, $value) }}" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            {{ $attributes->class(['form-control', 'is-invalid' => $hasError]) }}>
    @endif

    @if ($help)
        <p class="field-help" id="{{ $name }}-help">{{ $help }}</p>
    @endif

    @if ($hasError)
        <p class="field-error" id="{{ $name }}-error" role="alert">{{ $errors->first($name) }}</p>
    @endif
</div>
