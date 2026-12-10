<?php

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Standing_Hours
{
    public const OPTION = 'fishka_standing_hours';
    public const DEFAULT = 'Ср і пт з 18:00 · сб–нд з 14:00';

    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'register_submenu']);
        add_action('admin_init', [self::class, 'register_settings']);
    }

    public static function get(): string
    {
        $value = get_option(self::OPTION, self::DEFAULT);
        $value = is_string($value) ? trim($value) : '';

        return $value !== '' ? $value : self::DEFAULT;
    }

    public static function register_submenu(): void
    {
        add_submenu_page(
            'edit.php?post_type=' . Fishka_Events_Cpt::POST_TYPE,
            'Години клубу',
            'Години клубу',
            'edit_posts',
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
        if (!current_user_can('edit_posts')) {
            return;
        }
        ?>
		<div class="wrap">
			<h1>Години клубу</h1>
			<p>Рядок для блоку контактів (standing hours).</p>
			<form method="post" action="options.php">
				<?php settings_fields('fishka_events_standing'); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="fishka_standing_hours">Текст</label></th>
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
				<?php submit_button('Зберегти'); ?>
			</form>
		</div>
		<?php
    }
}
