<?php

namespace App\Http\Middleware;

use App\Domain\Users\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = User::query()->where('api_token', $request->bearerToken())->first();
        if ($user === null) {
            abort(401);
        }
        Auth::setUser($user);

        return $next($request);
    }
}
