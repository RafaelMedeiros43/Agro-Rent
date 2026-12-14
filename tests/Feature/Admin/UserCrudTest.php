<?php

namespace Tests\Feature\Admin;

use App\Enums\RentalStatus;
use App\Models\Rental;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * CRUD de utilizadores pelo admin (RF04): /admin/utilizadores.
 */
class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function roleId(string $name): int
    {
        return Role::firstOrCreate(['name' => $name])->id;
    }

    public function test_cliente_nao_acede(): void
    {
        $cliente = User::factory()->cliente()->create();

        $this->actingAs($cliente)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($cliente)->delete(route('admin.users.destroy', $this->admin))->assertForbidden();
    }

    public function test_admin_lista_e_pesquisa(): void
    {
        User::factory()->create(['name' => 'Rui Pereira']);
        User::factory()->create(['name' => 'Ana Lavradora']);

        $this->actingAs($this->admin)->get(route('admin.users.index'))
            ->assertOk()->assertSee('Rui Pereira')->assertSee('Ana Lavradora');

        $this->actingAs($this->admin)->get(route('admin.users.index', ['search' => 'Rui']))
            ->assertOk()->assertSee('Rui Pereira')->assertDontSee('Ana Lavradora');
    }

    public function test_admin_cria_utilizador_com_palavra_passe_inicial(): void
    {
        $this->actingAs($this->admin)->get(route('admin.users.create'))->assertOk()->assertSee('Palavra-passe');

        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Marta Sousa',
            'email' => 'marta@exemplo.pt',
            'role_id' => $this->roleId(Role::ADMIN),
            'password' => 'segredo123',
        ])->assertRedirect()->assertSessionHas('success');

        $marta = User::where('email', 'marta@exemplo.pt')->firstOrFail();
        $this->assertTrue($marta->isAdmin());
        $this->assertTrue(Hash::check('segredo123', $marta->password));
    }

    public function test_criar_com_dados_invalidos_nao_grava(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => '',
            'email' => $this->admin->email,
            'role_id' => 999,
            'nif' => '12',
        ])->assertSessionHasErrors(['name', 'email', 'role_id', 'nif', 'password']);

        $this->assertSame(1, User::count());
    }

    public function test_admin_ve_o_utilizador_e_os_seus_alugueres(): void
    {
        $cliente = User::factory()->create();
        $rental = Rental::factory()->for($cliente)->status(RentalStatus::Pendente)->create();

        $this->actingAs($this->admin)->get(route('admin.users.show', $cliente))
            ->assertOk()
            ->assertSee($cliente->email)
            ->assertSee($rental->machine->display_name);
    }

    public function test_admin_muda_o_papel_sem_mudar_a_palavra_passe(): void
    {
        $user = User::factory()->cliente()->create();

        $this->actingAs($this->admin)->get(route('admin.users.edit', $user))->assertOk();

        $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
            'name' => 'Nome Novo',
            'email' => $user->email,
            'role_id' => $this->roleId(Role::ADMIN),
            'nif' => $user->nif,
            'password' => '',
        ])->assertRedirect(route('admin.users.show', $user))->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Nome Novo', $user->name);
        $this->assertTrue($user->isAdmin());
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_admin_define_nova_palavra_passe(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'password' => 'novasenha123',
        ]);

        $this->assertTrue(Hash::check('novasenha123', $user->fresh()->password));
    }

    public function test_admin_remove_utilizador_sem_alugueres(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($user);
    }

    public function test_nao_remove_a_propria_conta(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.users.show', $this->admin))
            ->delete(route('admin.users.destroy', $this->admin))
            ->assertRedirect(route('admin.users.show', $this->admin))
            ->assertSessionHas('error', 'Não pode remover a sua própria conta.');

        $this->assertModelExists($this->admin);
    }

    public function test_nao_remove_utilizador_com_alugueres_e_nunca_da_500(): void
    {
        $cliente = User::factory()->create();
        Rental::factory()->for($cliente)->status(RentalStatus::Devolvido)->between('2026-11-01', '2026-11-03')->create();

        $this->actingAs($this->admin)
            ->from(route('admin.users.show', $cliente))
            ->delete(route('admin.users.destroy', $cliente))
            ->assertRedirect(route('admin.users.show', $cliente))
            ->assertSessionHas('error', 'Não é possível remover: o utilizador tem alugueres.');

        $this->assertModelExists($cliente);
    }

    public function test_menu_de_administracao_tem_utilizadores(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))->assertSee(route('admin.users.index'));
    }
}
