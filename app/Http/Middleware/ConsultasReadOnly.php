<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConsultasReadOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->isConsulta()) {
            return $next($request);
        }

        $routeName = (string) $request->route()?->getName();
        $isPage = str_starts_with($routeName, 'filament.admin.pages.');
        $isLivewireUpdate = str_ends_with($routeName, 'livewire.update')
            || str_ends_with($routeName, 'livewire.upload-file');
        $isLogout = str_contains($routeName, 'logout');

        if ($isPage || $isLivewireUpdate || $isLogout) {
            return $next($request);
        }

        abort(Response::HTTP_FORBIDDEN);
    }
}
