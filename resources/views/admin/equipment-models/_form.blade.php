{{-- Campos partilhados por create e edit. $equipmentModel só existe no edit. --}}
<x-form.select name="category_id" label="Categoria" :options="$categories" :value="$equipmentModel->category_id ?? null" required />
<x-form.input name="brand" label="Marca" :value="$equipmentModel->brand ?? null" maxlength="100" required />
<x-form.input name="model_name" label="Modelo" :value="$equipmentModel->model_name ?? null" maxlength="100" required />
