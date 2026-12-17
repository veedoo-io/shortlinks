<?php declare(strict_types=1);

namespace App\Http\Middleware;

use App\Helpers\ResponseUtil;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyShortlinksSecret
{
    public const HEADER = 'X-Shortlinks-Secret';

    /**
     * Require the shared secret in the request header when one is configured.
     * Without a configured secret the request passes unchecked.
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('shortlinks.api_secret');

        if ($secret === '') {
            return $next($request);
        }

        $given = $request->header(self::HEADER);

        if (!is_string($given) || !hash_equals($secret, $given)) {
            return response()->json(ResponseUtil::makeError('Unauthorized'), Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
