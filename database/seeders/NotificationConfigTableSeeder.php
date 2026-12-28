<?php

namespace Database\Seeders;

use App\Support\NotificationInstaller;
use Illuminate\Database\Seeder;
use Nwidart\Modules\Facades\Module;

/**
 * Adds the notification events and their templates (database/seeders/notification_events.php).
 * Existing event codes are skipped, so it can run again safely.
 */
class NotificationConfigTableSeeder extends Seeder
{
    public function run()
    {
        NotificationInstaller::addEvents();

        // Modules that are shipped with W3CMS and already enabled are not seeded one by one.
        foreach (Module::allEnabled() as $module) {
            NotificationInstaller::addEvents($module->getName());
        }
    }
}