<?php

namespace App\Http\Middleware;

use App\Models\BlockedIp;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockIpAddress
{
    /**
     * Reject requests coming from an IP that is currently blocked.
     *
     * Runs inside LogActivity so rejected requests are still recorded on the
     * Activity screen.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('ip-blocking.enabled')) {
            return $next($request);
        }

        $ip = (string) ($request->ip() ?? '');

        if ($ip === '' || $this->isWhitelisted($ip)) {
            return $next($request);
        }

        $blocked = BlockedIp::query()
            ->active()
            ->where('ip_address', $ip)
            ->first();

        if (! $blocked) {
            return $next($request);
        }

        $blocked->registerHit();

        abort(403, 'Akses dari alamat IP Anda diblokir. Hubungi administrator.');
    }

    /**
     * Whether the address may never be blocked.
     */
    protected function isWhitelisted(string $ip): bool
    {
        return in_array($ip, (array) config('ip-blocking.whitelist', []), true);
    }
}
