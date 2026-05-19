<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EquipmentImageSeeder extends Seeder
{
    public function run(): void
    {
        $imageBySlug = [
              'betonniere-350l' => 'betonniere-350l.jpg',
              'marteau-piqueur' => 'marteau-piqueur.jpg',
              'echafaudage-6m' => 'echafaudage-6m.jpg',
              'niveuse-laser' => 'niveuse-laser.jpg',
              'niveleuse-laser' => 'niveleuse-laser.jpg',
              'tables-pliantes-x10' => 'tables-pliantes-x10.jpg',
              'chaises-napoleon-x50' => 'chaises-napoleon-x50.jpg',
              'tente-6x3m' => 'tente-6x3m.jpg',
              'videoprojecteur-hd' => 'videoprojecteur-hd.jpg',
              'systeme-sonorisation' => 'systeme-sonorisation.jpg',
              'eclairage-scene-led' => 'eclairage-scene-led.jpg',
              'tondeuse-autoportee' => 'tondeuse-autoportee.jpg',
              'tronconneuse' => 'tronconneuse.jpg',
              'laptop-hp-i7' => 'laptop-hp-i7.jpg',
              'imprimante-a3' => 'imprimante-a3.jpg',
              'remorque-750kg' => 'remorque-750kg.jpg',
        ];

        $updated = 0;

        Equipment::query()
            ->select(['id', 'name', 'image'])
            ->chunkById(100, function ($equipments) use ($imageBySlug, &$updated) {
                foreach ($equipments as $equipment) {
                        // Update if image is empty or still references the old .svg filenames
                        if (!empty($equipment->image) && !Str::endsWith($equipment->image, '.svg')) {
                            continue;
                        }

                    $slug = Str::slug($equipment->name);
                    $imageFile = $imageBySlug[$slug] ?? null;

                    if (!$imageFile) {
                        continue;
                    }

                    $equipment->image = 'equipment/seeded/' . $imageFile;
                    $equipment->save();
                    $updated++;
                }
            });

        $this->command?->info("Equipment images assigned: {$updated}");
    }
}
