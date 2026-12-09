{{--
    Lista de opções com label e erro de validação.
    Uso: <x-form.select name="category_id" label="Categoria" :options="$categories" :value="$model->category_id ?? null" />
    $options é um array [valor => texto].
--}}
@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => 'Escolha…'])

<div class="mb-3">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <select name="{{ $name }}" id="{{ $name }}"
            {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($name)]) }}>
        <option value="">{{ $placeholder }}</option>
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
