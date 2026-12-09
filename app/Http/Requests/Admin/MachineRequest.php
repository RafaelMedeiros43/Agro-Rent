<?php

namespace App\Http\Requests\Admin;

use App\Enums\MachineStatus;
use App\Models\Machine;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validação de criar/editar uma máquina com fotografias (RF07).
 * Criar: pelo menos 1 fotografia. Editar: as fotografias novas são acrescentadas e as
 * indicadas em remove_photos são apagadas, mas a máquina fica sempre com pelo menos uma.
 */
class MachineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $machine = $this->route('machine'); // null ao criar

        return [
            'equipment_model_id' => ['required', 'integer', 'exists:equipment_models,id'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'license_plate' => ['required', 'string', 'max:20', Rule::unique('machines', 'license_plate')->ignore($machine)],
            'daily_price' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'status' => ['required', Rule::enum(MachineStatus::class)],
            'photos' => $machine ? ['nullable', 'array'] : ['required', 'array', 'min:1'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // até 2 MB cada
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['string'],
        ];
    }

    /**
     * Ao editar: verifica que não se removem todas as fotografias sem pôr nenhuma nova.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $machine = $this->route('machine');
                if (! $machine instanceof Machine) {
                    return;
                }

                $remaining = array_diff($machine->image_paths ?? [], (array) $this->input('remove_photos', []));
                $newPhotos = (array) $this->file('photos', []);

                if (count($remaining) + count($newPhotos) === 0) {
                    $validator->errors()->add('photos', 'A máquina tem de ter pelo menos uma fotografia.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'equipment_model_id' => 'modelo',
            'location_id' => 'localização',
            'license_plate' => 'matrícula',
            'daily_price' => 'preço diário',
            'status' => 'estado',
            'photos' => 'fotografias',
            'photos.*' => 'fotografia',
        ];
    }

    public function messages(): array
    {
        return [
            'photos.required' => 'Escolha pelo menos uma fotografia.',
            'photos.min' => 'Escolha pelo menos uma fotografia.',
            'photos.*.image' => 'Cada ficheiro tem de ser uma imagem.',
            'photos.*.mimes' => 'As fotografias têm de ser JPG, PNG ou WEBP.',
            'photos.*.max' => 'Cada fotografia pode ter no máximo 2 MB.',
        ];
    }
}
