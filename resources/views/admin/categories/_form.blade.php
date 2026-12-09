{{-- Campos partilhados por create e edit. $category só existe no edit. --}}
<x-form.input name="type" label="Nome da categoria" :value="$category->type ?? null" maxlength="100" required />
<x-form.textarea name="description" label="Descrição" :value="$category->description ?? null" maxlength="1000" />

<div class="form-check form-switch mb-3">
    <input type="checkbox" name="is_accessory" id="is_accessory" value="1" class="form-check-input" role="switch"
           @checked(old('is_accessory', $category->is_accessory ?? false))>
    <label for="is_accessory" class="form-check-label">É um acessório / alfaia</label>
    <div class="form-text">Ex.: reboques, pulverizadores, enfardadeiras. Aparece em "Acessórios" em vez de "Máquinas".</div>
</div>
