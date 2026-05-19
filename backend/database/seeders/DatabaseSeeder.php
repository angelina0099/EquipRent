<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin EquipRent',
            'email' => 'admin@equiprent.ma',
            'password' => Hash::make('admin1234'),
            'role' => 'admin',
            'phone' => '+212600000000',
        ]);

        $clients = [];
        $clientData = [
            ['Karim Benali', 'karim@example.com', '+212611111111'],
            ['Sara Idrissi', 'sara@example.com', '+212622222222'],
            ['Youssef Tazi', 'youssef@example.com', '+212633333333'],
        ];

        foreach ($clientData as [$name, $email, $phone]) {
            $clients[] = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make('password'),
                'role' => 'client',
                'phone' => $phone,
            ]);
        }

        $categories = [
            [
                'name' => 'BTP & Construction',
                'icon' => 'hard-hat',
                'description' => 'Materiel pour les chantiers et la construction',
            ],
            [
                'name' => 'Evenementiel',
                'icon' => 'star',
                'description' => 'Equipements pour evenements et receptions',
            ],
            [
                'name' => 'Audiovisuel',
                'icon' => 'camera',
                'description' => 'Materiel audio, video et eclairage',
            ],
            [
                'name' => 'Jardinage',
                'icon' => 'leaf',
                'description' => 'Outils et machines pour les espaces verts',
            ],
            [
                'name' => 'Informatique',
                'icon' => 'monitor',
                'description' => 'Materiel informatique et electronique',
            ],
            [
                'name' => 'Transport',
                'icon' => 'truck',
                'description' => 'Vehicules et materiel de transport',
            ],
        ];

        $cats = [];
        foreach ($categories as $category) {
            $cats[$category['name']] = Category::create(array_merge($category, [
                'slug' => Str::slug($category['name']),
            ]));
        }

        $equipmentData = [
            ['Betonniere 350L', 'BTP & Construction', 150.00, 5, 'Altrad', 'B350', 'betonniere-350l.jpg'],
            ['Marteau piqueur', 'BTP & Construction', 80.00, 8, 'Bosch', 'GSH27', 'marteau-piqueur.jpg'],
            ['Echafaudage 6m', 'BTP & Construction', 120.00, 10, 'Layher', 'L6000', 'echafaudage-6m.jpg'],
            ['Niveleuse laser', 'BTP & Construction', 60.00, 6, 'Leica', 'Lino L6R', 'niveleuse-laser.jpg'],
            ['Tables pliantes x10', 'Evenementiel', 90.00, 20, 'Sodematub', 'TPA180', 'tables-pliantes-x10.jpg'],
            ['Chaises Napoleon x50', 'Evenementiel', 75.00, 50, 'MBC', 'CN200', 'chaises-napoleon-x50.jpg'],
            ['Tente 6x3m', 'Evenementiel', 200.00, 8, 'Raclet', 'T6x3', 'tente-6x3m.jpg'],
            ['Videoprojecteur HD', 'Audiovisuel', 180.00, 5, 'Epson', 'EB-X51', 'videoprojecteur-hd.jpg'],
            ['Systeme sonorisation', 'Audiovisuel', 250.00, 4, 'JBL', 'PRX915', 'systeme-sonorisation.jpg'],
            ['Eclairage scene LED', 'Audiovisuel', 120.00, 10, 'Chauvet', 'SlimPAR', 'eclairage-scene-led.jpg'],
            ['Tondeuse autoportee', 'Jardinage', 100.00, 3, 'Honda', 'HF2220', 'tondeuse-autoportee.jpg'],
            ['Tronconneuse', 'Jardinage', 55.00, 6, 'Husqvarna', '450', 'tronconneuse.jpg'],
            ['Laptop HP i7', 'Informatique', 80.00, 10, 'HP', 'EliteBook 840', 'laptop-hp-i7.jpg'],
            ['Imprimante A3', 'Informatique', 45.00, 5, 'Canon', 'iPF680', 'imprimante-a3.jpg'],
            ['Remorque 750kg', 'Transport', 70.00, 4, 'Lider', 'R750', 'remorque-750kg.jpg'],
        ];

        $equipments = [];
        foreach ($equipmentData as [$name, $catName, $price, $qty, $brand, $model, $image]) {
            $equipments[] = Equipment::create([
                'name' => $name,
                'category_id' => $cats[$catName]->id,
                'daily_price' => $price,
                'deposit' => $price * 3,
                'quantity' => $qty,
                'available_quantity' => $qty,
                'image' => 'equipment/seeded/' . $image,
                'brand' => $brand,
                'model_ref' => $model,
                'status' => 'available',
                'description' => "Location de {$name} - {$brand} {$model}.",
            ]);
        }

        $sampleReservations = [
            [$clients[0]->id, $equipments[0]->id, '+3 days', '+8 days', 1, 'confirmed'],
            [$clients[1]->id, $equipments[4]->id, '+5 days', '+7 days', 2, 'pending'],
            [$clients[2]->id, $equipments[7]->id, '+1 days', '+3 days', 1, 'pending'],
            [$clients[0]->id, $equipments[11]->id, '-10 days', '-7 days', 1, 'completed'],
        ];

        foreach ($sampleReservations as [$uid, $eid, $start, $end, $qty, $status]) {
            $equipment = Equipment::findOrFail($eid);
            $startDate = Carbon::now()->modify($start)->format('Y-m-d');
            $endDate = Carbon::now()->modify($end)->format('Y-m-d');
            $totalPrice = Reservation::calculateTotal($equipment, $startDate, $endDate, $qty);

            Reservation::create([
                'user_id' => $uid,
                'equipment_id' => $eid,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'quantity' => $qty,
                'total_price' => $totalPrice,
                'status' => $status,
            ]);

            if (in_array($status, ['pending', 'confirmed'], true)) {
                $equipment->decrement('available_quantity', $qty);
            }
        }

        $this->command->info('EquipRent seed completed.');
        $this->command->info('Admin: admin@equiprent.ma / admin1234');
        $this->command->info('Client: karim@example.com / password');
    }
}
