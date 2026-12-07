<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Production: only roles/permissions and reference data.
     * Local/testing: also the clearly labelled fictional demo catalogue.
     */
    public function run(): void
    {
        $this->call([RolesAndPermissionsSeeder::class, PlatformSeeder::class]);

        if (! app()->isProduction() && config('trivcash.demo_data_allowed') && $this->command?->confirm('Seed the FICTIONAL demo catalogue (labelled demo)?', true) !== false) {
            $this->call(DemoCatalogueSeeder::class);
        }
    }
}
