{{-- Campo de formulário do painel: rótulo + input + dica + erro. Ex.: <x-admin.field name="email" label="E-mail" type="email" /> --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'errorKey' => null])

@php
    $id = 'f-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $errorKey ??= str_replace(['[', ']'], ['.', ''], $name);
@endphp

<div>
    <label for="{{ $id }}" class="adm-label">{{ $label }}</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @if ($type !== 'password') value="{{ old($errorKey, $value) }}" @endif
           {{ $attributes->class(['adm-input', '!border-red-500' => $errors->has($errorKey)]) }}>
    @if ($hint)
        <p class="adm-hint">{{ $hint }}</p>
    @endif
    @error($errorKey)
        <p class="adm-error">{{ $message }}</p>
    @enderror
</div>
