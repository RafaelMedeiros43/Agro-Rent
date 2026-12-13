{{-- Campos partilhados por create e edit. Espera $roles ([id => nome]); $user só existe no edit. --}}
<x-form.input name="name" label="Nome" :value="$user->name ?? null" maxlength="255" required />

@isset($user)
    <p class="small text-muted">Email: <strong>{{ $user->email }}</strong> (não pode ser alterado)</p>
@else
    <x-form.input name="email" label="Email" type="email" maxlength="255" required />
    <p class="form-text mt-n2 mb-3">O utilizador é criado no Auth0 e recebe um email para definir a palavra-passe.</p>
@endisset

<x-form.select name="role_id" label="Papel" :options="$roles" :value="$user->role_id ?? null" required />

<div class="row">
    <div class="col-md-12">
        <x-form.input name="address" label="Morada" :value="$user->address ?? null" maxlength="255" />
    </div>
    <div class="col-md-6">
        <x-form.input name="phone" label="Telefone" type="tel" :value="$user->phone ?? null" />
    </div>
    <div class="col-md-6">
        <x-form.input name="nif" label="NIF" :value="$user->nif ?? null" inputmode="numeric" maxlength="9" />
    </div>
</div>
