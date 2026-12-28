<?php

namespace Modules\AppManager\App\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\AppManager\App\Models\W3appAuthor;

class AuthorUserAccount
{
    public const ROLE_NAME = 'Author';

    public const ROLE_GUARD = 'web';

    public const ROLE_TYPE = 'Author';

    public const ROLE_MODULE = 'AppManager';

    private static bool $syncing = false;

    /**
     * @return array{0: string, 1: string}
     */
    public static function splitName(string $fullName): array
    {
        $fullName = trim(preg_replace('/\s+/', ' ', $fullName) ?? '');
        if ($fullName === '') {
            return ['', ''];
        }
        $parts = explode(' ', $fullName, 2);

        return [$parts[0], $parts[1] ?? ''];
    }

    public static function ensureRole(): Role
    {
        $attributes = [
            'role_type' => self::ROLE_TYPE,
            'level' => 0,
        ];
        if (Schema::hasColumn('roles', 'module')) {
            $attributes['module'] = self::ROLE_MODULE;
        }
        if (Schema::hasColumn('roles', 'status')) {
            $attributes['status'] = true;
        }
        if (Schema::hasColumn('roles', 'description')) {
            $attributes['description'] = 'Marketplace author login account';
        }

        return Role::firstOrCreate(
            ['name' => self::ROLE_NAME, 'guard_name' => self::ROLE_GUARD],
            $attributes
        );
    }

    public static function assignAuthorRole(User $user, bool $replace = false): void
    {
        $role = self::ensureRole();
        if ($replace) {
            $user->roles()->sync([$role->id]);

            return;
        }
        $user->roles()->syncWithoutDetaching([$role->id]);
    }

    public static function createUser(string $name, string $email, string $password): User
    {
        $user = new User();
        self::fillUserIdentity($user, $name, $email);
        $user->password = Hash::make($password);
        $user->save();
        self::assignAuthorRole($user, true);

        return $user;
    }

    public static function updateUser(User $user, string $name, string $email, ?string $password = null): User
    {
        self::fillUserIdentity($user, $name, $email);
        if (filled($password)) {
            $user->password = Hash::make($password);
        }
        $user->save();
        self::assignAuthorRole($user, false);

        return $user;
    }

    public static function fillUserIdentity(User $user, string $name, string $email): void
    {
        $name = trim($name);
        [$firstName, $lastName] = self::splitName($name);
        $user->name = $name;
        $user->first_name = $firstName;
        $user->last_name = $lastName;
        $user->email = trim($email);
    }

    public static function syncAuthorFromUser(User $user): void
    {
        if (self::$syncing || ! Schema::hasTable('w3app_authors')) {
            return;
        }
        $author = W3appAuthor::query()->where('user_id', $user->id)->first();
        if (! $author) {
            return;
        }
        if ($author->name === $user->name && $author->email === $user->email) {
            return;
        }

        self::assertAuthorEmailAvailable($user->email, $author->id);

        self::$syncing = true;
        try {
            $author->name = $user->name;
            $author->email = $user->email;
            $author->saveQuietly();
        } finally {
            self::$syncing = false;
        }
    }

    public static function syncUserFromAuthor(W3appAuthor $author): void
    {
        if (self::$syncing || ! $author->user_id) {
            return;
        }
        $user = User::query()->find($author->user_id);
        if (! $user) {
            return;
        }
        if ($user->name === $author->name && $user->email === $author->email) {
            return;
        }

        self::assertUserEmailAvailable($author->email, $user->id);

        self::$syncing = true;
        try {
            self::fillUserIdentity($user, $author->name, $author->email);
            $user->saveQuietly();
        } finally {
            self::$syncing = false;
        }
    }

    public static function assertAuthorEmailAvailable(string $email, ?int $ignoreAuthorId = null): void
    {
        $query = W3appAuthor::query()->where('email', $email);
        if ($ignoreAuthorId) {
            $query->where('id', '!=', $ignoreAuthorId);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages([
                'email' => __('appmanager::appmanager.email_taken_by_author'),
            ]);
        }
    }

    public static function assertUserEmailAvailable(string $email, ?int $ignoreUserId = null): void
    {
        $query = User::query()->where('email', $email);
        if ($ignoreUserId) {
            $query->where('id', '!=', $ignoreUserId);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages([
                'email' => __('appmanager::appmanager.email_taken_by_user'),
            ]);
        }
    }

    public static function userHasAuthor(User $user): bool
    {
        if (! Schema::hasTable('w3app_authors')) {
            return false;
        }

        return W3appAuthor::query()->where('user_id', $user->id)->exists();
    }
}
