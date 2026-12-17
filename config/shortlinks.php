<?php declare(strict_types=1);

return [
    /*
     * Shared secret for creating short links. When it is set, POST /url must
     * send the same value in the X-Shortlinks-Secret header. When it is empty,
     * the header is not checked.
     */
    'api_secret' => env('SHORTLINKS_API_SECRET'),

    /*
     * How many short links one client address may create per minute.
     */
    'create_rate_limit' => (int) env('SHORTLINKS_CREATE_RATE_LIMIT', 30),
];
