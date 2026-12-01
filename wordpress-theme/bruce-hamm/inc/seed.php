<?php
if (!defined('ABSPATH')) {
    exit;
}

function bruce_hamm_maybe_seed_content()
{
    if ((int) get_option('bruce_hamm_content_version') >= 2) {
        return;
    }
    if (wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (defined('REST_REQUEST') && REST_REQUEST) {
        return;
    }

    bruce_hamm_seed_editable_content();
}

add_action('init', 'bruce_hamm_maybe_seed_content', 20);

function bruce_hamm_find_seeded($post_type, $key)
{
    $found = get_posts([
        'post_type' => $post_type,
        'post_status' => 'any',
        'posts_per_page' => 1,
        'meta_key' => '_bruce_seed_key',
        'meta_value' => $key,
        'fields' => 'ids',
    ]);

    return $found ? (int) $found[0] : 0;
}

function bruce_hamm_import_theme_file($relative, $alt = '')
{
    $relative = ltrim(str_replace('\\', '/', (string) $relative), '/');
    if ($relative === '') {
        return 0;
    }

    $existing = get_posts([
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'posts_per_page' => 1,
        'meta_key' => '_bruce_hamm_source',
        'meta_value' => $relative,
        'fields' => 'ids',
    ]);
    if ($existing) {
        return (int) $existing[0];
    }

    $path = get_template_directory() . '/assets/' . $relative;
    if (!is_readable($path)) {
        return 0;
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $filename = basename($path);
    $tmp = wp_tempnam($filename);
    if (!$tmp || !copy($path, $tmp)) {
        return 0;
    }

    $id = media_handle_sideload([
        'name' => $filename,
        'tmp_name' => $tmp,
    ], 0);

    if (is_wp_error($id) || !$id) {
        if (file_exists($tmp)) {
            wp_delete_file($tmp);
        }
        return 0;
    }

    update_post_meta($id, '_bruce_hamm_source', $relative);
    if ($alt !== '' && get_post_meta($id, '_wp_attachment_image_alt', true) === '') {
        update_post_meta($id, '_wp_attachment_image_alt', $alt);
    }

    return (int) $id;
}

function bruce_hamm_paragraph_blocks($paragraphs)
{
    $html = '';
    foreach ($paragraphs as $paragraph) {
        $html .= "<!-- wp:paragraph -->\n<p>" . esc_html($paragraph) . "</p>\n<!-- /wp:paragraph -->\n\n";
    }

    return trim($html);
}

function bruce_hamm_chapter_blocks($chapters)
{
    $html = '';
    foreach ($chapters as $chapter) {
        $json = wp_json_encode([
            'year' => $chapter['year'],
            'heading' => $chapter['heading'],
            'text' => $chapter['text'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $html .= "<!-- wp:bruce-hamm/chapter {$json} /-->\n\n";
    }

    return trim($html);
}

function bruce_hamm_fill_meta($post_id, $key, $value)
{
    $current = get_post_meta($post_id, $key, true);
    if ($current === '' || $current === false) {
        update_post_meta($post_id, $key, $value);
    }
}

function bruce_hamm_seed_editable_content()
{
    static $running = false;
    if ($running || (int) get_option('bruce_hamm_content_version') >= 2) {
        return;
    }
    if (get_transient('bruce_hamm_seeding')) {
        return;
    }

    $running = true;
    set_transient('bruce_hamm_seeding', 1, 3 * MINUTE_IN_SECONDS);
    if (function_exists('set_time_limit')) {
        set_time_limit(180);
    }

    bruce_hamm_create_pages();

    $failed = 0;

    foreach (['gallery', 'home', 'lessons', 'biography'] as $placement) {
        $photos = bruce_hamm_default_photos($placement);
        $titles = bruce_hamm_default_photo_titles($placement);
        foreach ($photos as $index => $photo) {
            $key = 'photo-' . $placement . '-' . ($index + 1);
            if (bruce_hamm_find_seeded('bruce_photo', $key)) {
                continue;
            }

            $attachment = bruce_hamm_import_theme_file($photo['src'], $photo['alt']);
            if (!$attachment) {
                $failed++;
                continue;
            }

            $post_id = wp_insert_post([
                'post_type' => 'bruce_photo',
                'post_status' => 'publish',
                'post_title' => isset($titles[$index]) ? $titles[$index] : $photo['alt'],
                'menu_order' => $index + 1,
            ]);
            if (is_wp_error($post_id) || !$post_id) {
                $failed++;
                continue;
            }

            set_post_thumbnail($post_id, $attachment);
            update_post_meta($post_id, '_bruce_seed_key', $key);
            update_post_meta($post_id, 'photo_placement', $placement);
            update_post_meta($post_id, 'photo_layout', $photo['layout']);
            update_post_meta($post_id, 'photo_wide', !empty($photo['wide']) ? '1' : '');
            update_post_meta($post_id, 'photo_alt', $photo['alt']);
            update_post_meta($post_id, 'photo_caption', $photo['caption']);
        }
    }

    foreach (bruce_hamm_default_albums() as $index => $album) {
        $key = 'album-' . ($index + 1);
        if (bruce_hamm_find_seeded('bruce_album', $key)) {
            continue;
        }

        $cover_id = 0;
        if (!empty($album['cover'])) {
            $cover_id = bruce_hamm_import_theme_file($album['cover'], $album['cover_alt']);
            if (!$cover_id) {
                $failed++;
                continue;
            }
        }

        $tracks = [];
        $audio_failed = false;
        foreach ($album['tracks'] as $track) {
            $audio_id = 0;
            if (!empty($track['audio'])) {
                $audio_id = bruce_hamm_import_theme_file($track['audio']);
                if (!$audio_id) {
                    $audio_failed = true;
                    $failed++;
                }
            }
            $tracks[] = [
                'title' => $track['title'],
                'meta' => $track['meta'],
                'audio_id' => $audio_id,
                'duration' => $track['duration'],
            ];
        }
        if ($audio_failed) {
            continue;
        }

        $post_id = wp_insert_post([
            'post_type' => 'bruce_album',
            'post_status' => 'publish',
            'post_title' => $album['title'],
            'menu_order' => $index + 1,
        ]);
        if (is_wp_error($post_id) || !$post_id) {
            $failed++;
            continue;
        }
        if ($cover_id) {
            set_post_thumbnail($post_id, $cover_id);
        }
        update_post_meta($post_id, '_bruce_seed_key', $key);
        update_post_meta($post_id, 'album_layout', $album['layout']);
        update_post_meta($post_id, 'album_tracks', $tracks);
    }

    foreach (bruce_hamm_default_videos() as $index => $video) {
        $key = 'video-' . ($index + 1);
        if (bruce_hamm_find_seeded('bruce_video', $key)) {
            continue;
        }
        $post_id = wp_insert_post([
            'post_type' => 'bruce_video',
            'post_status' => 'publish',
            'post_title' => $video['title'],
            'menu_order' => $index + 1,
        ]);
        if (is_wp_error($post_id) || !$post_id) {
            continue;
        }
        update_post_meta($post_id, '_bruce_seed_key', $key);
        update_post_meta($post_id, 'video_url', $video['url']);
        update_post_meta($post_id, 'video_start', (int) $video['start']);
    }

    $pages = [
        'home' => bruce_hamm_paragraph_blocks([bruce_hamm_default_home_lead()]),
        'biography' => bruce_hamm_chapter_blocks(bruce_hamm_default_chapters()),
        'lessons' => bruce_hamm_paragraph_blocks(bruce_hamm_default_lesson_paragraphs()),
    ];
    $checks = [
        'home' => 'bruce_hamm_should_replace_home_content',
        'biography' => 'bruce_hamm_should_replace_biography',
        'lessons' => 'bruce_hamm_should_replace_lessons',
    ];
    foreach ($pages as $slug => $content) {
        $page = get_page_by_path($slug);
        if (!$page || !is_callable($checks[$slug])) {
            continue;
        }
        if ($checks[$slug]($page->post_content)) {
            wp_update_post([
                'ID' => $page->ID,
                'post_content' => $content,
            ]);
        }
    }

    foreach (bruce_hamm_default_headers() as $slug => $header) {
        $page = get_page_by_path($slug);
        if (!$page) {
            continue;
        }
        bruce_hamm_fill_meta($page->ID, 'page_eyebrow', $header['eyebrow']);
        bruce_hamm_fill_meta($page->ID, 'page_subtitle', $header['subtitle']);
    }

    $home = get_page_by_path('home');
    if ($home) {
        foreach (bruce_hamm_default_home_fields() as $key => $value) {
            bruce_hamm_fill_meta($home->ID, $key, $value);
        }
    }

    $biography = get_page_by_path('biography');
    if ($biography && !metadata_exists('post', $biography->ID, 'bio_highlights')) {
        update_post_meta($biography->ID, 'bio_highlights', bruce_hamm_default_highlights_text());
    }

    $videos = get_page_by_path('videos');
    if ($videos) {
        $channel = bruce_hamm_default_channel();
        bruce_hamm_fill_meta($videos->ID, 'video_channel_title', $channel['title']);
        bruce_hamm_fill_meta($videos->ID, 'video_channel_text', $channel['text']);
        bruce_hamm_fill_meta($videos->ID, 'video_channel_url', $channel['url']);
        bruce_hamm_fill_meta($videos->ID, 'video_channel_label', $channel['label']);
        if (!absint(get_post_meta($videos->ID, 'video_channel_image', true))) {
            $image_id = bruce_hamm_import_theme_file($channel['image'], $channel['alt']);
            if ($image_id) {
                update_post_meta($videos->ID, 'video_channel_image', $image_id);
            }
        }
    }

    delete_transient('bruce_hamm_search_pages');

    $has_photo = (bool) bruce_hamm_find_seeded('bruce_photo', 'photo-gallery-1');
    $has_album = (bool) bruce_hamm_find_seeded('bruce_album', 'album-1');
    if ($failed > 0 && (!$has_photo || !$has_album)) {
        $running = false;
        return;
    }

    delete_transient('bruce_hamm_seeding');
    update_option('bruce_hamm_content_version', 2);
    $running = false;
}
