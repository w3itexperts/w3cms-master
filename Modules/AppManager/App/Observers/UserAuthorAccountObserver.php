<?php

namespace Modules\AppManager\App\Observers;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\AppManager\App\Exceptions\AuthorLinkedUserException;
use Modules\AppManager\App\Models\W3appAuthor;
use Modules\AppManager\App\Support\AuthorUserAccount;

class UserAuthorAccountObserver
{
    public function updating(User $user): void
    {
        if (! Schema::hasTable('w3app_authors') || ! $user->isDirty('email')) {
            return;
        }

        $taken = W3appAuthor::query()
            ->where('email', $user->email)
            ->where('user_id', '!=', $user->id)
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'email' => __('appmanager::appmanager.email_taken_by_author'),
            ]);
        }
    }

    public function updated(User $user): void
    {
        if ($user->wasChanged(['name', 'email'])) {
            AuthorUserAccount::syncAuthorFromUser($user);
        }
    }

    public function deleting(User $user): void
    {
        if (AuthorUserAccount::userHasAuthor($user)) {
            throw new AuthorLinkedUserException(__('appmanager::appmanager.flash_user_has_author'));
        }
    }
}
