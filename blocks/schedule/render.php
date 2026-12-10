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

$prev_week = (new DateTimeImmutable($week_start, wp_timezone()))->modify('-7 days')->format('Y-m-d');
$next_week = (new DateTimeImmutable($week_start, wp_timezone()))->modify('+7 days')->format('Y-m-d');
$prev_url = esc_url(add_query_arg('schedule_week', $prev_week, home_url('/')) . '#schedule');
$next_url = esc_url(add_query_arg('schedule_week', $next_week, home_url('/')) . '#schedule');
$chevron_svg = '<svg class="icon-button__icon" viewBox="0 0 8 15" width="8" height="15" aria-hidden="true" focusable="false"><path d="M7.25 1.25 1.25 7.5l6 6.25" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

$wrapper = fishka_block_wrapper_attributes(
    $attributes,
    'home-schedule',
    [
        'id' => 'schedule',
        'data-week-start' => $week_start,
        'data-schedule-root' => '1',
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
                    aria-label="<?= esc_attr__('Попередній тиждень', 'fishka'); ?>"
                ><?= $chevron_svg; ?></a>
                <a
                    class="icon-button icon-button--next"
                    href="<?= $next_url; ?>"
                    data-schedule-week="<?= esc_attr($next_week); ?>"
                    aria-label="<?= esc_attr__('Наступний тиждень', 'fishka'); ?>"
                ><?= $chevron_svg; ?></a>
                <button class="button button--secondary" type="button"><?= esc_html($share_label); ?></button>
            </div>
        </div>

        <div class="home-schedule__panel" data-schedule-panel>
            <div class="schedule-grid">
                <?php if ($days === []) : ?>
                    <p class="home-schedule__empty">Незабаром оновимо розклад</p>
                <?php endif; ?>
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
                                <div class="event-card">
                                    <div class="event-card__meta">
                                        <span class="event-card__time"><?= esc_html($event['time']); ?></span>
                                        <span class="tag"><?= esc_html($event['tag']); ?></span>
                                    </div>
                                    <h3><?= esc_html($event['title']); ?></h3>
                                    <p><?= esc_html($event['text']); ?></p>
                                    <div class="event-card__footer">
                                        <?php if (!empty($event['accent'])) : ?>
                                            <span class="tag tag--accent"><?= esc_html($event['accent']); ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($event['places'])) : ?>
                                            <span class="event-card__places"><?= esc_html($event['places']); ?></span>
                                        <?php endif; ?>
                                        <a href="<?= esc_url($event['link_url']); ?>"><?= esc_html($event['link_label']); ?></a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
