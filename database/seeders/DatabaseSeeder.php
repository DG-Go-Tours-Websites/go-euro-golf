<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAdmin();
        $this->call([
            PagesSeeder::class,     // pages + hub pages (goeurogolf.com copy, no photos yet)
            ImageSeeder::class,     // design photos (before the catalogue: the countries link them by stem)
            CatalogSeeder::class,   // tiers, countries, packages, golf courses (goeurogolf.com copy, no photos yet)
            QuizSeeder::class,
            ContentSeeder::class,   // FAQs, reviews, blog posts
            // then `php artisan source:import` downloads the photos of the copied content (scripts/deploy.sh runs it)
        ]);
    }

    /** Admin account comes from .env only. Nothing is hard-coded. */
    private function seedAdmin(): void
    {
        $email = env('ADMIN_SEED_EMAIL');
        $password = env('ADMIN_SEED_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_SEED_EMAIL / ADMIN_SEED_PASSWORD not set in .env: no admin user created.');

            return;
        }

        AdminUser::firstOrCreate(
            ['email' => $email],
            ['name' => env('ADMIN_SEED_NAME', 'Site Admin'), 'password' => $password],
        );
    }
}
