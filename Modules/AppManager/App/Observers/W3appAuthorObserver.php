<?php

namespace Modules\AppManager\App\Observers;

use Modules\AppManager\App\Models\W3appAuthor;
use Modules\AppManager\App\Support\AuthorUserAccount;

class W3appAuthorObserver
{
    public function saving(W3appAuthor $author): void
    {
        if (! $author->isDirty('email')) {
            return;
        }

        AuthorUserAccount::assertUserEmailAvailable(
            $author->email,
            $author->user_id ? (int) $author->user_id : null
        );
    }

    public function saved(W3appAuthor $author): void
    {
        if ($author->wasRecentlyCreated || $author->wasChanged(['name', 'email'])) {
            AuthorUserAccount::syncUserFromAuthor($author);
        }
    }
}
