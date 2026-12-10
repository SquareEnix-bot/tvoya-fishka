<?php
/**
 * Prototype schedule data — single source for schedule + hero next-event + contacts hours.
 * Replace with Events CPT query later; keep helper signatures stable.
 */

if (!function_exists('fishka_get_schedule_prototype')) {
    /**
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
    function fishka_get_schedule_prototype(): array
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

if (!function_exists('fishka_get_next_event_card')) {
    /**
     * Earliest listed day/event in the prototype week (hero card).
     *
     * @return array{label: string, day: string, month: string, time: string, title: string}
     */
    function fishka_get_next_event_card(): array
    {
        $schedule = fishka_get_schedule_prototype();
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
