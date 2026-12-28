<?php

namespace Modules\W3CPT\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;

class W3CPTDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();

        // Notification events (notification_events.php in this folder)
        \App\Support\NotificationInstaller::addEvents('W3CPT');
    }
}
