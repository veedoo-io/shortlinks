<?php declare(strict_types=1);

return [
    /*
     * Shared secret for creating short links. When it is set, POST /url must
     * send the same value in the X-Shortlinks-Secret header. When it is empty,
     * the header is not checked.
     */
    'api_secret' => env('SHORTLINKS_API_SECRET'),

    /*
     * Hosts a short link may point to, comma-separated, e.g.
     * "euvsdisinfo.eu,*.euvsdisinfo.eu". "*.example.com" stands for every
     * subdomain of example.com, not for example.com itself. When the list is
     * empty, every host is accepted.
     */
    'allowed_hosts' => array_values(array_filter(array_map(
        static fn (string $host): string => strtolower(trim($host)),
        explode(',', (string) env('SHORTLINKS_ALLOWED_HOSTS', ''))
    ))),

    /*
     * How many short links one client address may create per minute.
     */
    'create_rate_limit' => filter_var(env('SHORTLINKS_CREATE_RATE_LIMIT', 30), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'default' => 30],
    ]),
];
