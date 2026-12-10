<?php
/**
 * Handwritten Ukrainian Cyrillic → Latin for URL slugs.
 *
 * Official Cabinet of Ministers map (resolution №55, 2010), position-aware
 * for є / ї / й / ю / я. No plugin — theme filter on sanitize_title.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Transliterate Ukrainian Cyrillic to Latin (UK official rules).
 */
function fishka_transliterate_uk(string $text): string
{
    $lower = [
        'а' => 'a',
        'б' => 'b',
        'в' => 'v',
        'г' => 'h',
        'ґ' => 'g',
        'д' => 'd',
        'е' => 'e',
        'ж' => 'zh',
        'з' => 'z',
        'и' => 'y',
        'і' => 'i',
        'к' => 'k',
        'л' => 'l',
        'м' => 'm',
        'н' => 'n',
        'о' => 'o',
        'п' => 'p',
        'р' => 'r',
        'с' => 's',
        'т' => 't',
        'у' => 'u',
        'ф' => 'f',
        'х' => 'kh',
        'ц' => 'ts',
        'ч' => 'ch',
        'ш' => 'sh',
        'щ' => 'shch',
        'ь' => '',
        'ъ' => '',
        "'" => '',
        'ʼ' => '',
        '’' => '',
        // Russian leftovers that may appear in mixed titles.
        'ы' => 'y',
        'э' => 'e',
    ];

    $upper = [
        'А' => 'A',
        'Б' => 'B',
        'В' => 'V',
        'Г' => 'H',
        'Ґ' => 'G',
        'Д' => 'D',
        'Е' => 'E',
        'Ж' => 'Zh',
        'З' => 'Z',
        'И' => 'Y',
        'І' => 'I',
        'К' => 'K',
        'Л' => 'L',
        'М' => 'M',
        'Н' => 'N',
        'О' => 'O',
        'П' => 'P',
        'Р' => 'R',
        'С' => 'S',
        'Т' => 'T',
        'У' => 'U',
        'Ф' => 'F',
        'Х' => 'Kh',
        'Ц' => 'Ts',
        'Ч' => 'Ch',
        'Ш' => 'Sh',
        'Щ' => 'Shch',
        'Ь' => '',
        'Ъ' => '',
        'Ы' => 'Y',
        'Э' => 'E',
    ];

    // Position-dependent (word start vs elsewhere).
    $special_lower = [
        'є' => ['ye', 'ie'],
        'ї' => ['yi', 'i'],
        'й' => ['y', 'i'],
        'ю' => ['yu', 'iu'],
        'я' => ['ya', 'ia'],
    ];
    $special_upper = [
        'Є' => ['Ye', 'Ie'],
        'Ї' => ['Yi', 'I'],
        'Й' => ['Y', 'I'],
        'Ю' => ['Yu', 'Iu'],
        'Я' => ['Ya', 'Ia'],
    ];

    $out = '';
    $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    if (!is_array($chars)) {
        return $text;
    }

    $at_word_start = true;
    foreach ($chars as $ch) {
        if (isset($special_lower[$ch])) {
            $out .= $special_lower[$ch][$at_word_start ? 0 : 1];
            $at_word_start = false;
            continue;
        }
        if (isset($special_upper[$ch])) {
            $out .= $special_upper[$ch][$at_word_start ? 0 : 1];
            $at_word_start = false;
            continue;
        }
        if (isset($lower[$ch])) {
            $out .= $lower[$ch];
            $at_word_start = false;
            continue;
        }
        if (isset($upper[$ch])) {
            $out .= $upper[$ch];
            $at_word_start = false;
            continue;
        }

        $out .= $ch;
        // Word boundary: non-letter/digit resets "start" for the next Cyrillic letter.
        $at_word_start = (bool) preg_match('/[^\p{L}\p{N}]/u', $ch);
    }

    return $out;
}

/**
 * Run UK transliteration early so sanitize_title_with_dashes sees Latin.
 *
 * @param string $title     Filtered title.
 * @param string $raw_title Raw title before accents removal.
 * @param string $context   Context (save|query|…).
 */
function fishka_sanitize_title_uk(string $title, string $raw_title = '', string $context = ''): string
{
    // Prefer raw when save-context remove_accents left garbled Cyrillic.
    $source = $title;
    if ($raw_title !== '' && preg_match('/[\p{Cyrillic}]/u', $raw_title)) {
        $source = $raw_title;
    }

    if (!preg_match('/[\p{Cyrillic}]/u', $source)) {
        return $title;
    }

    return fishka_transliterate_uk($source);
}

add_filter('sanitize_title', 'fishka_sanitize_title_uk', 9, 3);
