<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        if ($request->routeIs('admin.*', 'voting.*')) {
            Inertia::encryptHistory();
        }

        return [
            ...parent::share($request),
            'auth' => fn () => ['user' => $request->user()?->only('id', 'nama', 'role')],
        ];
    }
}
