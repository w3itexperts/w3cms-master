<?php

namespace Modules\AppManager\App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Modules\AppManager\App\Exceptions\AuthorLinkedUserException;
use Modules\AppManager\App\Support\AuthorUserAccount;

class PreventAuthorUserDeletion
{
    public const USER_DELETE_ROUTE = 'admin.users.delete';

    public function handle(Request $request, Closure $next)
    {
        self::guard($request->route('id'));

        return $next($request);
    }

    public static function guard(mixed $userId): void
    {
        if ($userId === null || $userId === '') {
            return;
        }

        $user = User::query()->find($userId);
        if ($user && AuthorUserAccount::userHasAuthor($user)) {
            throw new AuthorLinkedUserException(__('appmanager::appmanager.flash_user_has_author'));
        }
    }
}
