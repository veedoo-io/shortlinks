<?php

namespace Tests;

trait LoadsShortlinksConfigWithEnv
{
    /**
     * Load config/shortlinks.php with one environment variable overridden,
     * then restore the variable to its previous state.
     *
     * @return array<string, mixed>
     */
    protected function loadShortlinksConfigWithEnv(string $name, string $value): array
    {
        $previous = [getenv($name), $_ENV[$name] ?? null, $_SERVER[$name] ?? null];

        putenv("$name=$value");
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;

        try {
            return require base_path('config/shortlinks.php');
        } finally {
            $previous[0] === false ? putenv($name) : putenv("$name={$previous[0]}");
            if ($previous[1] === null) {
                unset($_ENV[$name]);
            } else {
                $_ENV[$name] = $previous[1];
            }
            if ($previous[2] === null) {
                unset($_SERVER[$name]);
            } else {
                $_SERVER[$name] = $previous[2];
            }
        }
    }
}
