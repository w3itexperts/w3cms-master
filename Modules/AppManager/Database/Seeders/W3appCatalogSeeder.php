<?php

namespace Modules\AppManager\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appAuthor;
use Modules\AppManager\App\Models\W3appVersion;
use Modules\AppManager\App\Support\AuthorUserAccount;
use Modules\AppManager\App\Support\W3appSchema;

class W3appCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $authorEmail = 'admin@appmanager.demo';
        $user = User::query()->where('email', $authorEmail)->first();
        if ($user && $this->userIsAdministrator($user)) {
            return;
        }

        if (! $user) {
            $user = AuthorUserAccount::createUser('Admin', $authorEmail, Str::password(32));
        } else {
            AuthorUserAccount::assignAuthorRole($user, false);
        }

        $authorAttributes = [
            'name' => 'Admin',
            'user_id' => $user->id,
            'author_type' => 'w3cms',
            'verification_status' => 'verified',
            'status' => 'active',
        ];

        $author = W3appAuthor::query()->firstOrCreate(
            ['email' => $authorEmail],
            $authorAttributes,
        );

        if ((int) $author->user_id !== (int) $user->id) {
            $linked = User::query()->find($author->user_id);
            if (! $linked || $this->userIsAdministrator($linked)) {
                $author->user_id = $user->id;
                $author->name = $author->name ?: 'Admin';
                $author->save();
            }
        }

        $samples = [
            [
                'code' => 'W3APP-BUSINESS-CORE',
                'title' => 'Business Core',
                'slug' => 'business-core',
                'type' => 'M',
                'status' => 'L',
                'technology_platform' => 'L',
                'excerpt' => 'Core business tools for W3CMS.',
            ],
            [
                'code' => 'W3APP-CRYPTOZONE',
                'title' => 'CryptoZone',
                'slug' => 'cryptozone',
                'type' => 'T',
                'status' => 'L',
                'technology_platform' => 'L',
                'excerpt' => 'Crypto and fintech website theme.',
            ],
            [
                'code' => 'W3APP-ADMINPRO',
                'title' => 'AdminPro',
                'slug' => 'adminpro',
                'type' => 'A',
                'status' => 'TM',
                'technology_platform' => 'L',
                'excerpt' => 'Modern admin dashboard theme.',
            ],
        ];

        foreach ($samples as $row) {
            $payload = array_merge($row, [
                'author_id' => $author->id,
                'description' => '<p>'.e($row['excerpt']).'</p>',
                'keywords' => 'w3cms,marketplace',
                'feature_tags' => 'catalog,demo',
                'is_core' => $row['type'] === 'M',
                'is_featured' => true,
                'launching_date' => now()->subMonths(2)->toDateString(),
            ]);
            if (! W3appSchema::hasExcerpt()) {
                unset($payload['excerpt']);
            }

            $w3app = W3app::query()->updateOrCreate(['code' => $row['code']], $payload);

            W3appVersion::query()->updateOrCreate(
                ['w3app_id' => $w3app->id, 'version' => '1.0.0'],
                [
                    'release_type' => 'major',
                    'development_status' => $row['status'],
                    'release_status' => 1,
                ],
            );
        }
    }

    private function userIsAdministrator(User $user): bool
    {
        return $user->hasRole(config('constants.roles.admin'))
            || $user->hasRole('Admin')
            || $user->hasRole('Super Admin');
    }
}
