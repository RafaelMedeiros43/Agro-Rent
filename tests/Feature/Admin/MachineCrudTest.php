<?php

namespace Tests\Feature\Admin;

use App\Enums\MachineStatus;
use App\Enums\RentalStatus;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * CRUD de máquinas pelo admin, com várias fotografias e mudança manual de estado (RF07, RF18, Elemento B).
 */
class MachineCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    // Fotografia falsa (não precisa da extensão GD)
    private function photo(string $name = 'foto.jpg'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 200, 'image/jpeg');
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'equipment_model_id' => EquipmentModel::factory()->create()->id,
            'location_id' => Location::factory()->create()->id,
            'license_plate' => 'AB-12-CD',
            'daily_price' => '150.50',
            'status' => 'disponivel',
            'photos' => [$this->photo('a.jpg'), $this->photo('b.jpg')],
        ], $overrides);
    }

    // Máquina com uma fotografia já guardada no disco falso
    private function machineWithPhoto(): Machine
    {
        $path = $this->photo('existente.jpg')->store('machines', 'public');

        return Machine::factory()->create(['image_paths' => [$path]]);
    }

    public function test_admin_sees_machines_list(): void
    {
        $machine = Machine::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.machines.index'))
            ->assertOk()
            ->assertSee($machine->license_plate)
            ->assertSee($machine->display_name);
    }

    public function test_admin_filters_list_by_plate_and_status(): void
    {
        Machine::factory()->create(['license_plate' => 'ZZ-99-ZZ']);
        Machine::factory()->status(MachineStatus::Indisponivel)->create(['license_plate' => 'YY-88-YY']);

        $this->actingAs($this->admin)->get(route('admin.machines.index', ['search' => 'ZZ-99']))
            ->assertSee('ZZ-99-ZZ')->assertDontSee('YY-88-YY');

        $this->actingAs($this->admin)->get(route('admin.machines.index', ['status' => 'indisponivel']))
            ->assertSee('YY-88-YY')->assertDontSee('ZZ-99-ZZ');
    }

    public function test_admin_creates_machine_with_two_photos(): void
    {
        $this->actingAs($this->admin)->get(route('admin.machines.create'))->assertOk();

        $this->actingAs($this->admin)
            ->post(route('admin.machines.store'), $this->validData())
            ->assertSessionHasNoErrors()
            ->assertRedirect()
            ->assertSessionHas('success');

        $machine = Machine::firstWhere('license_plate', 'AB-12-CD');
        $this->assertNotNull($machine);
        $this->assertCount(2, $machine->image_paths);
        $this->assertSame('150.50', $machine->daily_price);
        foreach ($machine->image_paths as $path) {
            Storage::disk('public')->assertExists($path);
        }
    }

    public function test_photos_are_required_on_create(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.machines.store'), $this->validData(['photos' => []]))
            ->assertSessionHasErrors('photos');

        $this->assertSame(0, Machine::count());
    }

    public function test_photo_must_be_image(): void
    {
        $pdf = UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf');

        $this->actingAs($this->admin)
            ->post(route('admin.machines.store'), $this->validData(['photos' => [$pdf]]))
            ->assertSessionHasErrors('photos.0');

        $this->assertSame(0, Machine::count());
    }

    public function test_photo_cannot_exceed_2mb(): void
    {
        $big = UploadedFile::fake()->create('grande.jpg', 3000, 'image/jpeg');

        $this->actingAs($this->admin)
            ->post(route('admin.machines.store'), $this->validData(['photos' => [$big]]))
            ->assertSessionHasErrors('photos.0');
    }

    public function test_license_plate_unique(): void
    {
        Machine::factory()->create(['license_plate' => 'AB-12-CD']);

        $this->actingAs($this->admin)
            ->post(route('admin.machines.store'), $this->validData())
            ->assertSessionHasErrors('license_plate');
    }

    public function test_admin_updates_machine_adding_and_removing_photos(): void
    {
        $machine = $this->machineWithPhoto();
        $oldPath = $machine->image_paths[0];

        $this->actingAs($this->admin)->get(route('admin.machines.edit', $machine))->assertOk();

        $this->actingAs($this->admin)
            ->put(route('admin.machines.update', $machine), [
                'equipment_model_id' => $machine->equipment_model_id,
                'location_id' => $machine->location_id,
                'license_plate' => $machine->license_plate, // a própria matrícula não conta como repetida
                'daily_price' => '99.00',
                'status' => 'disponivel',
                'photos' => [$this->photo('nova.jpg')],
                'remove_photos' => [$oldPath],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.machines.show', $machine));

        $machine->refresh();
        $this->assertSame('99.00', $machine->daily_price);
        $this->assertCount(1, $machine->image_paths);
        $this->assertNotSame($oldPath, $machine->image_paths[0]);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($machine->image_paths[0]);
    }

    public function test_machine_must_keep_at_least_one_photo(): void
    {
        $machine = $this->machineWithPhoto();

        $this->actingAs($this->admin)
            ->put(route('admin.machines.update', $machine), [
                'equipment_model_id' => $machine->equipment_model_id,
                'location_id' => $machine->location_id,
                'license_plate' => $machine->license_plate,
                'daily_price' => '99.00',
                'status' => 'disponivel',
                'remove_photos' => $machine->image_paths,
            ])
            ->assertSessionHasErrors('photos');

        Storage::disk('public')->assertExists($machine->image_paths[0]);
    }

    public function test_remove_photos_only_deletes_photos_of_this_machine(): void
    {
        $machine = $this->machineWithPhoto();
        $other = $this->machineWithPhoto();

        $this->actingAs($this->admin)->put(route('admin.machines.update', $machine), [
            'equipment_model_id' => $machine->equipment_model_id,
            'location_id' => $machine->location_id,
            'license_plate' => $machine->license_plate,
            'daily_price' => '99.00',
            'status' => 'disponivel',
            'photos' => [$this->photo()],
            'remove_photos' => [$other->image_paths[0]], // fotografia de OUTRA máquina
        ]);

        Storage::disk('public')->assertExists($other->image_paths[0]);
    }

    public function test_admin_updates_status_manually(): void
    {
        $machine = Machine::factory()->create();

        $this->actingAs($this->admin)
            ->patch(route('admin.machines.status', $machine), ['status' => 'manutencao'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(MachineStatus::Manutencao, $machine->fresh()->status);
    }

    public function test_status_must_be_valid(): void
    {
        $machine = Machine::factory()->create();

        $this->actingAs($this->admin)
            ->patch(route('admin.machines.status', $machine), ['status' => 'avariada'])
            ->assertSessionHasErrors('status');

        $this->assertSame(MachineStatus::Disponivel, $machine->fresh()->status);
    }

    public function test_admin_deletes_machine_and_its_photos(): void
    {
        $machine = $this->machineWithPhoto();
        $path = $machine->image_paths[0];

        $this->actingAs($this->admin)
            ->delete(route('admin.machines.destroy', $machine))
            ->assertRedirect(route('admin.machines.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($machine);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_cannot_delete_machine_with_rentals(): void
    {
        $machine = $this->machineWithPhoto();
        Rental::factory()->for($machine)->status(RentalStatus::Devolvido)->between('2026-11-01', '2026-11-03')->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.machines.destroy', $machine))
            ->assertRedirect()
            ->assertSessionHas('error', 'Não é possível remover: existem registos associados.');

        $this->assertModelExists($machine);
        Storage::disk('public')->assertExists($machine->image_paths[0]);
    }

    public function test_show_page_lists_rentals_of_the_machine(): void
    {
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-03-10', '2027-03-12')->create();

        $this->actingAs($this->admin)->get(route('admin.machines.show', $machine))
            ->assertOk()
            ->assertSee($machine->license_plate)
            ->assertSee('10/03/2027')
            ->assertSee('Aprovado');
    }

    public function test_cliente_cannot_manage_machines(): void
    {
        $cliente = User::factory()->cliente()->create();
        $machine = Machine::factory()->create();

        $this->actingAs($cliente)->get(route('admin.machines.index'))->assertForbidden();
        $this->actingAs($cliente)->patch(route('admin.machines.status', $machine), ['status' => 'indisponivel'])->assertForbidden();
        $this->actingAs($cliente)->delete(route('admin.machines.destroy', $machine))->assertForbidden();

        $this->assertModelExists($machine);
    }
}
