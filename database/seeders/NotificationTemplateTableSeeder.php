<?php

namespace Database\Seeders;

use App\Support\NotificationInstaller;
use Illuminate\Database\Seeder;

/**
 * Templates are added together with their events; kept so existing calls still work.
 */
class NotificationTemplateTableSeeder extends Seeder
{
    public function run()
    {
        NotificationInstaller::addEvents();
    }
}