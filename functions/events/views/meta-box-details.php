<?php
/**
 * @var WP_Post $post
 * @var array   $meta
 */

if (!defined('ABSPATH')) {
    exit;
}

$start_local = '';
$end_local = '';
if (!empty($meta['fishka_start_at'])) {
    $start_local = str_replace(' ', 'T', substr((string) $meta['fishka_start_at'], 0, 16));
}
if (!empty($meta['fishka_end_at'])) {
    $end_local = str_replace(' ', 'T', substr((string) $meta['fishka_end_at'], 0, 16));
}
?>
<style>
	.fishka-event-meta {
		display: grid;
		gap: 1rem;
		max-width: 40rem;
	}
	.fishka-event-meta__row {
		display: grid;
		gap: 0.35rem;
	}
	.fishka-event-meta__row--inline {
		grid-template-columns: 1fr 1fr;
		gap: 1rem;
	}
	.fishka-event-meta__checks {
		display: grid;
		gap: 0.5rem;
	}
	.fishka-event-meta label span {
		display: block;
		font-weight: 600;
		margin-bottom: 0.25rem;
	}
	.fishka-event-meta input[type="text"],
	.fishka-event-meta input[type="url"],
	.fishka-event-meta input[type="number"],
	.fishka-event-meta input[type="datetime-local"] {
		width: 100%;
		max-width: 100%;
	}
	@media (max-width: 40rem) {
		.fishka-event-meta__row--inline {
			grid-template-columns: 1fr;
		}
	}
</style>

<div class="fishka-event-meta">
	<div class="fishka-event-meta__row fishka-event-meta__row--inline">
		<label>
			<span><?= esc_html__('Start', 'fishka'); ?></span>
			<input type="datetime-local" name="fishka_start_at" value="<?= esc_attr($start_local); ?>" required>
		</label>
		<label>
			<span><?= esc_html__('End', 'fishka'); ?></span>
			<input type="datetime-local" name="fishka_end_at" value="<?= esc_attr($end_local); ?>">
		</label>
	</div>

	<div class="fishka-event-meta__row fishka-event-meta__row--inline">
		<label>
			<span><?= esc_html__('Capacity (0 = unlimited)', 'fishka'); ?></span>
			<input type="number" name="fishka_capacity" min="0" step="1" value="<?= esc_attr((string) (int) $meta['fishka_capacity']); ?>">
		</label>
		<label>
			<span><?= esc_html__('Seats taken', 'fishka'); ?></span>
			<input type="number" name="fishka_seats_taken" min="0" step="1" value="<?= esc_attr((string) (int) $meta['fishka_seats_taken']); ?>">
		</label>
	</div>

	<div class="fishka-event-meta__checks">
		<label>
			<input type="checkbox" name="fishka_signup_required" value="1" <?php checked(!empty($meta['fishka_signup_required'])); ?>>
			<?= esc_html__('Signup required', 'fishka'); ?>
		</label>
		<label>
			<input type="checkbox" name="fishka_badge_newcomer" value="1" <?php checked(!empty($meta['fishka_badge_newcomer'])); ?>>
			<?= esc_html__('For newcomers', 'fishka'); ?>
		</label>
		<label>
			<input type="checkbox" name="fishka_badge_no_signup" value="1" <?php checked(!empty($meta['fishka_badge_no_signup'])); ?>>
			<?= esc_html__('No signup (badge)', 'fishka'); ?>
		</label>
	</div>

	<div class="fishka-event-meta__row fishka-event-meta__row--inline">
		<label>
			<span><?= esc_html__('CTA URL', 'fishka'); ?></span>
			<input type="url" name="fishka_link_url" value="<?= esc_attr((string) $meta['fishka_link_url']); ?>" placeholder="#">
		</label>
		<label>
			<span><?= esc_html__('CTA label', 'fishka'); ?></span>
			<input type="text" name="fishka_link_label" value="<?= esc_attr((string) $meta['fishka_link_label']); ?>" placeholder="<?= esc_attr__('Sign up →', 'fishka'); ?>">
		</label>
	</div>

	<div class="fishka-event-meta__row">
		<label>
			<span><?= esc_html__('Places note (optional)', 'fishka'); ?></span>
			<input type="text" name="fishka_status_note" value="<?= esc_attr((string) $meta['fishka_status_note']); ?>" placeholder="<?= esc_attr__('Places available', 'fishka'); ?>">
		</label>
	</div>
</div>
