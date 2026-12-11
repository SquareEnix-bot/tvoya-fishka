<?php
/**
 * @var array $attributes
 */

require_once dirname(__DIR__) . '/_shared.php';
require_once __DIR__ . '/data.php';

$schedule = fishka_get_schedule_prototype();

$eyebrow = fishka_block_attr($attributes, 'eyebrow', 'Розклад');
$title = fishka_block_attr($attributes, 'title', 'Цього тижня у клубі');
// Live CPT weeks always own the label; block attribute is a fallback for empty seed.
$week_label = !empty($schedule['week_start'])
    ? (string) $schedule['week_label']
    : fishka_block_attr($attributes, 'weekLabel', $schedule['week_label']);
if ($week_label === '' || $week_label === '5–11 серпня') {
    $week_label = (string) $schedule['week_label'];
}
$share_label = fishka_block_attr($attributes, 'shareLabel', 'Поділитися');
$days = $schedule['days'];

$week_start = $schedule['week_start'] ?? null;
if (!$week_start && class_exists('Fishka_Events_Query')) {
    $week_start = Fishka_Events_Query::resolve_week_start(fishka_get_schedule_week_start_from_request())->format('Y-m-d');
}
if (!$week_start) {
    $tz = function_exists('wp_timezone') ? wp_timezone() : new DateTimeZone('Europe/Kyiv');
    $now = new DateTimeImmutable('now', $tz);
    $dow = (int) $now->format('N');
    $monday = $dow === 1 ? $now : $now->modify('-' . ($dow - 1) . ' days');
    $week_start = $monday->format('Y-m-d');
}

$week_start_dt = new DateTimeImmutable($week_start, wp_timezone());
$prev_week = $week_start_dt->modify('-7 days')->format('Y-m-d');
$next_week = $week_start_dt->modify('+7 days')->format('Y-m-d');
$prev_url = esc_url(add_query_arg('schedule_week', $prev_week, home_url('/')) . '#schedule');
$next_url = esc_url(add_query_arg('schedule_week', $next_week, home_url('/')) . '#schedule');

$live_events = !fishka_schedule_should_use_prototype()
    && function_exists('fishka_events_can_navigate_prev')
    && function_exists('fishka_events_can_navigate_next');
$can_prev = $live_events ? fishka_events_can_navigate_prev($week_start_dt) : false;
$can_next = $live_events ? fishka_events_can_navigate_next($week_start_dt) : false;

$chevron_svg = '<svg class="icon-button__icon" viewBox="0 0 8 15" width="8" height="15" aria-hidden="true" focusable="false"><path d="M7.25 1.25 1.25 7.5l6 6.25" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$dice_svg = '<svg class="home-schedule__dice-svg" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><rect x="3.5" y="3.5" width="33" height="33" rx="4" stroke="currentColor" stroke-width="2.5"/><circle cx="12.5" cy="12.5" r="2.6" fill="currentColor"/><circle cx="27.5" cy="12.5" r="2.6" fill="currentColor"/><circle cx="20" cy="20" r="2.6" fill="currentColor"/><circle cx="12.5" cy="27.5" r="2.6" fill="currentColor"/><circle cx="27.5" cy="27.5" r="2.6" fill="currentColor"/></svg>';

$empty_title = 'Кубики ще мовчать';
$empty_text = 'На цей тиждень столів не розклали. Кинь кубик на сусідній тиждень — або заходь у клуб на ігротеку.';
$loading_label = 'Завантаження розкладу';

$wrapper = fishka_block_wrapper_attributes(
    $attributes,
    'home-schedule',
    [
        'id' => 'schedule',
        'data-week-start' => $week_start,
        'data-schedule-root' => '1',
        'data-can-prev' => $can_prev ? '1' : '0',
        'data-can-next' => $can_next ? '1' : '0',
        'data-event-close-label' => __('Close', 'fishka'),
    ]
);
?>
<section <?= $wrapper; ?>>
    <div class="container">
        <div class="section-heading home-schedule__heading">
            <div>
                <p class="eyebrow"><?= esc_html($eyebrow); ?></p>
                <h2><?= esc_html($title); ?></h2>
                <p class="home-schedule__week"><?= esc_html($week_label); ?></p>
            </div>
            <div class="home-schedule__controls">
                <a
                    class="icon-button"
                    href="<?= $prev_url; ?>"
                    data-schedule-week="<?= esc_attr($prev_week); ?>"
                    data-schedule-dir="prev"
                    aria-label="<?= esc_attr__('Попередній тиждень', 'fishka'); ?>"
                    <?php if (!$can_prev) : ?>
                        aria-disabled="true"
                        tabindex="-1"
                    <?php endif; ?>
                ><?= $chevron_svg; ?></a>
                <a
                    class="icon-button icon-button--next"
                    href="<?= $next_url; ?>"
                    data-schedule-week="<?= esc_attr($next_week); ?>"
                    data-schedule-dir="next"
                    aria-label="<?= esc_attr__('Наступний тиждень', 'fishka'); ?>"
                    <?php if (!$can_next) : ?>
                        aria-disabled="true"
                        tabindex="-1"
                    <?php endif; ?>
                ><?= $chevron_svg; ?></a>
                <button class="button button--secondary" type="button"><?= esc_html($share_label); ?></button>
            </div>
        </div>

        <div class="home-schedule__panel" data-schedule-panel>
            <div class="home-schedule__loader" data-schedule-loader hidden>
                <span class="home-schedule__dice" aria-hidden="true"><?= $dice_svg; ?></span>
                <span class="visually-hidden"><?= esc_html($loading_label); ?></span>
            </div>
            <?php if ($days === []) : ?>
                <div class="home-schedule__empty" role="status">
                    <span class="home-schedule__empty-dice" aria-hidden="true"><?= $dice_svg; ?></span>
                    <p class="home-schedule__empty-title"><?= esc_html($empty_title); ?></p>
                    <p class="home-schedule__empty-text"><?= esc_html($empty_text); ?></p>
                </div>
            <?php else : ?>
                <div class="schedule-grid">
                    <?php foreach ($days as $day) : ?>
                        <article class="schedule-day">
                            <header class="schedule-day__header">
                                <div>
                                    <p class="schedule-day__weekday"><?= esc_html($day['weekday']); ?></p>
                                    <p class="schedule-day__date"><?= esc_html($day['date']); ?></p>
                                </div>
                                <span class="schedule-day__hours"><?= esc_html($day['hours']); ?></span>
                            </header>
                            <div class="schedule-day__events">
                                <?php foreach ($day['events'] as $event) : ?>
                                    <?php
                                    $event_content = wp_kses_post(
                                        isset($event['content']) ? (string) $event['content'] : ''
                                    );
                                    $has_details = trim(wp_strip_all_tags($event_content)) !== '';
                                    ?>
                                    <div class="event-card<?= $has_details ? ' event-card--has-details' : ''; ?>">
                                        <div class="event-card__meta">
                                            <span class="event-card__time"><?= esc_html($event['time']); ?></span>
                                            <?php
                                            $event_tag = trim((string) ($event['tag'] ?? ''));
                                            $event_accent = trim((string) ($event['accent'] ?? ''));
                                            ?>
                                            <?php if ($event_tag !== '') : ?>
                                                <span class="tag"><?= esc_html($event_tag); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <h3><?= esc_html($event['title']); ?></h3>
                                        <?php if ($event_accent !== '' || $has_details) : ?>
                                            <div class="event-card__footer">
                                                <?php if ($event_accent !== '') : ?>
                                                    <span class="tag tag--accent"><?= esc_html($event_accent); ?></span>
                                                <?php endif; ?>
                                                <?php if ($has_details) : ?>
                                                    <button
                                                        type="button"
                                                        class="button button--secondary event-card__details"
                                                        data-event-open
                                                        aria-haspopup="dialog"
                                                        aria-label="<?= esc_attr(sprintf(
                                                            /* translators: %s: event title */
                                                            __('Open details: %s', 'fishka'),
                                                            (string) ($event['title'] ?? '')
                                                        )); ?>"
                                                    ><?= esc_html__('Details', 'fishka'); ?></button>
                                                    <template data-event-payload>
                                                        <?= wp_json_encode(
                                                            [
                                                                'title' => (string) ($event['title'] ?? ''),
                                                                'time' => (string) ($event['time'] ?? ''),
                                                                'tag' => $event_tag,
                                                                'accent' => $event_accent,
                                                                'content' => $event_content,
                                                            ],
                                                            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                                                        ); ?>
                                                    </template>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
