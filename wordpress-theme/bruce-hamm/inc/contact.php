<?php
if (!defined('ABSPATH')) {
    exit;
}

function bruce_hamm_register_messages()
{
    register_post_type('bruce_message', [
        'labels' => [
            'name' => 'Messages',
            'singular_name' => 'Message',
            'menu_name' => 'Messages',
            'all_items' => 'Messages',
            'edit_item' => 'Read message',
            'search_items' => 'Search messages',
            'not_found' => 'No messages yet',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'exclude_from_search' => true,
        'publicly_queryable' => false,
        'rewrite' => false,
        'query_var' => false,
        'menu_icon' => 'dashicons-email',
        'menu_position' => 24,
        'supports' => ['title', 'editor'],
        'capabilities' => [
            'create_posts' => 'do_not_allow',
        ],
        'map_meta_cap' => true,
    ]);
}

add_action('init', 'bruce_hamm_register_messages');

function bruce_hamm_contact_email()
{
    $email = get_option('bruce_hamm_contact_email', '');
    if (!is_email($email)) {
        $email = get_option('admin_email');
    }

    return $email;
}

function bruce_hamm_sanitize_contact_email($value)
{
    $value = sanitize_email((string) $value);
    if ($value !== '' && is_email($value)) {
        return $value;
    }

    add_settings_error(
        'bruce_hamm_contact_email',
        'invalid',
        'Enter a valid email address for contact form messages.'
    );

    $previous = get_option('bruce_hamm_contact_email', '');

    return is_email($previous) ? $previous : get_option('admin_email');
}

function bruce_hamm_unread_message_count()
{
    $query = new WP_Query([
        'post_type' => 'bruce_message',
        'post_status' => 'publish',
        'posts_per_page' => 1,
        'fields' => 'ids',
        'meta_query' => [
            [
                'key' => 'message_read',
                'value' => '0',
            ],
        ],
    ]);

    return (int) $query->found_posts;
}

function bruce_hamm_message_menu_count()
{
    $count = bruce_hamm_unread_message_count();
    if ($count < 1) {
        return;
    }

    global $menu;
    foreach ($menu as $index => $item) {
        if (isset($item[2]) && $item[2] === 'edit.php?post_type=bruce_message') {
            $menu[$index][0] .= ' <span class="awaiting-mod count-' . esc_attr((string) $count) . '"><span class="pending-count">' . esc_html((string) $count) . '</span></span>';
            break;
        }
    }
}

add_action('admin_menu', 'bruce_hamm_message_menu_count', 99);

function bruce_hamm_message_columns($columns)
{
    return [
        'cb' => isset($columns['cb']) ? $columns['cb'] : '',
        'title' => 'From',
        'bruce_email' => 'Email',
        'date' => 'Received',
    ];
}

add_filter('manage_bruce_message_posts_columns', 'bruce_hamm_message_columns');

function bruce_hamm_message_column($column, $post_id)
{
    if ($column === 'bruce_email') {
        echo esc_html((string) get_post_meta($post_id, 'message_email', true));
    }
}

add_action('manage_bruce_message_posts_custom_column', 'bruce_hamm_message_column', 10, 2);

function bruce_hamm_message_row_class($classes, $class, $post_id)
{
    if (get_post_type($post_id) === 'bruce_message' && get_post_meta($post_id, 'message_read', true) !== '1') {
        $classes[] = 'bruce-message-unread';
    }

    return $classes;
}

add_filter('post_class', 'bruce_hamm_message_row_class', 10, 3);

function bruce_hamm_message_admin_css()
{
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'bruce_message') {
        return;
    }
    echo '<style>.bruce-message-unread .row-title{font-weight:700;}</style>';
}

add_action('admin_head', 'bruce_hamm_message_admin_css');

function bruce_hamm_message_details()
{
    add_meta_box(
        'bruce_hamm_message_email',
        'Sender',
        'bruce_hamm_render_message_box',
        'bruce_message',
        'side',
        'high'
    );
}

add_action('add_meta_boxes', 'bruce_hamm_message_details');

function bruce_hamm_render_message_box($post)
{
    $email = (string) get_post_meta($post->ID, 'message_email', true);
    if ($email === '') {
        echo '<p>No email address was saved with this message.</p>';
        return;
    }
    echo '<p><a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a></p>';
    echo '<p class="description">The name is the title. The message is in the editor.</p>';
}

function bruce_hamm_mark_message_read()
{
    if (!isset($_GET['post'])) {
        return;
    }
    $post_id = absint(wp_unslash($_GET['post']));
    if (!$post_id || get_post_type($post_id) !== 'bruce_message') {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    update_post_meta($post_id, 'message_read', '1');
}

add_action('load-post.php', 'bruce_hamm_mark_message_read');

function bruce_hamm_contact_wants_json()
{
    $accept = isset($_SERVER['HTTP_ACCEPT']) ? (string) wp_unslash($_SERVER['HTTP_ACCEPT']) : '';

    return strpos($accept, 'application/json') !== false;
}

function bruce_hamm_contact_finish($ok, $message)
{
    if (bruce_hamm_contact_wants_json()) {
        if ($ok) {
            wp_send_json_success(['message' => $message]);
        }
        wp_send_json_error(['message' => $message]);
    }

    $url = add_query_arg($ok ? 'sent' : 'error', rawurlencode($message), bruce_hamm_page_url('contact'));
    wp_safe_redirect($url);
    exit;
}

function bruce_hamm_handle_contact()
{
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'bruce_hamm_contact')) {
        bruce_hamm_contact_finish(false, 'The form expired. Refresh the page and try again.');
    }

    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
    $limit_key = 'bruce_contact_' . md5($ip);
    $attempts = (int) get_transient($limit_key);
    if ($attempts > 8) {
        bruce_hamm_contact_finish(false, 'Too many messages were sent from this connection. Please try again later.');
    }
    set_transient($limit_key, $attempts + 1, HOUR_IN_SECONDS);

    if (!empty($_POST['_gotcha'])) {
        bruce_hamm_contact_finish(true, 'Thank you — your message has been sent.');
    }

    $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    $message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';

    if ($name === '' || $message === '' || !is_email($email)) {
        bruce_hamm_contact_finish(false, 'Please enter your name, a valid email, and a message.');
    }
    if (strlen($name) > 200 || strlen($message) > 5000) {
        bruce_hamm_contact_finish(false, 'That message is too long. Please shorten it and try again.');
    }

    $post_id = wp_insert_post([
        'post_type' => 'bruce_message',
        'post_status' => 'publish',
        'post_title' => $name,
        'post_content' => $message,
    ], true);

    if (is_wp_error($post_id) || !$post_id) {
        bruce_hamm_contact_finish(false, 'The message could not be saved. Please try again.');
    }

    update_post_meta($post_id, 'message_email', $email);
    update_post_meta($post_id, 'message_read', '0');

    $to = bruce_hamm_contact_email();
    $safe_name = str_replace(["\r", "\n"], '', $name);
    $subject = 'New message from ' . $safe_name . ' — brucehamm.com';
    $body = "Name: {$name}\nEmail: {$email}\n\n{$message}\n";
    wp_mail($to, $subject, $body, ['Reply-To: ' . $safe_name . ' <' . $email . '>']);

    $endpoint = bruce_hamm_formspree_endpoint();
    if ($endpoint) {
        wp_remote_post($endpoint, [
            'timeout' => 8,
            'headers' => ['Accept' => 'application/json'],
            'body' => [
                'name' => $name,
                'email' => $email,
                'message' => $message,
                '_subject' => 'New contact form message — brucehamm.com',
            ],
        ]);
    }

    bruce_hamm_contact_finish(true, 'Thank you — your message has been sent.');
}

add_action('wp_ajax_bruce_hamm_contact', 'bruce_hamm_handle_contact');
add_action('wp_ajax_nopriv_bruce_hamm_contact', 'bruce_hamm_handle_contact');
