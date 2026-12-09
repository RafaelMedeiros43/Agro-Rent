{{-- Campos partilhados por create e edit. $maintenance só existe no edit. --}}
<div class="row">
    <div class="col-md-6">
        <x-form.input name="start_date" label="Data de início" type="date" :value="$maintenance?->start_date?->toDateString()" required />
    </div>
    <div class="col-md-6">
        <x-form.input name="end_date" label="Data de fim" type="date" :value="$maintenance?->end_date?->toDateString()" required />
    </div>
</div>
<x-form.input name="reason" label="Motivo" :value="$maintenance?->reason" maxlength="255" required />
<x-form.input name="cost" label="Custo (€)" type="number" step="0.01" min="0" :value="$maintenance?->cost" required />
