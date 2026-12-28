<?php

namespace Modules\AppManager\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AppManager\App\Support\AuthorUserAccount;

class AuthorRoleSeeder extends Seeder
{
    public function run(): void
    {
        AuthorUserAccount::ensureRole();
    }
}
