{{-- Campos partilhados por create e edit. Espera $roles ([id => nome]); $user só existe no edit. --}}
<x-form.input name="name" label="Nome" :value="$user->name ?? null" maxlength="255" required />
<x-form.input name="email" label="Email" type="email" :value="$user->email ?? null" maxlength="255" required />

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

{{-- Ao criar: palavra-passe inicial (o utilizador pode mudá-la no perfil). Ao editar: vazia = fica a mesma. --}}
@isset($user)
    <x-form.input name="password" label="Nova palavra-passe" type="password" autocomplete="new-password" />
    <p class="form-text mt-n2 mb-3">Deixe vazio para manter a palavra-passe atual.</p>
@else
    <x-form.input name="password" label="Palavra-passe inicial" type="password" autocomplete="new-password" required />
    <p class="form-text mt-n2 mb-3">Morada, telefone e NIF podem ficar vazios: o utilizador completa-os quando entrar.</p>
@endisset
