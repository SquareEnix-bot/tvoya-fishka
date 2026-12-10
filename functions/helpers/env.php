<?php

/**
 * Environment variable helpers (.env file, getenv, wp-config constants).
 */

/**
 * Read a value from the theme .env file.
 */
function fishka_get_env_value(string $key): string
{
    static $loaded = false;
    static $vars = [];

    if (!$loaded) {
        $env_file = get_template_directory() . '/.env';

        if (is_readable($env_file)) {
            $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

            if (is_array($lines)) {
                foreach ($lines as $line) {
                    $line = trim($line);

                    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                        continue;
                    }

                    [$env_key, $env_value] = array_map('trim', explode('=', $line, 2));
                    $vars[$env_key] = trim($env_value, " \t\"'");
                }
            }
        }

        $loaded = true;
    }

    return $vars[$key] ?? '';
}

/**
 * Resolve an env value: getenv → .env → FISHKA_{KEY} constant.
 */
function fishka_env(string $key, string $default = ''): string
{
    $value = (string) getenv($key);

    if ($value === '') {
        $value = fishka_get_env_value($key);
    }

    if ($value === '') {
        $constant = 'FISHKA_' . $key;

        if (defined($constant)) {
            $value = (string) constant($constant);
        }
    }

    $value = trim($value);

    return $value !== '' ? $value : $default;
}
