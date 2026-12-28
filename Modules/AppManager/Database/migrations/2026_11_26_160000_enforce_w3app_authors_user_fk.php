<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\AppManager\App\Support\AuthorUserAccount;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('w3app_authors') || ! Schema::hasTable('users')) {
            return;
        }

        $this->assertCompatibleColumnTypes();
        $conflicts = $this->collectConflicts();
        if ($conflicts !== []) {
            throw new RuntimeException(
                "Invalid or conflicting AppManager author user accounts. Resolve these records before migrating:\n- "
                .implode("\n- ", $conflicts)
            );
        }

        DB::transaction(function () {
            $this->repairInvalidAuthors();
        });
        $this->enforceUserIdRequired();
        $this->addUniqueAndForeignKey();
    }

    public function down(): void
    {
        if (! Schema::hasTable('w3app_authors')) {
            return;
        }

        Schema::table('w3app_authors', function (Blueprint $table) {
            if ($this->hasForeignKey('fk_w3app_authors_user')) {
                $table->dropForeign('fk_w3app_authors_user');
            }
            if ($this->hasIndex('uq_w3app_authors_user_id')) {
                $table->dropUnique('uq_w3app_authors_user_id');
            }
        });
    }

    private function assertCompatibleColumnTypes(): void
    {
        $authorUserId = $this->column('w3app_authors', 'user_id');
        $usersId = $this->column('users', 'id');
        if (! $authorUserId || ! $usersId) {
            throw new RuntimeException('Unable to inspect w3app_authors.user_id or users.id column types.');
        }

        if (! $this->isUnsignedBigint((string) $authorUserId->Type) || ! $this->isUnsignedBigint((string) $usersId->Type)) {
            throw new RuntimeException(
                'Incompatible column types for author user accounts: w3app_authors.user_id is '
                .$authorUserId->Type.' and users.id is '.$usersId->Type
                .'. Both must be BIGINT UNSIGNED before the foreign key can be added.'
            );
        }
    }

    /**
     * @return list<string>
     */
    private function collectConflicts(): array
    {
        $conflicts = [];
        $authors = DB::table('w3app_authors')->orderBy('id')->get();
        $usersById = DB::table('users')->get()->keyBy('id');
        $usersByEmail = DB::table('users')->get()->keyBy(function ($user) {
            return strtolower((string) $user->email);
        });

        $authorsByUserId = [];
        foreach ($authors as $author) {
            $userId = (int) $author->user_id;
            $linkedUser = $userId > 0 ? $usersById->get($userId) : null;
            $emailKey = strtolower((string) $author->email);
            $userByEmail = $emailKey !== '' ? $usersByEmail->get($emailKey) : null;

            if ($linkedUser) {
                $authorsByUserId[$userId][] = $author;
                if ($userByEmail && (int) $userByEmail->id !== (int) $linkedUser->id) {
                    $conflicts[] = 'Author #'.$author->id.' ('.$author->name.') email '.$author->email
                        .' belongs to user #'.$userByEmail->id.' ('.$userByEmail->email
                        .'), which is not the linked user #'.$linkedUser->id.'.';
                } elseif (! $userByEmail && strcasecmp((string) $linkedUser->email, (string) $author->email) !== 0) {
                    $conflicts[] = 'Author #'.$author->id.' ('.$author->name.') email '.$author->email
                        .' does not match linked user #'.$linkedUser->id.' email '.$linkedUser->email
                        .'. Resolve the mismatch before migrating.';
                }
                continue;
            }

            if ($userByEmail) {
                $conflicts[] = 'Author #'.$author->id.' ('.$author->name.') has invalid user_id '.$author->user_id
                    .' and email '.$author->email.' already belongs to user #'.$userByEmail->id
                    .'. The existing user will not be associated automatically.';
            }
        }

        foreach ($authorsByUserId as $userId => $group) {
            if (count($group) > 1) {
                $ids = collect($group)->pluck('id')->implode(', ');
                $conflicts[] = 'User #'.$userId.' is linked to multiple authors (IDs '.$ids
                    .'). Duplicate account ownership must be resolved manually.';
            }
        }

        return $conflicts;
    }

    private function repairInvalidAuthors(): void
    {
        $userIds = DB::table('users')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $authors = DB::table('w3app_authors')->orderBy('id')->get();

        foreach ($authors as $author) {
            $userId = (int) $author->user_id;
            if ($userId > 0 && in_array($userId, $userIds, true)) {
                continue;
            }

            $emailTaken = DB::table('users')->where('email', $author->email)->exists();
            if ($emailTaken) {
                throw new RuntimeException(
                    'Author #'.$author->id.' email '.$author->email
                    .' became unavailable before repair. Stopped without partial changes.'
                );
            }

            $this->ensureAuthorRoleRow();
            [$firstName, $lastName] = AuthorUserAccount::splitName((string) $author->name);
            $now = now();
            $newUserId = DB::table('users')->insertGetId([
                'name' => $author->name,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $author->email,
                'password' => Hash::make(Str::password(32)),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $roleId = (int) DB::table('roles')
                ->where('name', AuthorUserAccount::ROLE_NAME)
                ->where('guard_name', AuthorUserAccount::ROLE_GUARD)
                ->value('id');

            if ($roleId) {
                $exists = DB::table('model_has_roles')
                    ->where('role_id', $roleId)
                    ->where('model_id', $newUserId)
                    ->where('model_type', User::class)
                    ->exists();
                if (! $exists) {
                    DB::table('model_has_roles')->insert([
                        'role_id' => $roleId,
                        'model_id' => $newUserId,
                        'model_type' => User::class,
                    ]);
                }
            }

            DB::table('w3app_authors')->where('id', $author->id)->update([
                'user_id' => $newUserId,
                'updated_at' => $now,
            ]);
        }
    }

    private function ensureAuthorRoleRow(): void
    {
        $query = DB::table('roles')
            ->where('name', AuthorUserAccount::ROLE_NAME)
            ->where('guard_name', AuthorUserAccount::ROLE_GUARD);

        if ($query->exists()) {
            return;
        }

        $row = [
            'name' => AuthorUserAccount::ROLE_NAME,
            'guard_name' => AuthorUserAccount::ROLE_GUARD,
            'role_type' => AuthorUserAccount::ROLE_TYPE,
            'level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('roles', 'module')) {
            $row['module'] = AuthorUserAccount::ROLE_MODULE;
        }
        if (Schema::hasColumn('roles', 'status')) {
            $row['status'] = true;
        }
        if (Schema::hasColumn('roles', 'description')) {
            $row['description'] = 'Marketplace author login account';
        }

        DB::table('roles')->insert($row);
    }

    private function enforceUserIdRequired(): void
    {
        $column = $this->column('w3app_authors', 'user_id');
        if ($column && strtoupper((string) $column->Null) === 'YES') {
            DB::statement('ALTER TABLE w3app_authors MODIFY user_id BIGINT UNSIGNED NOT NULL');
        }
    }

    private function addUniqueAndForeignKey(): void
    {
        Schema::table('w3app_authors', function (Blueprint $table) {
            if (! $this->hasIndex('uq_w3app_authors_user_id')) {
                $table->unique('user_id', 'uq_w3app_authors_user_id');
            }
            if (! $this->hasForeignKey('fk_w3app_authors_user')) {
                $table->foreign('user_id', 'fk_w3app_authors_user')
                    ->references('id')
                    ->on('users')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
            }
        });
    }

    private function column(string $table, string $column): ?object
    {
        return collect(DB::select(
            'SELECT COLUMN_NAME AS Field, COLUMN_TYPE AS Type, IS_NULLABLE AS `Null`
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?',
            [$table, $column]
        ))->first();
    }

    private function isUnsignedBigint(string $type): bool
    {
        $type = strtolower($type);

        return str_contains($type, 'bigint') && str_contains($type, 'unsigned');
    }

    private function hasIndex(string $name): bool
    {
        return collect(DB::select('SHOW INDEX FROM w3app_authors'))
            ->contains(fn ($index) => ($index->Key_name ?? '') === $name);
    }

    private function hasForeignKey(string $name): bool
    {
        $rows = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND CONSTRAINT_TYPE = ?
               AND CONSTRAINT_NAME = ?',
            ['w3app_authors', 'FOREIGN KEY', $name]
        );

        return $rows !== [];
    }
};
