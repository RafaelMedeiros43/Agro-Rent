{{-- Campos do perfil partilhados por "completar" e "editar" (RF03, RF05). Espera: $user --}}
<x-form.input name="name" label="Nome completo" :value="$user->name" maxlength="255" required autocomplete="name" />
<x-form.input name="address" label="Morada" :value="$user->address" maxlength="255" required autocomplete="street-address" />
<div class="row">
    <div class="col-sm-6">
        <x-form.input name="phone" label="Telefone" type="tel" :value="$user->phone" placeholder="912 345 678" required autocomplete="tel" />
    </div>
    <div class="col-sm-6">
        <x-form.input name="nif" label="NIF" :value="$user->nif" inputmode="numeric" maxlength="9" placeholder="9 dígitos" required />
    </div>
</div>
