<?php

namespace Modules\AppManager\App\Exceptions;

use RuntimeException;

class AuthorLinkedUserException extends RuntimeException
{
    public function render($request)
    {
        $message = $this->getMessage() !== ''
            ? $this->getMessage()
            : __('appmanager::appmanager.flash_user_has_author');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 422);
        }

        return redirect()->back()->with('error', $message);
    }
}
