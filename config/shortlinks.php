<?php declare(strict_types=1);

return [
    /*
     * How many short links one client address may create per minute.
     */
    'create_rate_limit' => (int) env('SHORTLINKS_CREATE_RATE_LIMIT', 30),
];
