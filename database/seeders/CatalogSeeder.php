<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\EquipmentModel;
use App\Models\Location;
use Illuminate\Database\Seeder;

/**
 * Catálogo base (Elemento B): categorias, modelos de marcas reais e localizações nos Açores.
 * Usa firstOrCreate, por isso pode correr mais do que uma vez sem duplicar nada.
 */
class CatalogSeeder extends Seeder
{
    // Categoria => [descrição, [marca => [modelos]]]
    public const CATALOG = [
        'Tratores' => [
            'Tratores agrícolas para lavoura, transporte e trabalho com alfaias.',
            [
                'John Deere' => ['5075E', '6120M', '6R 150'],
                'New Holland' => ['T5.110', 'T6.180'],
                'Kubota' => ['M5-111', 'M7-153'],
                'Fendt' => ['311 Vario', '724 Vario'],
                'Claas' => ['Arion 450', 'Axion 870'],
                'Massey Ferguson' => ['5S.115', '6S.180'],
            ],
        ],
        'Ceifeiras-debulhadoras' => [
            'Máquinas de colheita de cereais (milho, trigo, cevada).',
            [
                'John Deere' => ['T560', 'S780'],
                'New Holland' => ['CX7.90'],
                'Claas' => ['Lexion 6800', 'Trion 660'],
                'Fendt' => ['Ideal 8'],
                'Massey Ferguson' => ['Activa 7347'],
            ],
        ],
        'Pulverizadores' => [
            'Pulverizadores rebocados e suspensos para tratamentos fitossanitários.',
            [
                'John Deere' => ['M732', 'R944i'],
                'Kubota' => ['Vicon iXtrack T4'],
                'Fendt' => ['Rogator 344'],
            ],
        ],
        'Enfardadeiras' => [
            'Enfardadeiras de fardos redondos e prismáticos para feno e silagem.',
            [
                'John Deere' => ['V451R', 'C441R'],
                'New Holland' => ['Roll-Belt 150', 'BigBaler 1290'],
                'Claas' => ['Rollant 455', 'Quadrant 5300'],
                'Kubota' => ['BV5160'],
                'Massey Ferguson' => ['RB 4160V'],
            ],
        ],
        'Reboques' => [
            'Reboques basculantes e de transporte de fardos e cereal.',
            [
                'Fendt' => ['Tigo 75 XR'],
                'Claas' => ['Cargos 8500'],
                'Kubota' => ['TR 1000'],
                'New Holland' => ['TB 8000'],
            ],
        ],
        'Motocultivadores' => [
            'Motocultivadores e motoenxadas para pequenas explorações e hortas.',
            [
                'Kubota' => ['TMA35', 'TRS110'],
                'John Deere' => ['MT 60'],
                'Massey Ferguson' => ['MF 25'],
            ],
        ],
    ];

    public const LOCATIONS = [
        'Ponta Delgada', 'Ribeira Grande', 'Lagoa', 'Angra do Heroísmo', 'Horta', 'Vila do Porto',
    ];

    // Categorias que são acessórios/alfaias (rebocadas ou acopladas a um trator); as outras são máquinas
    public const ACCESSORIES = ['Pulverizadores', 'Enfardadeiras', 'Reboques'];

    public function run(): void
    {
        foreach (self::CATALOG as $type => [$description, $brands]) {
            $category = Category::firstOrCreate(
                ['type' => $type],
                ['description' => $description, 'is_accessory' => in_array($type, self::ACCESSORIES, true)]
            );

            foreach ($brands as $brand => $models) {
                foreach ($models as $modelName) {
                    EquipmentModel::firstOrCreate(
                        ['brand' => $brand, 'model_name' => $modelName],
                        ['category_id' => $category->id]
                    );
                }
            }
        }

        foreach (self::LOCATIONS as $name) {
            Location::firstOrCreate(['name' => $name]);
        }
    }
}
