<?php
// Generic utilities (pure PHP)

function getVer($relativeFilePath = '')
{
    $relativeFilePath = trim((string) $relativeFilePath);

    if ($relativeFilePath === '') {
        return '0';
    }

    $relativeFilePath = '/' . ltrim(parse_url($relativeFilePath, PHP_URL_PATH), '/');
    $filePath = get_template_directory() . $relativeFilePath;

    if (is_file($filePath)) {
        return (string) filemtime($filePath);
    }

    return '0';
}

function cleanPhone($phone)
{
    $phoneCleaned = strip_tags($phone);
    $phoneCleaned = str_replace(
        [' ', '-', ')', '('],
        '',
        $phoneCleaned
    );

    return $phoneCleaned;
}

//Get count days between to dates
function getCountDays($date1, $date2)
{
    $date1 = date_create($date1);
    $date2 = date_create($date2);
    $interval = date_diff($date2, $date1);

    return $interval->days + 1;
}

/**
 * Get BEM "block" name from "element"
 * For example menu__item -> menu
 *
 * @param string $elementClass BEM element name
 *
 * @return string BEM block name
 */
function getBEMBlockName($elementClass)
{
    // If there is no '__', return the original class
    if (strpos($elementClass, '__') === false) {
        return trim($elementClass);
    }

    // Extract the block name from the BEM notation using regex
    preg_match('/(.+)__/', $elementClass, $matches);

    // Return the block name if found, otherwise return the original class
    return isset($matches[1]) ? trim($matches[1]) : trim($elementClass);
}

/**
 * Outputs a variable inside <pre> tags for better readability in HTML.
 *
 * Useful for debugging arrays, objects, and other complex data structures.
 * Unlike var_dump, this provides a cleaner and more human-readable format.
 *
 * @param mixed $var The variable to output (array, object, string, number, etc.)
 * @return void
 */
function dump($var) {
    echo '<pre>';
    print_r($var);
    echo '</pre>';
}

/**
 * Smarter empty check.
 * Works for strings, arrays, objects, mixed values.
 */
function not_empty($value): bool
{
    if (empty($value) && $value !== '0') {
        return false;
    }

    if (is_string($value)) {
        return trim($value) !== '';
    }

    if (is_array($value)) {
        $clean = array_filter($value, function ($v) {
            if (is_string($v)) {
                return trim($v) !== '';
            }

            return !empty($v) || $v === '0';
        });

        return !empty($clean);
    }

    if (is_object($value)) {
        return !empty((array)$value);
    }

    return true;
}

/**
 * Recursive deep not-empty check.
 * Returns true if there is at least one non-empty / non-whitespace value inside.
 */
function not_deep_empty($value): bool
{
    // Arrays: true if at least one child is not_deep_empty
    if (is_array($value)) {
        foreach ($value as $item) {
            if (not_deep_empty($item)) return true;
        }

        return false;
    }

    // Objects: treat as array
    if (is_object($value)) return not_deep_empty((array) $value);

    // Null is always empty
    if (is_null($value)) return false;

    // Strings: non-empty after trim
    if (is_string($value)) return trim($value) !== '';

    // Numbers: consider any numeric value as not empty
    if (is_numeric($value)) return true;

    // Fallback for other types (bool, resources, etc.)
    return !empty($value);
}