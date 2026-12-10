<?php

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Standing_Hours
{
    public const OPTION = 'fishka_standing_hours';

    /** English source default; Ukrainian via locale file when option is empty. */
    public const DEFAULT = 'Wed & Fri from 18:00 · Sat–Sun from 14:00';

    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'register_submenu']);
        add_action('admin_init', [self::class, 'register_settings']);
    }

    public static function get(): string
    {
        $value = get_option(self::OPTION, '');
        $value = is_string($value) ? trim($value) : '';

        if ($value !== '') {
            return $value;
        }

        return self::default_text();
    }

    public static function default_text(): string
    {
        return __('Wed & Fri from 18:00 · Sat–Sun from 14:00', 'fishka');
    }

    public static function register_submenu(): void
    {
        add_submenu_page(
            'edit.php?post_type=' . Fishka_Events_Cpt::POST_TYPE,
            __('Club Hours', 'fishka'),
            __('Club Hours', 'fishka'),
            Fishka_Events_Roles::manage_cap(),
            'fishka-standing-hours',
            [self::class, 'render_page']
        );
    }

    public static function register_settings(): void
    {
        register_setting(
            'fishka_events_standing',
            self::OPTION,
            [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default' => self::DEFAULT,
            ]
        );
    }

    public static function render_page(): void
    {
        if (!current_user_can(Fishka_Events_Roles::manage_cap())) {
            return;
        }
        ?>
		<div class="wrap">
			<h1><?= esc_html__('Club Hours', 'fishka'); ?></h1>
			<p><?= esc_html__('Line for the contacts block (standing hours).', 'fishka'); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields('fishka_events_standing'); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="fishka_standing_hours"><?= esc_html__('Text', 'fishka'); ?></label></th>
						<td>
							<input
								type="text"
								class="regular-text"
								id="fishka_standing_hours"
								name="<?= esc_attr(self::OPTION); ?>"
								value="<?= esc_attr(self::get()); ?>"
								style="max-width: 36rem; width: 100%;"
							>
						</td>
					</tr>
				</table>
				<?php submit_button(__('Save', 'fishka')); ?>
			</form>
		</div>
		<?php
    }
}
