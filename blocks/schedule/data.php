<?php
/**
 * Schedule / hero / contacts data adapters.
 *
 * Live source: theme Events CPT (`functions/events/`).
 * Prototype arrays remain as fallback when no published events exist
 * (or when FISHKA_EVENTS_FORCE_PROTOTYPE is defined).
 */

if (!function_exists('fishka_uk_month_genitive')) {
    function fishka_uk_month_genitive(int $month): string
    {
        $months = [
            1 => 'січня',
            2 => 'лютого',
            3 => 'березня',
            4 => 'квітня',
            5 => 'травня',
            6 => 'червня',
            7 => 'липня',
            8 => 'серпня',
            9 => 'вересня',
            10 => 'жовтня',
            11 => 'листопада',
            12 => 'грудня',
        ];

        return $months[$month] ?? '';
    }
}

if (!function_exists('fishka_get_schedule_week_start_from_request')) {
    function fishka_get_schedule_week_start_from_request(): ?DateTimeImmutable
    {
        $raw = isset($_GET['schedule_week']) ? sanitize_text_field(wp_unslash($_GET['schedule_week'])) : '';
        if ($raw === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return null;
        }

        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $raw, wp_timezone());
        return $dt instanceof DateTimeImmutable ? $dt : null;
    }
}

if (!function_exists('fishka_schedule_should_use_prototype')) {
    function fishka_schedule_should_use_prototype(): bool
    {
        if (defined('FISHKA_EVENTS_FORCE_PROTOTYPE') && FISHKA_EVENTS_FORCE_PROTOTYPE) {
            return true;
        }

        if (defined('FISHKA_EVENTS_DISABLE_PROTOTYPE') && FISHKA_EVENTS_DISABLE_PROTOTYPE) {
            return false;
        }

        if (!function_exists('fishka_events_has_published')) {
            return true;
        }

        return !fishka_events_has_published();
    }
}

if (!function_exists('fishka_get_schedule_prototype_seed')) {
    /**
     * Hard-coded Aug sample week — fallback / seed source only.
     *
     * @return array{
     *   week_label: string,
     *   standing_hours: string,
     *   days: list<array{
     *     weekday: string,
     *     date: string,
     *     hours: string,
     *     events: list<array<string, string>>
     *   }>
     * }
     */
    function fishka_get_schedule_prototype_seed(): array
    {
        return [
            'week_label' => '5–11 серпня',
            'standing_hours' => 'Ср і пт з 18:00 · сб–нд з 14:00',
            'days' => [
                [
                    'weekday' => 'Середа',
                    'date' => '06.08',
                    'hours' => '18:15–21:00',
                    'events' => [
                        [
                            'time' => '18:15',
                            'tag' => 'Ігротека',
                            'title' => 'Відкрита ігротека',
                            'text' => 'Обираємо гру на місці та збираємо компанії.',
                            'accent' => 'Для новачків',
                            'link_label' => 'Детальніше →',
                            'link_url' => '#',
                        ],
                    ],
                ],
                [
                    'weekday' => 'П’ятниця',
                    'date' => '08.08',
                    'hours' => '18:00–22:00',
                    'events' => [
                        [
                            'time' => '18:30',
                            'tag' => 'MTG',
                            'title' => 'Friday Night Magic',
                            'text' => 'Вечір Magic: The Gathering у клубі.',
                            'places' => 'Є місця',
                            'link_label' => 'Записатися →',
                            'link_url' => '#',
                        ],
                        [
                            'time' => '18:00',
                            'tag' => 'Ігротека',
                            'title' => 'Вільні столи',
                            'text' => 'Можна приходити зі своєю грою або обрати клубну.',
                            'accent' => 'Без запису',
                            'link_label' => 'Детальніше →',
                            'link_url' => '#',
                        ],
                    ],
                ],
                [
                    'weekday' => 'Субота',
                    'date' => '09.08',
                    'hours' => '14:00–21:00',
                    'events' => [
                        [
                            'time' => '15:00',
                            'tag' => 'Настілки',
                            'title' => 'Знайомство з новими іграми',
                            'text' => 'Пояснюємо правила й одразу сідаємо грати.',
                            'accent' => 'Для новачків',
                            'link_label' => 'Детальніше →',
                            'link_url' => '#',
                        ],
                    ],
                ],
                [
                    'weekday' => 'Неділя',
                    'date' => '10.08',
                    'hours' => '14:00–20:00',
                    'events' => [
                        [
                            'time' => '14:00',
                            'tag' => 'Ігротека',
                            'title' => 'Недільна ігротека',
                            'text' => 'Спокійний день для великих і маленьких настільних ігор.',
                            'accent' => 'Без запису',
                            'link_label' => 'Детальніше →',
                            'link_url' => '#',
                        ],
                    ],
                ],
            ],
        ];
    }
}

if (!function_exists('fishka_get_schedule_prototype')) {
    /**
     * Current (or requested) week schedule. Name kept for block callers.
     *
     * @return array{
     *   week_label: string,
     *   standing_hours: string,
     *   days: list<array{
     *     weekday: string,
     *     date: string,
     *     hours: string,
     *     events: list<array<string, string>>
     *   }>,
     *   week_start?: string
     * }
     */
    function fishka_get_schedule_prototype(?DateTimeInterface $week_start = null): array
    {
        if ($week_start === null) {
            $week_start = fishka_get_schedule_week_start_from_request();
        }

        if (!fishka_schedule_should_use_prototype() && function_exists('fishka_events_get_week')) {
            $week = fishka_events_get_week($week_start);
            if (!empty($week['days']) || !fishka_schedule_should_use_prototype()) {
                // Empty CPT week still wins over prototype once Events are live.
                if (function_exists('fishka_events_get_standing_hours')) {
                    $week['standing_hours'] = fishka_events_get_standing_hours();
                }
                return $week;
            }
        }

        $seed = fishka_get_schedule_prototype_seed();
        if (function_exists('fishka_events_get_standing_hours') && !fishka_schedule_should_use_prototype()) {
            $seed['standing_hours'] = fishka_events_get_standing_hours();
        }

        return $seed;
    }
}

if (!function_exists('fishka_get_next_event_card')) {
    /**
     * Earliest upcoming CPT event, or prototype fallback.
     *
     * @return array{label: string, day: string, month: string, time: string, title: string}
     */
    function fishka_get_next_event_card(): array
    {
        if (!fishka_schedule_should_use_prototype() && function_exists('fishka_events_get_next_event_card')) {
            return fishka_events_get_next_event_card();
        }

        $schedule = fishka_get_schedule_prototype_seed();
        $day = $schedule['days'][0] ?? null;
        $event = is_array($day) ? ($day['events'][0] ?? null) : null;

        if (!$day || !$event) {
            return [
                'label' => 'Найближча зустріч',
                'day' => '',
                'month' => '',
                'time' => '',
                'title' => '',
            ];
        }

        $parts = explode('.', (string) $day['date']);
        $day_num = isset($parts[0]) ? str_pad($parts[0], 2, '0', STR_PAD_LEFT) : '';
        $month_num = isset($parts[1]) ? (int) $parts[1] : 0;
        $weekday = mb_strtolower((string) $day['weekday'], 'UTF-8');
        $month = fishka_uk_month_genitive($month_num);

        return [
            'label' => 'Найближча зустріч',
            'day' => $day_num,
            'month' => trim($month . ' / ' . $weekday, ' /'),
            'time' => (string) ($event['time'] ?? ''),
            'title' => (string) ($event['title'] ?? ''),
        ];
    }
}
