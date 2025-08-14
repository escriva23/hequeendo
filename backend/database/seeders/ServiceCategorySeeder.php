<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ServiceCategory;

class ServiceCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ServiceCategory::create(['name' => 'Plumbing', 'slug' => 'plumbing', 'description' => 'All plumbing-related services.']);
        ServiceCategory::create(['name' => 'Electrical', 'slug' => 'electrical', 'description' => 'All electrical installation and repair services.']);
        ServiceCategory::create(['name' => 'Cleaning', 'slug' => 'cleaning', 'description' => 'Home and office cleaning services.']);
        ServiceCategory::create(['name' => 'Moving', 'slug' => 'moving', 'description' => 'Services for moving and relocation.']);
    }
}