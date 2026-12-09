{{-- Campos partilhados por create e edit. $machine só existe no edit. --}}
<div class="row">
    <div class="col-md-6">
        <x-form.select name="equipment_model_id" label="Modelo" :options="$equipmentModels" :value="$machine->equipment_model_id ?? null" required />
    </div>
    <div class="col-md-6">
        <x-form.select name="location_id" label="Localização" :options="$locations" :value="$machine->location_id ?? null" required />
    </div>
    <div class="col-md-4">
        <x-form.input name="license_plate" label="Matrícula" :value="$machine->license_plate ?? null" placeholder="AA-00-AA" maxlength="20" required />
    </div>
    <div class="col-md-4">
        <x-form.input name="daily_price" label="Preço diário (€)" type="number" step="0.01" min="0.01" :value="$machine->daily_price ?? null" required />
    </div>
    <div class="col-md-4">
        <x-form.select name="status" label="Estado" :options="$statuses" :value="$machine->status->value ?? 'disponivel'" required />
    </div>
</div>

{{-- Fotografias novas (no edit são acrescentadas às que já existem) --}}
<div class="mb-3">
    <label for="photos" class="form-label">{{ isset($machine) ? 'Acrescentar fotografias' : 'Fotografias' }}</label>
    <input type="file" name="photos[]" id="photos" multiple accept=".jpg,.jpeg,.png,.webp"
           class="form-control @if ($errors->has('photos') || $errors->has('photos.*')) is-invalid @endif">
    <div class="form-text">JPG, PNG ou WEBP, até 2 MB cada. Pode escolher várias.</div>
    @error('photos')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    @foreach ($errors->get('photos.*') as $messages)
        @foreach ($messages as $message)
            <div class="invalid-feedback">{{ $message }}</div>
        @endforeach
    @endforeach
</div>
