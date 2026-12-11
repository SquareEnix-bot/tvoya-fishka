<?php

/**
 * WP admin list + approve/reject for table bookings.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Booking_Admin
{
    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'register_menu']);
        add_action('admin_post_fishka_booking_approve', [self::class, 'handle_approve']);
        add_action('admin_post_fishka_booking_reject', [self::class, 'handle_reject']);
    }

    public static function register_menu(): void
    {
        add_menu_page(
            __('Bookings', 'fishka'),
            __('Bookings', 'fishka'),
            Fishka_Events_Roles::manage_cap(),
            'fishka-bookings',
            [self::class, 'render_page'],
            'dashicons-tickets-alt',
            26
        );
    }

    public static function render_page(): void
    {
        if (!current_user_can(Fishka_Events_Roles::manage_cap()) && !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to manage bookings.', 'fishka'));
        }

        Fishka_Booking_Service::expire_stale_holds();
        Fishka_Booking_Schema::maybe_upgrade();
        Fishka_Booking_Seed::maybe_seed();

        $status = isset($_GET['status']) ? sanitize_key((string) wp_unslash($_GET['status'])) : '';
        $args = ['limit' => 100];
        if ($status !== '' && in_array($status, Fishka_Booking_Service::STATUSES, true)) {
            $args['status'] = $status;
        }

        $rows = Fishka_Booking_Repository::list_admin($args);
        $notice = isset($_GET['fishka_booking_notice'])
            ? sanitize_text_field((string) wp_unslash($_GET['fishka_booking_notice']))
            : '';

        $configured = Fishka_Booking_Telegram::is_configured();
        ?>
		<div class="wrap">
			<h1><?= esc_html__('Table bookings', 'fishka'); ?></h1>

			<?php if ($notice !== '') : ?>
				<div class="notice notice-success is-dismissible"><p><?= esc_html($notice); ?></p></div>
			<?php endif; ?>

			<div class="notice notice-info">
				<p>
					<?= esc_html__('Local Telegram webhook: ddev start → set TELEGRAM_* in DDEV web_environment → ddev restart → ddev share → ddev wp fishka-booking-set-webhook https://<share-host> → smoke /start in Telegram. Full steps: functions/booking/README.md (Local testing).', 'fishka'); ?>
				</p>
			</div>

			<?php if (!$configured) : ?>
				<div class="notice notice-warning">
					<p>
						<?= esc_html__('Telegram bot token is not set. Add TELEGRAM_BOT_TOKEN (and TELEGRAM_WEBHOOK_SECRET, TELEGRAM_ADMIN_CHAT_ID) to theme .env or DDEV web_environment. See functions/booking/README.md.', 'fishka'); ?>
					</p>
				</div>
			<?php endif; ?>

			<p>
				<?php foreach (array_merge(['' => __('All', 'fishka')], array_combine(Fishka_Booking_Service::STATUSES, Fishka_Booking_Service::STATUSES)) as $key => $label) : ?>
					<?php
                    $url = admin_url('admin.php?page=fishka-bookings' . ($key !== '' ? '&status=' . rawurlencode((string) $key) : ''));
                    $is_current = $status === (string) $key;
                    ?>
					<a class="<?= $is_current ? 'button button-primary' : 'button'; ?>" href="<?= esc_url($url); ?>"><?= esc_html((string) $label); ?></a>
				<?php endforeach; ?>
			</p>

			<table class="widefat striped">
				<thead>
					<tr>
						<th><?= esc_html__('ID', 'fishka'); ?></th>
						<th><?= esc_html__('Date / slot', 'fishka'); ?></th>
						<th><?= esc_html__('Table', 'fishka'); ?></th>
						<th><?= esc_html__('Players', 'fishka'); ?></th>
						<th><?= esc_html__('Telegram', 'fishka'); ?></th>
						<th><?= esc_html__('Status', 'fishka'); ?></th>
						<th><?= esc_html__('Hold until', 'fishka'); ?></th>
						<th><?= esc_html__('Actions', 'fishka'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ($rows === []) : ?>
						<tr><td colspan="8"><?= esc_html__('No bookings yet.', 'fishka'); ?></td></tr>
					<?php endif; ?>
					<?php foreach ($rows as $row) :
                        $p = Fishka_Booking_Service::present($row);
                        $slot = $p['slot_type'] === 'full_day'
                            ? __('full day', 'fishka')
                            : (substr($p['start_time'], 0, 5) . '–' . substr($p['end_time'], 0, 5));
                        $user = $p['telegram_username'] !== ''
                            ? '@' . $p['telegram_username']
                            : (string) $p['telegram_user_id'];
                        ?>
						<tr>
							<td>#<?= esc_html((string) $p['id']); ?></td>
							<td><?= esc_html($p['booking_date'] . ' · ' . $slot); ?></td>
							<td><?= esc_html($p['table_name']); ?></td>
							<td><?= esc_html((string) $p['players']); ?> / <?= esc_html((string) $p['table_capacity']); ?></td>
							<td><?= esc_html($user); ?></td>
							<td><code><?= esc_html($p['status']); ?></code></td>
							<td><?= esc_html($p['hold_expires_at'] ?? '—'); ?></td>
							<td>
								<?php if ($p['status'] === 'pending') : ?>
									<form method="post" action="<?= esc_url(admin_url('admin-post.php')); ?>" style="display:inline">
										<?php wp_nonce_field('fishka_booking_approve_' . $p['id']); ?>
										<input type="hidden" name="action" value="fishka_booking_approve" />
										<input type="hidden" name="booking_id" value="<?= esc_attr((string) $p['id']); ?>" />
										<button class="button button-primary"><?= esc_html__('Approve', 'fishka'); ?></button>
									</form>
									<form method="post" action="<?= esc_url(admin_url('admin-post.php')); ?>" style="display:inline">
										<?php wp_nonce_field('fishka_booking_reject_' . $p['id']); ?>
										<input type="hidden" name="action" value="fishka_booking_reject" />
										<input type="hidden" name="booking_id" value="<?= esc_attr((string) $p['id']); ?>" />
										<button class="button"><?= esc_html__('Reject', 'fishka'); ?></button>
									</form>
								<?php else : ?>
									—
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
    }

    public static function handle_approve(): void
    {
        self::handle_transition('approve');
    }

    public static function handle_reject(): void
    {
        self::handle_transition('reject');
    }

    private static function handle_transition(string $kind): void
    {
        if (!current_user_can(Fishka_Events_Roles::manage_cap()) && !current_user_can('manage_options')) {
            wp_die(esc_html__('Forbidden', 'fishka'));
        }

        $booking_id = isset($_POST['booking_id']) ? (int) $_POST['booking_id'] : 0;
        check_admin_referer('fishka_booking_' . $kind . '_' . $booking_id);

        $result = $kind === 'approve'
            ? Fishka_Booking_Service::approve($booking_id)
            : Fishka_Booking_Service::reject($booking_id);

        $notice = is_wp_error($result)
            ? $result->get_error_message()
            : sprintf(
                /* translators: 1: booking id, 2: status */
                __('Booking #%1$d → %2$s', 'fishka'),
                $booking_id,
                $kind === 'approve' ? 'confirmed' : 'rejected'
            );

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'fishka-bookings',
                    'fishka_booking_notice' => $notice,
                ],
                admin_url('admin.php')
            )
        );
        exit;
    }
}
