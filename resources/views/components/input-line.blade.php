@props(['name', 'label', 'icon', 'type' => 'text'])

<div class="auth-field">
    <div class="input-line @error($name) is-invalid @enderror">
        <label for="{{ $name }}" class="visually-hidden">{{ $label }}</label>

        <span class="input-line-icon">
            <x-icon :name="$icon" />
        </span>

        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
            placeholder="{{ $label }}" @if ($type !== 'password') value="{{ old($name) }}" @endif
            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
            {{ $attributes->merge(['class' => 'input-line-control']) }}>
    </div>

    @error($name)
        <p class="input-line-message" id="{{ $name }}-error" role="alert">{{ $message }}</p>
    @enderror
</div>
