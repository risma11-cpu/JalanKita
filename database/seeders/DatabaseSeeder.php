<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'jalan' => ['Jalan Berlubang', 'Aspal Retak / Terkelupas', 'Jalan Amblas', 'Bahu Jalan Rusak'],
            'jembatan' => ['Lantai Jembatan Rusak', 'Pagar Pengaman Rusak', 'Oprit Jembatan Amblas', 'Pondasi / Abutmen Rusak'],
        ];

        foreach ($categories as $type => $names) {
            foreach ($names as $name) {
                Category::firstOrCreate(['name' => $name, 'object_type' => $type]);
            }
        }
    }
}