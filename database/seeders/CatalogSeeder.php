<?php

namespace Database\Seeders;

use App\Console\Commands\SourceImport;
use App\Models\TourType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * The catalogue copied from goeurogolf.com: the three experience tiers (tour types), then the countries, packages and
 * golf courses through `source:import --no-images` (photos are added by a later `php artisan source:import`).
 * In tests only the first two packages and courses per country are imported (fast). Only missing rows are created.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $i = 0;
        foreach (SourceImport::TIERS as $slug => $name) {
            TourType::withTrashed()->firstOrCreate(['slug' => $slug], [
                'name' => $name, 'sort' => $i++, 'is_active' => true,
                'seo_title' => $name.'s', 'meta_description' => "{$name} packages from Go Euro Golf: legendary courses, hand-picked hotels and seamless planning.",
            ]);
        }

        Artisan::call('source:import', array_filter([
            '--only' => 'destinations,packages,courses,course-videos', '--no-images' => true,
            '--limit' => app()->environment('testing') ? 2 : null,
        ]));
    }
}
