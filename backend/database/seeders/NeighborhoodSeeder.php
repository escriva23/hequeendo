<?php

namespace Database\Seeders;

use App\Models\Neighborhood;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NeighborhoodSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $neighborhoods = [
            ['name' => 'Kilimani',   'lng' => 36.7828, 'lat' => -1.2901],
            ['name' => 'Westlands',  'lng' => 36.8108, 'lat' => -1.2676],
            ['name' => 'Karen',      'lng' => 36.6859, 'lat' => -1.3197],
            ['name' => 'Lavington',  'lng' => 36.7667, 'lat' => -1.2833],
            ['name' => 'South C',    'lng' => 36.8167, 'lat' => -1.3167],
            ['name' => 'Runda',      'lng' => 36.7667, 'lat' => -1.2167],
            ['name' => 'Kileleshwa', 'lng' => 36.7833, 'lat' => -1.2833],
            ['name' => 'Upperhill',  'lng' => 36.8194, 'lat' => -1.2944],
        ];

        foreach ($neighborhoods as $neighborhood) {
            // Using DB::raw with ST_GeomFromText for proper POINT insertion
            DB::table('neighborhoods')->insert([
                'name' => $neighborhood['name'],
                'center_point' => DB::raw("ST_GeomFromText('POINT({$neighborhood['lng']} {$neighborhood['lat']})')"),
                'boundary' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}

