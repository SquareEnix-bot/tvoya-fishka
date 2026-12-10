<?php
/**
 * Independent club-admin front shell (not wp-admin).
 * URL: /events-management/
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Club_Admin
{
    public const QUERY_VAR = 'fishka_club_admin';

    public const LEGACY_QUERY_VAR = 'fishka_club_admin_legacy';

    public const SLUG = 'events-management';

    public const LEGACY_SLUG = 'club-admin';

    public const REWRITE_VERSION = 2;

    public const REWRITE_OPTION = 'fishka_club_admin_rewrite_v';

    public static function init(): void
    {
        add_action('init', [self::class, 'register_rewrite'], 5);
        add_filter('query_vars', [self::class, 'query_vars']);
        add_action('template_redirect', [self::class, 'maybe_render'], 0);
        add_action('admin_menu', [self::class, 'register_wp_admin_link'], 9);
        add_action('admin_init', [self::class, 'maybe_redirect_legacy_calendar']);
    }

    public static function url(): string
    {
        return home_url('/' . self::SLUG . '/');
    }

    public static function register_rewrite(): void
    {
        add_rewrite_rule(
            '^' . self::SLUG . '/?$',
            'index.php?' . self::QUERY_VAR . '=1',
            'top'
        );
        add_rewrite_rule(
            '^' . self::LEGACY_SLUG . '/?$',
            'index.php?' . self::LEGACY_QUERY_VAR . '=1',
            'top'
        );

        $version = (int) get_option(self::REWRITE_OPTION, 0);
        if ($version < self::REWRITE_VERSION) {
            flush_rewrite_rules(false);
            update_option(self::REWRITE_OPTION, self::REWRITE_VERSION, true);
        }
    }

    /**
     * @param list<string> $vars
     * @return list<string>
     */
    public static function query_vars(array $vars): array
    {
        $vars[] = self::QUERY_VAR;
        $vars[] = self::LEGACY_QUERY_VAR;
        return $vars;
    }

    public static function register_wp_admin_link(): void
    {
        $parent = 'edit.php?post_type=' . Fishka_Events_Cpt::POST_TYPE;
        add_submenu_page(
            $parent,
            __('Club Admin', 'fishka'),
            __('Club Admin', 'fishka'),
            Fishka_Events_Roles::manage_cap(),
            'fishka-club-admin',
            [self::class, 'redirect_from_wp_admin']
        );

        // Keep Club Admin near the top of custom Events menu items.
        global $submenu;
        if (empty($submenu[$parent]) || !is_array($submenu[$parent])) {
            return;
        }

        $target = null;
        $rest = [];
        foreach ($submenu[$parent] as $item) {
            if (($item[2] ?? '') === 'fishka-club-admin') {
                $target = $item;
                continue;
            }
            $rest[] = $item;
        }
        if ($target === null) {
            return;
        }

        $out = [];
        $inserted = false;
        foreach ($rest as $index => $item) {
            $out[] = $item;
            if (!$inserted && $index === 0) {
                $out[] = $target;
                $inserted = true;
            }
        }
        if (!$inserted) {
            array_unshift($out, $target);
        }
        $submenu[$parent] = $out;
    }

    public static function redirect_from_wp_admin(): void
    {
        if (!current_user_can(Fishka_Events_Roles::manage_cap())) {
            wp_die(esc_html__('Forbidden', 'fishka'));
        }
        wp_safe_redirect(self::url());
        exit;
    }

    public static function maybe_redirect_legacy_calendar(): void
    {
        if (!is_admin()) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['page']) ? sanitize_key((string) wp_unslash($_GET['page'])) : '';
        if ($page !== 'fishka-calendar') {
            return;
        }
        if (!current_user_can(Fishka_Events_Roles::manage_cap())) {
            return;
        }
        wp_safe_redirect(self::url());
        exit;
    }

    public static function maybe_render(): void
    {
        if ((int) get_query_var(self::LEGACY_QUERY_VAR) === 1) {
            wp_safe_redirect(self::url(), 301);
            exit;
        }

        if ((int) get_query_var(self::QUERY_VAR) !== 1) {
            return;
        }

        nocache_headers();
        show_admin_bar(false);
        self::handle_login_post();
        self::handle_logout();

        $can = is_user_logged_in() && current_user_can(Fishka_Events_Roles::manage_cap());
        status_header(200);
        if ($can) {
            self::render_app();
        } else {
            self::render_login(is_user_logged_in());
        }
        exit;
    }

    private static function handle_logout(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $action = isset($_GET['fishka_logout']) ? (string) wp_unslash($_GET['fishka_logout']) : '';
        if ($action !== '1') {
            return;
        }
        check_admin_referer('fishka_club_admin_logout');
        wp_logout();
        wp_safe_redirect(self::url());
        exit;
    }

    private static function handle_login_post(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (empty($_POST['fishka_club_login'])) {
            return;
        }

        check_admin_referer('fishka_club_admin_login');

        $user_login = isset($_POST['log']) ? sanitize_text_field(wp_unslash((string) $_POST['log'])) : '';
        $password = isset($_POST['pwd']) ? (string) wp_unslash($_POST['pwd']) : '';
        $remember = !empty($_POST['rememberme']);

        $user = wp_signon(
            [
                'user_login' => $user_login,
                'user_password' => $password,
                'remember' => $remember,
            ],
            is_ssl()
        );

        if (is_wp_error($user)) {
            wp_safe_redirect(add_query_arg('login', 'failed', self::url()));
            exit;
        }

        if (!user_can($user, Fishka_Events_Roles::manage_cap())) {
            wp_logout();
            wp_safe_redirect(add_query_arg('login', 'forbidden', self::url()));
            exit;
        }

        wp_safe_redirect(self::url());
        exit;
    }

    /**
     * @return list<array{id:int,name:string,slug:string}>
     */
    private static function tag_list(): array
    {
        $tags = get_terms([
            'taxonomy' => Fishka_Events_Cpt::TAXONOMY,
            'hide_empty' => false,
        ]);
        $tag_list = [];
        if (!is_wp_error($tags)) {
            foreach ($tags as $term) {
                $tag_list[] = [
                    'id' => (int) $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                ];
            }
        }
        return $tag_list;
    }

    /**
     * @return array<string, string>
     */
    private static function i18n(): array
    {
        return [
            'today' => __('Today', 'fishka'),
            'prev' => __('Previous', 'fishka'),
            'next' => __('Next', 'fishka'),
            'backToMonth' => __('Back to month', 'fishka'),
            'newEvent' => __('New event', 'fishka'),
            'editEvent' => __('Edit event', 'fishka'),
            'title' => __('Title', 'fishka'),
            'tag' => __('Tag', 'fishka'),
            'start' => __('Start', 'fishka'),
            'end' => __('End', 'fishka'),
            'status' => __('Status', 'fishka'),
            'publish' => __('Publish', 'fishka'),
            'draft' => __('Draft', 'fishka'),
            'capacity' => __('Capacity (0 = unlimited)', 'fishka'),
            'seatsTaken' => __('Seats taken', 'fishka'),
            'signupRequired' => __('Signup required', 'fishka'),
            'forNewcomers' => __('For newcomers', 'fishka'),
            'noSignupBadge' => __('No signup (badge)', 'fishka'),
            'ctaUrl' => __('CTA URL', 'fishka'),
            'ctaLabel' => __('CTA label', 'fishka'),
            'placesNote' => __('Places note (optional)', 'fishka'),
            'save' => __('Save', 'fishka'),
            'delete' => __('Delete', 'fishka'),
            'cancel' => __('Cancel', 'fishka'),
            'loading' => __('Loading…', 'fishka'),
            'error' => __('Something went wrong.', 'fishka'),
            'confirmDelete' => __('Delete this event?', 'fishka'),
            'noTag' => __('No tag', 'fishka'),
            'clickDay' => __('Click a day to manage its schedule.', 'fishka'),
            'clickSlot' => __('Click an empty hour to create an event.', 'fishka'),
            'pickEvent' => __('Select an event or an empty hour.', 'fishka'),
            'template' => __('Template', 'fishka'),
            'noTemplate' => __('No template', 'fishka'),
            'applyTemplate' => __('Apply template', 'fishka'),
            'saveAsTemplate' => __('Save as template', 'fishka'),
            'templateName' => __('Template name', 'fishka'),
            'templateSaved' => __('Template saved.', 'fishka'),
            'confirmDeleteTemplate' => __('Delete this template?', 'fishka'),
            'deleteTemplate' => __('Delete template', 'fishka'),
            'logout' => __('Log out', 'fishka'),
            'schedule' => __('Schedule', 'fishka'),
            'brand' => __('Твоя фішка', 'fishka'),
            'clubAdmin' => __('Club Admin', 'fishka'),
        ];
    }

    private static function asset_url(string $file): string
    {
        return get_template_directory_uri() . '/functions/events/assets/club-admin/' . $file;
    }

    private static function asset_ver(string $file): string
    {
        $path = FISHKA_EVENTS_DIR . '/assets/club-admin/' . $file;
        return file_exists($path) ? (string) filemtime($path) : FISHKA_EVENTS_VERSION;
    }

    private static function render_login(bool $wrong_role): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $flag = isset($_GET['login']) ? sanitize_key((string) wp_unslash($_GET['login'])) : '';
        $error = '';
        if ($flag === 'failed') {
            $error = __('Invalid username or password.', 'fishka');
        } elseif ($flag === 'forbidden' || $wrong_role) {
            $error = __('This account cannot access Club Admin.', 'fishka');
        }

        $css = self::asset_url('app.css');
        $css_ver = self::asset_ver('app.css');
        $fonts = 'https://fonts.googleapis.com/css2?family=Golos+Text:wght@400;500;600;700&family=Unbounded:wght@400;500;600;700&display=swap';
        ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= esc_html__('Club Admin', 'fishka'); ?> — <?= esc_html(get_bloginfo('name')); ?></title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="<?= esc_url($fonts); ?>">
	<link rel="stylesheet" href="<?= esc_url($css); ?>?v=<?= esc_attr($css_ver); ?>">
</head>
<body class="fishka-club-admin fishka-club-admin--login">
	<main class="fishka-club-login">
		<div class="fishka-club-login__card">
			<p class="fishka-club-login__brand"><?= esc_html__('Твоя фішка', 'fishka'); ?></p>
			<h1 class="fishka-club-login__title"><?= esc_html__('Club Admin', 'fishka'); ?></h1>
			<p class="fishka-club-login__hint"><?= esc_html__('Sign in to manage the club schedule.', 'fishka'); ?></p>
			<?php if ($error !== '') : ?>
				<p class="fishka-club-login__error" role="alert"><?= esc_html($error); ?></p>
			<?php endif; ?>
			<form class="fishka-club-login__form" method="post" action="<?= esc_url(self::url()); ?>">
				<?php wp_nonce_field('fishka_club_admin_login'); ?>
				<input type="hidden" name="fishka_club_login" value="1">
				<label>
					<span><?= esc_html__('Username or Email', 'fishka'); ?></span>
					<input type="text" name="log" autocomplete="username" required>
				</label>
				<label>
					<span><?= esc_html__('Password', 'fishka'); ?></span>
					<input type="password" name="pwd" autocomplete="current-password" required>
				</label>
				<label class="fishka-club-login__remember">
					<input type="checkbox" name="rememberme" value="forever">
					<span><?= esc_html__('Remember me', 'fishka'); ?></span>
				</label>
				<button type="submit" class="fishka-club-btn fishka-club-btn--primary"><?= esc_html__('Log in', 'fishka'); ?></button>
			</form>
		</div>
	</main>
</body>
</html>
		<?php
    }

    private static function render_app(): void
    {
        $user = wp_get_current_user();
        $logout = wp_nonce_url(add_query_arg('fishka_logout', '1', self::url()), 'fishka_club_admin_logout');
        $css = self::asset_url('app.css');
        $js = self::asset_url('app.js');
        $css_ver = self::asset_ver('app.css');
        $js_ver = self::asset_ver('app.js');
        $fonts = 'https://fonts.googleapis.com/css2?family=Golos+Text:wght@400;500;600;700&family=Unbounded:wght@400;500;600;700&display=swap';

        $config = [
            'restUrl' => esc_url_raw(rest_url('fishka/v1/calendar')),
            'nonce' => wp_create_nonce('wp_rest'),
            'timezone' => wp_timezone_string() ?: 'Europe/Kyiv',
            'tags' => self::tag_list(),
            'templates' => Fishka_Events_Templates::all(),
            'userName' => $user->display_name ?: $user->user_login,
            'logoutUrl' => $logout,
            'i18n' => self::i18n(),
            'weekdays' => [
                __('Monday', 'fishka'),
                __('Tuesday', 'fishka'),
                __('Wednesday', 'fishka'),
                __('Thursday', 'fishka'),
                __('Friday', 'fishka'),
                __('Saturday', 'fishka'),
                __('Sunday', 'fishka'),
            ],
        ];
        ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= esc_html__('Club Admin', 'fishka'); ?> — <?= esc_html(get_bloginfo('name')); ?></title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link rel="stylesheet" href="<?= esc_url($fonts); ?>">
	<link rel="stylesheet" href="<?= esc_url($css); ?>?v=<?= esc_attr($css_ver); ?>">
	<script>
		window.fishkaClubAdmin = <?= wp_json_encode($config); ?>;
	</script>
</head>
<body class="fishka-club-admin">
	<header class="fishka-club-shell__header">
		<div class="fishka-club-shell__brand">
			<span class="fishka-club-shell__mark"><?= esc_html__('Твоя фішка', 'fishka'); ?></span>
			<span class="fishka-club-shell__product"><?= esc_html__('Club Admin', 'fishka'); ?></span>
		</div>
		<div class="fishka-club-shell__meta">
			<span class="fishka-club-shell__user"><?= esc_html($user->display_name ?: $user->user_login); ?></span>
			<a class="fishka-club-btn fishka-club-btn--ghost" href="<?= esc_url($logout); ?>"><?= esc_html__('Log out', 'fishka'); ?></a>
		</div>
	</header>
	<main class="fishka-club-shell__main">
		<p class="fishka-club-shell__hint"><?= esc_html__('Click a day to manage its schedule.', 'fishka'); ?></p>
		<div id="fishka-club-admin-app" class="fishka-calendar" aria-live="polite"></div>
	</main>
	<script src="<?= esc_url($js); ?>?v=<?= esc_attr($js_ver); ?>" defer></script>
</body>
</html>
		<?php
    }
}
