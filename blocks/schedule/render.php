<?php
/**
 * @var array $attributes
 */

require_once dirname(__DIR__) . '/_shared.php';
require_once __DIR__ . '/data.php';

$schedule = fishka_get_schedule_prototype();

$eyebrow = fishka_block_attr($attributes, 'eyebrow', 'Розклад');
$title = fishka_block_attr($attributes, 'title', 'Цього тижня у клубі');
$week_label = fishka_block_attr($attributes, 'weekLabel', $schedule['week_label']);
$share_label = fishka_block_attr($attributes, 'shareLabel', 'Поділитися');
$days = $schedule['days'];

$wrapper = fishka_block_wrapper_attributes($attributes, 'home-schedule', ['id' => 'schedule']);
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
                <button class="icon-button" type="button" aria-label="<?= esc_attr__('Попередній тиждень', 'fishka'); ?>">←</button>
                <button class="icon-button" type="button" aria-label="<?= esc_attr__('Наступний тиждень', 'fishka'); ?>">→</button>
                <button class="button button--secondary" type="button"><?= esc_html($share_label); ?></button>
            </div>
        </div>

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
</section>
