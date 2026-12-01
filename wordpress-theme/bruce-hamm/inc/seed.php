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
add_action('init', 'bruce_hamm_repair_biography_chapters', 25);
add_action('init', 'bruce_hamm_repair_videos_from_page', 26);

function bruce_hamm_allow_theme_markup($callback)
{
    $restore = false;
    if (!current_user_can('unfiltered_html')) {
        kses_remove_filters();
        $restore = true;
    }

    try {
        return $callback();
    } finally {
        if ($restore) {
            kses_init_filters();
        }
    }
}

function bruce_hamm_repair_biography_chapters()
{
    if ((int) get_option('bruce_hamm_content_version') < 2 || get_option('bruce_hamm_biography_repaired')) {
        return;
    }
    if (wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }

    $page = get_page_by_path('biography');
    if ($page && bruce_hamm_should_replace_biography($page->post_content)) {
        $updated = bruce_hamm_allow_theme_markup(function () use ($page) {
            return wp_update_post([
                'ID' => $page->ID,
                'post_content' => bruce_hamm_chapter_blocks(bruce_hamm_default_chapters()),
            ], true);
        });
        if (is_wp_error($updated) || !$updated) {
            return;
        }
    }

    update_option('bruce_hamm_biography_repaired', 1);
}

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

function bruce_hamm_find_video_by_youtube_id($youtube_id)
{
    $youtube_id = (string) $youtube_id;
    if ($youtube_id === '' || !post_type_exists('bruce_video')) {
        return 0;
    }

    $posts = get_posts([
        'post_type' => 'bruce_video',
        'post_status' => 'any',
        'posts_per_page' => -1,
    ]);
    foreach ($posts as $post) {
        if (bruce_hamm_youtube_id(get_post_meta($post->ID, 'video_url', true)) === $youtube_id) {
            return (int) $post->ID;
        }
    }

    return 0;
}

function bruce_hamm_youtube_start_seconds($url)
{
    $url = html_entity_decode((string) $url, ENT_QUOTES, 'UTF-8');
    if (!preg_match('~[?&#](?:start|t)=([^&#\s"\']+)~', $url, $match)) {
        return 0;
    }
    $value = strtolower($match[1]);
    if (preg_match('~^\d+$~', $value)) {
        return (int) $value;
    }
    if ($value === '' || !preg_match('~^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$~', $value, $parts)) {
        return 0;
    }

    $hours = isset($parts[1]) ? (int) $parts[1] : 0;
    $minutes = isset($parts[2]) ? (int) $parts[2] : 0;
    $seconds = isset($parts[3]) ? (int) $parts[3] : 0;

    return ($hours * 3600) + ($minutes * 60) + $seconds;
}

function bruce_hamm_extract_youtube_videos($content)
{
    $content = html_entity_decode((string) $content, ENT_QUOTES, 'UTF-8');
    $content = str_replace('\\u0026', '&', $content);
    $pattern = '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^"\'\s<>]*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~i';
    if (!preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
        return [];
    }

    $videos = [];
    $total = count($matches[0]);
    for ($i = 0; $i < $total; $i++) {
        $id = $matches[1][$i][0];
        $full = $matches[0][$i][0];
        $offset = $matches[0][$i][1];
        $tail = substr($content, $offset, 300);
        $url_piece = $full;
        if (preg_match('~^[^\s"\'<>]+~', $tail, $url_match)) {
            $url_piece = $url_match[0];
        }
        $start = bruce_hamm_youtube_start_seconds($url_piece);

        $region_end = strlen($content);
        for ($j = $i + 1; $j < $total; $j++) {
            if ($matches[1][$j][0] !== $id) {
                $region_end = $matches[0][$j][1];
                break;
            }
        }
        $region = substr($content, $offset + strlen($full), max(0, $region_end - ($offset + strlen($full))));
        $title = '';
        if (preg_match('~<(?:figcaption|p)\b[^>]*>(.*?)</(?:figcaption|p)>~is', $region, $caption_match)) {
            $title = trim(wp_strip_all_tags($caption_match[1]));
        }

        if (isset($videos[$id])) {
            if ($videos[$id]['title'] === '' && $title !== '') {
                $videos[$id]['title'] = $title;
            }
            if ($start > 0 && (int) $videos[$id]['start'] === 0) {
                $videos[$id]['start'] = $start;
            }
            continue;
        }

        $videos[$id] = [
            'id' => $id,
            'title' => $title,
            'start' => $start,
            'url' => 'https://www.youtube.com/watch?v=' . $id,
        ];
    }

    foreach ($videos as $id => $video) {
        if ($videos[$id]['title'] === '') {
            $videos[$id]['title'] = 'Bruce Hamm performance video';
        }
    }

    return array_values($videos);
}

function bruce_hamm_repair_videos_from_page()
{
    if ((int) get_option('bruce_hamm_content_version') < 2 || get_option('bruce_hamm_videos_repaired')) {
        return;
    }
    if (wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }

    $owns_lock = add_option('bruce_hamm_videos_repair_lock', time(), '', 'no');
    if (!$owns_lock) {
        $locked_at = (int) get_option('bruce_hamm_videos_repair_lock');
        if ($locked_at && (time() - $locked_at) < 120) {
            return;
        }
        delete_option('bruce_hamm_videos_repair_lock');
        if (!add_option('bruce_hamm_videos_repair_lock', time(), '', 'no')) {
            return;
        }
        $owns_lock = true;
    }

    try {
        $page = get_page_by_path('videos');
        if (!$page) {
            update_option('bruce_hamm_videos_repaired', 1);
            return;
        }

        $extracted = bruce_hamm_extract_youtube_videos($page->post_content);
        if (!$extracted && stripos($page->post_content, 'youtu') !== false) {
            return;
        }

        $order = 1;
        foreach ($extracted as $video) {
            $existing_id = bruce_hamm_find_video_by_youtube_id($video['id']);
            if ($existing_id) {
                $post = get_post($existing_id);
                if ($post && $post->post_title === 'Bruce Hamm performance video') {
                    $update = ['ID' => $existing_id, 'menu_order' => $order];
                    if ($video['title'] !== '' && $video['title'] !== 'Bruce Hamm performance video') {
                        $update['post_title'] = $video['title'];
                    }
                    $updated = wp_update_post($update, true);
                    if (is_wp_error($updated) || !$updated) {
                        return;
                    }
                    if ((int) $video['start'] > 0) {
                        update_post_meta($existing_id, 'video_start', (int) $video['start']);
                    }
                }
            } else {
                $post_id = wp_insert_post([
                    'post_type' => 'bruce_video',
                    'post_status' => 'publish',
                    'post_title' => $video['title'],
                    'menu_order' => $order,
                ], true);
                if (is_wp_error($post_id) || !$post_id) {
                    return;
                }
                update_post_meta($post_id, '_bruce_seed_key', 'page-video-' . $video['id']);
                update_post_meta($post_id, 'video_url', $video['url']);
                update_post_meta($post_id, 'video_start', (int) $video['start']);
            }
            $order++;
        }

        delete_transient('bruce_hamm_search_pages');
        update_option('bruce_hamm_videos_repaired', 1);
    } finally {
        if ($owns_lock) {
            delete_option('bruce_hamm_videos_repair_lock');
        }
    }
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
        $json = str_replace('--', '\\u002d\\u002d', (string) $json);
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

    $video_sources = [];
    $videos_page = get_page_by_path('videos');
    if ($videos_page) {
        $video_sources = bruce_hamm_extract_youtube_videos($videos_page->post_content);
    }
    foreach (bruce_hamm_default_videos() as $video) {
        $id = bruce_hamm_youtube_id($video['url']);
        $seen = false;
        foreach ($video_sources as $source) {
            if ($source['id'] === $id) {
                $seen = true;
                break;
            }
        }
        if ($seen || $id === '') {
            continue;
        }
        $video_sources[] = [
            'id' => $id,
            'title' => $video['title'],
            'start' => (int) $video['start'],
            'url' => $video['url'],
        ];
    }

    foreach ($video_sources as $index => $video) {
        $key = 'video-' . ($video['id'] !== '' ? $video['id'] : (string) ($index + 1));
        if (bruce_hamm_find_seeded('bruce_video', $key) || bruce_hamm_find_video_by_youtube_id($video['id'])) {
            continue;
        }
        $post_id = wp_insert_post([
            'post_type' => 'bruce_video',
            'post_status' => 'publish',
            'post_title' => $video['title'],
            'menu_order' => $index + 1,
        ]);
        if (is_wp_error($post_id) || !$post_id) {
            $failed++;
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
            bruce_hamm_allow_theme_markup(function () use ($page, $content) {
                wp_update_post([
                    'ID' => $page->ID,
                    'post_content' => $content,
                ]);
            });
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

    if ($failed > 0) {
        $running = false;
        return;
    }

    delete_transient('bruce_hamm_seeding');
    update_option('bruce_hamm_content_version', 2);
    $running = false;
}
