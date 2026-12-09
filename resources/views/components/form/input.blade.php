{{--
    Campo de texto com label e erro de validação.
    Uso: <x-form.input name="type" label="Nome" :value="$category->type ?? null" required />
    Depois de um erro, mostra o valor que o utilizador escreveu (old()).
--}}
@props(['name', 'label', 'type' => 'text', 'value' => null])

<div class="mb-3">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}" value="{{ old($name, $value) }}"
           {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
