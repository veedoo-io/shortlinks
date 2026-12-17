<?php declare(strict_types=1);

namespace App\Http\Middleware;

use App\Helpers\ResponseUtil;
use App\Service\Url\UrlParse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictShortlinkTargets
{
    /**
     * Accept only http(s) URLs on an allowed host when an allow-list is
     * configured. Without a list the request passes unchecked.
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $allowedHosts = (array) config('shortlinks.allowed_hosts');
        $url = $request->input('url');

        // A missing or non-string url is left to the request validation.
        if ($allowedHosts === [] || !is_string($url) || $url === '') {
            return $next($request);
        }

        if (!$this->isAllowed($url, $allowedHosts)) {
            return response()->json(
                ResponseUtil::makeError('The url is not on the list of allowed hosts.'),
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        return $next($request);
    }

    /**
     * @param string $url
     * @param string[] $allowedHosts
     * @return bool
     */
    private function isAllowed(string $url, array $allowedHosts): bool
    {
        try {
            // The same parser builds the redirect target, so the host checked
            // here is the host the short link will lead to.
            $parsed = UrlParse::fromString($url);
        } catch (\InvalidArgumentException) {
            return false;
        }

        if (!in_array(strtolower($parsed->getScheme()), ['http', 'https'], true)) {
            return false;
        }

        $host = rtrim(strtolower($parsed->getHost()), '.');

        if ($host === '') {
            return false;
        }

        foreach ($allowedHosts as $allowedHost) {
            $allowedHost = rtrim(strtolower(trim((string) $allowedHost)), '.');

            if (str_starts_with($allowedHost, '*.')) {
                // "*.example.com": any subdomain, matched with the leading dot.
                if (strlen($allowedHost) > 2 && str_ends_with($host, substr($allowedHost, 1))) {
                    return true;
                }
            } elseif ($allowedHost !== '' && $host === $allowedHost) {
                return true;
            }
        }

        return false;
    }
}
