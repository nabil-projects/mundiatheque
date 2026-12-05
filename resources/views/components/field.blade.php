@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'id' => null])
@php($fieldId = $id ?? $name)
<div class="field">
    <label for="{{ $fieldId }}">{{ $label }} @if ($required)
            <span aria-hidden="true">*</span>
        @endif
    </label>
    @if ($type === 'textarea')
    <textarea id="{{ $fieldId }}" name="{{ $name }}" {{ $attributes }} @required($required)>{{ old($name, $value) }}</textarea>@else<input id="{{ $fieldId }}" name="{{ $name }}"
            type="{{ $type }}" @if (!in_array($type, ['password', 'file'])) value="{{ old($name, $value) }}" @endif
            {{ $attributes }} @required($required)
            @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif>
    @endif @error($name)
    <span class="field-error" id="{{ $fieldId }}-error">{{ $message }}</span>
@enderror
</div>
