<?php
/**
 * Shared homepage block rendering helpers.
 */

function fishka_block_attr(array $attributes, string $key, string $default = ''): string
{
    if (!isset($attributes[$key]) || $attributes[$key] === '') {
        return $default;
    }

    return is_string($attributes[$key]) ? $attributes[$key] : $default;
}

function fishka_block_wrapper_attributes(array $attributes, string $class, array $extra = []): string
{
    $args = array_merge(
        [
            'class' => $class,
        ],
        $extra
    );

    return get_block_wrapper_attributes($args);
}
