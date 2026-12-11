<?php

if (!defined('ABSPATH')) {
    exit;
}

final class Fishka_Events_Calendar_Rest
{
    public const NAMESPACE = 'fishka/v1';

    public static function init(): void
    {
        add_action('rest_api_init', [self::class, 'register_routes']);
    }

    public static function register_routes(): void
    {
        register_rest_route(self::NAMESPACE, '/calendar/events', [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [self::class, 'list_events'],
                'permission_callback' => [self::class, 'can_manage'],
                'args' => [
                    'start' => [
                        'required' => true,
                        'type' => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                    'end' => [
                        'required' => true,
                        'type' => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                ],
            ],
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [self::class, 'create_event'],
                'permission_callback' => [self::class, 'can_manage'],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/calendar/events/(?P<id>\d+)', [
            [
                'methods' => WP_REST_Server::EDITABLE,
                'callback' => [self::class, 'update_event'],
                'permission_callback' => [self::class, 'can_manage'],
                'args' => [
                    'id' => [
                        'required' => true,
                        'type' => 'integer',
                    ],
                ],
            ],
            [
                'methods' => WP_REST_Server::DELETABLE,
                'callback' => [self::class, 'delete_event'],
                'permission_callback' => [self::class, 'can_manage'],
                'args' => [
                    'id' => [
                        'required' => true,
                        'type' => 'integer',
                    ],
                ],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/calendar/templates', [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [self::class, 'list_templates'],
                'permission_callback' => [self::class, 'can_manage'],
            ],
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [self::class, 'save_template'],
                'permission_callback' => [self::class, 'can_manage'],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/calendar/templates/(?P<id>[a-zA-Z0-9_-]+)', [
            [
                'methods' => WP_REST_Server::DELETABLE,
                'callback' => [self::class, 'delete_template'],
                'permission_callback' => [self::class, 'can_manage'],
                'args' => [
                    'id' => [
                        'required' => true,
                        'type' => 'string',
                        'sanitize_callback' => 'sanitize_key',
                    ],
                ],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/calendar/tags', [
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [self::class, 'create_tag'],
                'permission_callback' => [self::class, 'can_manage_tags'],
            ],
        ]);
    }

    public static function can_manage_tags(): bool
    {
        return current_user_can(Fishka_Events_Roles::manage_cap())
            && current_user_can('edit_fishka_event_tags');
    }

    public static function create_tag(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = $request->get_params();
        }

        $name = isset($params['name']) ? sanitize_text_field((string) $params['name']) : '';
        if ($name === '') {
            return new WP_Error('fishka_tag_name', __('Tag name is required.', 'fishka'), ['status' => 400]);
        }

        $existing = term_exists($name, Fishka_Events_Cpt::TAXONOMY);
        if (is_array($existing) && !empty($existing['term_id'])) {
            $term = get_term((int) $existing['term_id'], Fishka_Events_Cpt::TAXONOMY);
            if ($term instanceof WP_Term) {
                return new WP_REST_Response(
                    [
                        'id' => (int) $term->term_id,
                        'name' => $term->name,
                        'slug' => $term->slug,
                        'existing' => true,
                    ],
                    200
                );
            }
        }

        $created = wp_insert_term($name, Fishka_Events_Cpt::TAXONOMY);
        if (is_wp_error($created)) {
            return $created;
        }

        $term = get_term((int) $created['term_id'], Fishka_Events_Cpt::TAXONOMY);
        if (!$term instanceof WP_Term) {
            return new WP_Error('fishka_tag_missing', __('Tag not found after create.', 'fishka'), ['status' => 500]);
        }

        return new WP_REST_Response(
            [
                'id' => (int) $term->term_id,
                'name' => $term->name,
                'slug' => $term->slug,
                'existing' => false,
            ],
            201
        );
    }

    public static function list_templates(): WP_REST_Response
    {
        return new WP_REST_Response(['templates' => Fishka_Events_Templates::all()], 200);
    }

    public static function save_template(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = $request->get_params();
        }

        $saved = Fishka_Events_Templates::save(is_array($params) ? $params : []);
        if (is_wp_error($saved)) {
            return $saved;
        }

        return new WP_REST_Response($saved, 201);
    }

    public static function delete_template(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $id = sanitize_key((string) $request['id']);
        if ($id === '' || !Fishka_Events_Templates::delete($id)) {
            return new WP_Error('fishka_template_missing', __('Template not found.', 'fishka'), ['status' => 404]);
        }

        return new WP_REST_Response(['deleted' => true, 'id' => $id], 200);
    }

    public static function can_manage(): bool
    {
        return current_user_can(Fishka_Events_Roles::manage_cap());
    }

    public static function list_events(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $start = self::parse_day($request->get_param('start'), false);
        $end = self::parse_day($request->get_param('end'), true);

        if (!$start || !$end) {
            return new WP_Error('fishka_bad_range', __('Invalid date range.', 'fishka'), ['status' => 400]);
        }

        $query = new WP_Query([
            'post_type' => Fishka_Events_Cpt::POST_TYPE,
            'post_status' => ['publish', 'draft', 'future', 'private'],
            'posts_per_page' => -1,
            'orderby' => 'meta_value',
            'order' => 'ASC',
            'meta_key' => 'fishka_start_at',
            'meta_type' => 'DATETIME',
            'meta_query' => [
                [
                    'key' => 'fishka_start_at',
                    'value' => [
                        $start->format('Y-m-d H:i:s'),
                        $end->format('Y-m-d H:i:s'),
                    ],
                    'compare' => 'BETWEEN',
                    'type' => 'DATETIME',
                ],
            ],
            'no_found_rows' => true,
        ]);

        $items = [];
        foreach ($query->posts as $post) {
            if ($post instanceof WP_Post) {
                $items[] = self::serialize_event($post);
            }
        }

        return new WP_REST_Response(['events' => $items], 200);
    }

    public static function create_event(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $payload = self::payload_from_request($request);
        if (is_wp_error($payload)) {
            return $payload;
        }

        $status = $payload['status'];
        $post_id = wp_insert_post(
            [
                'post_type' => Fishka_Events_Cpt::POST_TYPE,
                'post_title' => $payload['title'],
                'post_status' => $status,
                'post_content' => $payload['content'],
            ],
            true
        );

        if (is_wp_error($post_id)) {
            return $post_id;
        }

        self::write_meta((int) $post_id, $payload);
        self::write_tags((int) $post_id, $payload['tag_ids']);

        $post = get_post((int) $post_id);
        if (!$post instanceof WP_Post) {
            return new WP_Error('fishka_missing', __('Event not found after create.', 'fishka'), ['status' => 500]);
        }

        return new WP_REST_Response(self::serialize_event($post), 201);
    }

    public static function update_event(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $post_id = (int) $request['id'];
        $post = get_post($post_id);

        if (!$post instanceof WP_Post || $post->post_type !== Fishka_Events_Cpt::POST_TYPE) {
            return new WP_Error('fishka_missing', __('Event not found.', 'fishka'), ['status' => 404]);
        }

        if (!current_user_can('edit_post', $post_id)) {
            return new WP_Error('fishka_forbidden', __('Forbidden', 'fishka'), ['status' => 403]);
        }

        $payload = self::payload_from_request($request);
        if (is_wp_error($payload)) {
            return $payload;
        }

        $updated = wp_update_post(
            [
                'ID' => $post_id,
                'post_title' => $payload['title'],
                'post_status' => $payload['status'],
                'post_content' => $payload['content'],
            ],
            true
        );

        if (is_wp_error($updated)) {
            return $updated;
        }

        self::write_meta($post_id, $payload);
        self::write_tags($post_id, $payload['tag_ids']);

        $fresh = get_post($post_id);
        if (!$fresh instanceof WP_Post) {
            return new WP_Error('fishka_missing', __('Event not found.', 'fishka'), ['status' => 404]);
        }

        return new WP_REST_Response(self::serialize_event($fresh), 200);
    }

    public static function delete_event(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $post_id = (int) $request['id'];
        $post = get_post($post_id);

        if (!$post instanceof WP_Post || $post->post_type !== Fishka_Events_Cpt::POST_TYPE) {
            return new WP_Error('fishka_missing', __('Event not found.', 'fishka'), ['status' => 404]);
        }

        if (!current_user_can('delete_post', $post_id)) {
            return new WP_Error('fishka_forbidden', __('Forbidden', 'fishka'), ['status' => 403]);
        }

        $result = wp_trash_post($post_id);
        if (!$result) {
            return new WP_Error('fishka_delete_failed', __('Could not delete event.', 'fishka'), ['status' => 500]);
        }

        return new WP_REST_Response(['deleted' => true, 'id' => $post_id], 200);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    private static function payload_from_request(WP_REST_Request $request)
    {
        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = $request->get_params();
        }

        $title = isset($params['title']) ? sanitize_text_field((string) $params['title']) : '';
        if ($title === '') {
            return new WP_Error('fishka_title', __('Title is required.', 'fishka'), ['status' => 400]);
        }

        $start_at = Fishka_Events_Meta::sanitize_datetime($params['start_at'] ?? '');
        if ($start_at === '') {
            return new WP_Error('fishka_start', __('Start time is required.', 'fishka'), ['status' => 400]);
        }

        $end_at = Fishka_Events_Meta::sanitize_datetime($params['end_at'] ?? '');
        $status = isset($params['status']) ? sanitize_key((string) $params['status']) : 'publish';
        if (!in_array($status, ['publish', 'draft', 'future', 'private'], true)) {
            $status = 'publish';
        }

        $raw_content = '';
        if (array_key_exists('content', $params)) {
            $raw_content = (string) $params['content'];
        } elseif (array_key_exists('description', $params)) {
            $raw_content = (string) $params['description'];
        }
        $content = wp_kses_post($raw_content);

        $tag_ids = [];
        if (!empty($params['tag_ids']) && is_array($params['tag_ids'])) {
            foreach ($params['tag_ids'] as $id) {
                $tag_ids[] = absint($id);
            }
            $tag_ids = array_values(array_filter($tag_ids));
        } elseif (!empty($params['tag_id'])) {
            $tag_ids[] = absint($params['tag_id']);
        }

        // Booking / seats / CTA fields optional — preserved when omitted (feature/booking).
        $touch_booking = array_key_exists('capacity', $params)
            || array_key_exists('seats_taken', $params)
            || array_key_exists('signup_required', $params)
            || array_key_exists('badge_no_signup', $params)
            || array_key_exists('status_note', $params);
        $touch_links = array_key_exists('link_url', $params) || array_key_exists('link_label', $params);

        return [
            'title' => $title,
            'status' => $status,
            'content' => $content,
            'start_at' => $start_at,
            'end_at' => $end_at,
            'badge_newcomer' => !empty($params['badge_newcomer']),
            'touch_booking' => $touch_booking,
            'capacity' => isset($params['capacity']) ? absint($params['capacity']) : 0,
            'seats_taken' => isset($params['seats_taken']) ? absint($params['seats_taken']) : 0,
            'signup_required' => !empty($params['signup_required']),
            'badge_no_signup' => !empty($params['badge_no_signup']),
            'status_note' => isset($params['status_note']) ? sanitize_text_field((string) $params['status_note']) : '',
            'touch_links' => $touch_links,
            'link_url' => $touch_links
                ? (isset($params['link_url']) ? esc_url_raw((string) $params['link_url']) : '')
                : '',
            'link_label' => $touch_links
                ? (isset($params['link_label']) ? sanitize_text_field((string) $params['link_label']) : '')
                : '',
            'tag_ids' => $tag_ids,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function write_meta(int $post_id, array $payload): void
    {
        update_post_meta($post_id, 'fishka_start_at', $payload['start_at']);
        update_post_meta($post_id, 'fishka_end_at', $payload['end_at']);
        update_post_meta($post_id, 'fishka_badge_newcomer', $payload['badge_newcomer']);

        if (!empty($payload['touch_booking'])) {
            update_post_meta($post_id, 'fishka_capacity', $payload['capacity']);
            update_post_meta($post_id, 'fishka_seats_taken', $payload['seats_taken']);
            update_post_meta($post_id, 'fishka_signup_required', $payload['signup_required']);
            update_post_meta($post_id, 'fishka_badge_no_signup', $payload['badge_no_signup']);
            update_post_meta($post_id, 'fishka_status_note', $payload['status_note']);
        }

        if (!empty($payload['touch_links'])) {
            update_post_meta($post_id, 'fishka_link_url', $payload['link_url']);
            update_post_meta($post_id, 'fishka_link_label', $payload['link_label']);
        }
    }

    /**
     * @param list<int> $tag_ids
     */
    private static function write_tags(int $post_id, array $tag_ids): void
    {
        wp_set_object_terms($post_id, $tag_ids, Fishka_Events_Cpt::TAXONOMY, false);
    }

    /**
     * @return array<string, mixed>
     */
    private static function serialize_event(WP_Post $post): array
    {
        $terms = get_the_terms($post->ID, Fishka_Events_Cpt::TAXONOMY);
        $tags = [];
        if (is_array($terms)) {
            foreach ($terms as $term) {
                $tags[] = [
                    'id' => (int) $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                ];
            }
        }

        $start = (string) get_post_meta($post->ID, 'fishka_start_at', true);
        $end = (string) get_post_meta($post->ID, 'fishka_end_at', true);

        return [
            'id' => (int) $post->ID,
            'title' => get_the_title($post),
            'status' => $post->post_status,
            'content' => (string) $post->post_content,
            'edit_url' => get_edit_post_link($post->ID, 'raw'),
            'start_at' => $start,
            'end_at' => $end,
            'capacity' => (int) get_post_meta($post->ID, 'fishka_capacity', true),
            'seats_taken' => (int) get_post_meta($post->ID, 'fishka_seats_taken', true),
            'signup_required' => (bool) get_post_meta($post->ID, 'fishka_signup_required', true),
            'badge_newcomer' => (bool) get_post_meta($post->ID, 'fishka_badge_newcomer', true),
            'badge_no_signup' => (bool) get_post_meta($post->ID, 'fishka_badge_no_signup', true),
            'link_url' => (string) get_post_meta($post->ID, 'fishka_link_url', true),
            'link_label' => (string) get_post_meta($post->ID, 'fishka_link_label', true),
            'status_note' => (string) get_post_meta($post->ID, 'fishka_status_note', true),
            'tags' => $tags,
        ];
    }

    private static function parse_day(string $value, bool $end_of_day): ?DateTimeImmutable
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $tz = wp_timezone();
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', substr($value, 0, 10), $tz);
        if (!$dt) {
            return null;
        }

        return $end_of_day ? $dt->setTime(23, 59, 59) : $dt->setTime(0, 0, 0);
    }
}
