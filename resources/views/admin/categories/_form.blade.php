{{-- Campos partilhados por create e edit. $category só existe no edit. --}}
<x-form.input name="type" label="Nome da categoria" :value="$category->type ?? null" maxlength="100" required />
<x-form.textarea name="description" label="Descrição" :value="$category->description ?? null" maxlength="1000" />
