<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Machine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Criar, alterar e apagar máquinas com as suas fotografias (RF07).
 * Usado pelo controller web (Admin\MachineController) e pelo da API (Api\V1\MachineController),
 * para as duas partes fazerem exatamente o mesmo sem copiar código.
 */
class MachineService
{
    /**
     * Cria a máquina e guarda as fotografias em storage/app/public/machines.
     *
     * @param  array<string, mixed>  $data  campos validados (sem as fotografias)
     * @param  UploadedFile[]  $photos
     */
    public function create(array $data, array $photos): Machine
    {
        $data['image_paths'] = $this->storePhotos($photos);

        return Machine::create($data);
    }

    /**
     * Altera a máquina: acrescenta $newPhotos e apaga as fotografias indicadas em $removePhotos.
     *
     * @param  UploadedFile[]  $newPhotos
     * @param  string[]  $removePhotos
     */
    public function update(Machine $machine, array $data, array $newPhotos = [], array $removePhotos = []): void
    {
        // Só se removem fotografias que são mesmo desta máquina (nunca um caminho qualquer vindo do pedido)
        $toRemove = array_values(array_intersect($machine->image_paths ?? [], $removePhotos));
        $kept = array_values(array_diff($machine->image_paths ?? [], $toRemove));

        $data['image_paths'] = array_merge($kept, $this->storePhotos($newPhotos));
        $machine->update($data);

        // Os ficheiros só se apagam depois de a máquina estar gravada
        Storage::disk('public')->delete($toRemove);
    }

    /**
     * Apaga a máquina e as fotografias. Uma máquina com alugueres (de qualquer estado)
     * faz parte do histórico e não se apaga.
     */
    public function delete(Machine $machine): void
    {
        if ($machine->rentals()->exists()) {
            throw new BusinessRuleException('Não é possível remover: existem registos associados.');
        }

        $paths = $machine->image_paths ?? [];
        $machine->delete(); // as manutenções vão também (cascadeOnDelete)
        Storage::disk('public')->delete($paths);
    }

    /**
     * Guarda as fotografias no disco "public" e devolve os caminhos (ex.: machines/abc123.jpg).
     */
    private function storePhotos(array $photos): array
    {
        return array_map(fn (UploadedFile $photo) => $photo->store('machines', 'public'), $photos);
    }
}
