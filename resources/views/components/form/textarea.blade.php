{{--
    Área de texto com label e erro de validação.
    Uso: <x-form.textarea name="description" label="Descrição" :value="$category->description ?? null" />
--}}
@props(['name', 'label', 'value' => null, 'rows' => 3])

<div class="mb-3">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <textarea name="{{ $name }}" id="{{ $name }}" rows="{{ $rows }}"
              {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
