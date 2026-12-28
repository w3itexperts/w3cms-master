<?php

namespace Modules\AppManager\Database\Seeders;

use Illuminate\Database\Seeder;

class AppManagerDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            AuthorRoleSeeder::class,
            W3appCatalogSeeder::class,
        ]);
    }
}
