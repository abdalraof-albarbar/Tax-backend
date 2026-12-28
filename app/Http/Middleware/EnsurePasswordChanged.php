<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// The admin gives a new account a temporary password.
// The inspector and the supervisor must change it before they use anything else.
class EnsurePasswordChanged
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // the admin is not forced for now
        $isForced = in_array($user->role, ['inspector', 'supervisor'], true);

        if ($isForced && $user->must_change_password) {
            return response()->json(['message' => 'You must change your password first'], 403);
        }

        return $next($request);
    }
}
