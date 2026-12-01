<?php
if (!defined('ABSPATH')) {
    exit;
}

function bruce_hamm_plain_text($content)
{
    $text = wp_strip_all_tags((string) $content);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = str_replace(["\u{2014}", "\u{2013}", '—', '–'], '-', $text);
    $text = preg_replace('/\s+/u', ' ', $text);

    return trim((string) $text);
}

function bruce_hamm_is_placeholder_content($content)
{
    $plain = bruce_hamm_plain_text($content);
    if ($plain === '') {
        return true;
    }

    foreach (bruce_hamm_placeholder_texts() as $placeholder) {
        if ($plain === bruce_hamm_plain_text($placeholder)) {
            return true;
        }
    }

    return false;
}

function bruce_hamm_should_replace_home_content($content)
{
    $plain = bruce_hamm_plain_text($content);
    if ($plain === '' || bruce_hamm_is_placeholder_content($content)) {
        return true;
    }
    if (strpos($plain, 'nearly five decades') !== false) {
        return false;
    }

    return strpos($plain, 'long-time disciple') !== false && strlen($plain) < 280;
}

function bruce_hamm_should_replace_biography($content)
{
    $plain = bruce_hamm_plain_text($content);
    if ($plain === '' || bruce_hamm_is_placeholder_content($content)) {
        return true;
    }
    if (strpos((string) $content, 'wp:bruce-hamm/chapter') !== false) {
        return false;
    }
    if (strpos($plain, 'Gandha') !== false && strpos($plain, '1974') !== false) {
        return false;
    }
    // The biography page already in WordPress is one summary paragraph plus a photo.
    // It is longer than the setup blurb, and it is not the chapter text the design uses.
    if (strpos($plain, 'began studying the sitar') !== false) {
        return true;
    }

    return strlen($plain) < 400;
}

function bruce_hamm_should_replace_lessons($content)
{
    $plain = bruce_hamm_plain_text($content);
    if ($plain === '' || bruce_hamm_is_placeholder_content($content)) {
        return true;
    }
    if (strpos($plain, '1982') !== false) {
        return false;
    }

    return strlen($plain) < 400;
}

function bruce_hamm_music_content_duplicates_albums($content)
{
    $content = (string) $content;

    return strpos($content, 'wp:audio') !== false || strpos($content, 'wp-block-audio') !== false;
}

function bruce_hamm_content_without_video_embeds($content)
{
    $content = (string) $content;
    if (!function_exists('bruce_hamm_extract_youtube_videos')) {
        return $content;
    }
    $extracted = bruce_hamm_extract_youtube_videos($content);
    if (!$extracted) {
        return $content;
    }
    $listed = bruce_hamm_videos();
    $known = [];
    foreach ($listed as $video) {
        $known[$video['id']] = true;
    }
    foreach ($extracted as $video) {
        if (empty($known[$video['id']])) {
            return $content;
        }
    }

    $content = preg_replace('~<!-- wp:(?:core-embed/[\w-]+|embed)\b(?:(?!-->).)* /-->\s*~s', '', $content);
    $content = preg_replace('~<!-- wp:(core-embed/[\w-]+|embed)\b.*?<!-- /wp:\1 -->\s*~s', '', (string) $content);
    $content = preg_replace('~<figure\b[^>]*\bwp-block-embed\b.*?</figure>\s*~is', '', (string) $content);
    $content = preg_replace('~<iframe\b[^>]*youtube(?:-nocookie)?\.com/embed/.*?</iframe>\s*~is', '', (string) $content);
    $titles = [];
    foreach ($listed as $video) {
        $plain = bruce_hamm_plain_text($video['title']);
        if ($plain !== '') {
            $titles[] = $plain;
        }
    }
    $strip_matching_title = function ($matches) use ($titles) {
        $plain = bruce_hamm_plain_text($matches[0]);

        return in_array($plain, $titles, true) ? '' : $matches[0];
    };
    $content = preg_replace_callback('~<!-- wp:paragraph\b.*?<!-- /wp:paragraph -->\s*~s', $strip_matching_title, (string) $content);
    $content = preg_replace_callback('~<p\b[^>]*>.*?</p>\s*~is', $strip_matching_title, (string) $content);

    return (string) $content;
}

function bruce_hamm_content_ready()
{
    return (int) get_option('bruce_hamm_content_version') >= 2;
}

function bruce_hamm_resolve_url($url)
{
    $url = (string) $url;
    if ($url === '') {
        return '';
    }
    if (preg_match('#^(https?:)?//#', $url)) {
        return $url;
    }

    return bruce_hamm_asset($url);
}

function bruce_hamm_meta_or_default($post_id, $key, $default)
{
    if (!$post_id || !metadata_exists('post', $post_id, $key)) {
        return $default;
    }
    $value = get_post_meta($post_id, $key, true);

    return is_string($value) ? $value : $default;
}

function bruce_hamm_header_field($key, $default)
{
    return bruce_hamm_meta_or_default(get_queried_object_id(), $key, $default);
}

function bruce_hamm_render_page_hero($slug)
{
    $headers = bruce_hamm_default_headers();
    $defaults = isset($headers[$slug]) ? $headers[$slug] : ['eyebrow' => '', 'subtitle' => ''];
    $eyebrow = bruce_hamm_header_field('page_eyebrow', $defaults['eyebrow']);
    $subtitle = bruce_hamm_header_field('page_subtitle', $defaults['subtitle']);
    ?>
    <section class="page-hero">
      <div class="page-hero-inner">
        <?php if ($eyebrow !== '') : ?>
          <p class="eyebrow reveal"><?php echo esc_html($eyebrow); ?></p>
        <?php endif; ?>
        <h1 class="page-title reveal"><?php echo esc_html(get_the_title(get_queried_object_id())); ?></h1>
        <?php if ($subtitle !== '') : ?>
          <p class="page-subtitle reveal"><?php echo esc_html($subtitle); ?></p>
        <?php endif; ?>
      </div>
    </section>
    <?php
}

function bruce_hamm_render_optional_intro()
{
    $id = get_queried_object_id();
    if (!$id) {
        return;
    }
    $raw = get_post_field('post_content', $id);
    if (is_page('videos')) {
        $raw = bruce_hamm_content_without_video_embeds($raw);
    }
    if (is_page('events') && strcasecmp(bruce_hamm_plain_text($raw), 'Coming Soon') === 0) {
        return;
    }
    if (is_page('music') && bruce_hamm_music_content_duplicates_albums($raw)) {
        return;
    }
    if (bruce_hamm_is_placeholder_content($raw)) {
        return;
    }
    echo '<div class="content-card reveal page-intro">';
    echo apply_filters('the_content', $raw);
    echo '</div>';
}

function bruce_hamm_home_field($key, $default)
{
    $id = (int) get_option('page_on_front');
    if (!$id) {
        $id = get_queried_object_id();
    }
    return bruce_hamm_meta_or_default($id, $key, $default);
}

function bruce_hamm_render_home_lead()
{
    $id = (int) get_option('page_on_front');
    if (!$id) {
        $id = get_queried_object_id();
    }
    $raw = $id ? get_post_field('post_content', $id) : '';
    echo '<div class="hero-lead reveal">';
    if ($id && (bruce_hamm_content_ready() || ($raw && !bruce_hamm_should_replace_home_content($raw)))) {
        echo apply_filters('the_content', $raw);
    } else {
        echo '<p>' . esc_html(bruce_hamm_default_home_lead()) . '</p>';
    }
    echo '</div>';
}

function bruce_hamm_photo_posts($placement)
{
    if (!post_type_exists('bruce_photo')) {
        return [];
    }

    return get_posts([
        'post_type' => 'bruce_photo',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
        'meta_query' => [
            [
                'key' => 'photo_placement',
                'value' => $placement,
            ],
        ],
    ]);
}

function bruce_hamm_photo_from_post($post)
{
    $src = get_the_post_thumbnail_url($post, 'full');
    if (!$src) {
        return null;
    }

    $alt = get_post_meta($post->ID, 'photo_alt', true);
    if (!is_string($alt) || $alt === '') {
        $thumb = get_post_thumbnail_id($post);
        $alt = $thumb ? (string) get_post_meta($thumb, '_wp_attachment_image_alt', true) : '';
    }
    if ($alt === '') {
        $alt = get_the_title($post);
    }

    $layout = get_post_meta($post->ID, 'photo_layout', true);
    if (!in_array($layout, ['standard', 'wide', 'portrait'], true)) {
        $layout = 'standard';
    }

    return [
        'src' => $src,
        'alt' => $alt,
        'caption' => (string) get_post_meta($post->ID, 'photo_caption', true),
        'layout' => $layout,
        'wide' => get_post_meta($post->ID, 'photo_wide', true) === '1',
    ];
}

function bruce_hamm_photos($placement)
{
    if (!bruce_hamm_content_ready()) {
        return bruce_hamm_default_photos($placement);
    }

    $photos = [];
    foreach (bruce_hamm_photo_posts($placement) as $post) {
        $photo = bruce_hamm_photo_from_post($post);
        if ($photo) {
            $photos[] = $photo;
        }
    }

    return $photos;
}

function bruce_hamm_render_slider($photos, $label)
{
    if (!$photos) {
        return;
    }
    ?>
    <div class="hero-slider reveal" data-autoplay="6000">
      <div class="hero-slider-viewport">
        <div class="hero-slider-track">
          <?php foreach ($photos as $index => $photo) : ?>
            <figure class="hero-slide<?php echo $index === 0 ? ' is-active' : ''; ?>">
              <div class="carousel-slide-frame">
                <img src="<?php echo esc_url(bruce_hamm_resolve_url($photo['src'])); ?>" alt="<?php echo esc_attr($photo['alt']); ?>">
              </div>
            </figure>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="hero-slider-dots" role="tablist" aria-label="<?php echo esc_attr($label); ?>">
        <?php foreach ($photos as $index => $photo) : ?>
          <button
            type="button"
            class="hero-slider-dot<?php echo $index === 0 ? ' is-active' : ''; ?>"
            aria-label="<?php echo esc_attr('Show photo ' . ($index + 1)); ?>"
            aria-selected="<?php echo $index === 0 ? 'true' : 'false'; ?>"
          ></button>
        <?php endforeach; ?>
      </div>
    </div>
    <?php
}

function bruce_hamm_render_gallery($photos)
{
    if (!$photos) {
        echo '<div class="events-empty"><p>New photographs will be posted here.</p></div>';
        return;
    }

    echo '<div class="gallery-grid">';
    foreach ($photos as $photo) {
        $class = 'gallery-item reveal';
        if ($photo['layout'] === 'wide') {
            $class .= ' gallery-item-wide gallery-item-panoramic';
        } elseif ($photo['layout'] === 'portrait') {
            $class .= ' gallery-item-portrait';
        }
        echo '<figure class="' . esc_attr($class) . '"><div class="image-frame">';
        echo '<img src="' . esc_url(bruce_hamm_resolve_url($photo['src'])) . '" alt="' . esc_attr($photo['alt']) . '">';
        echo '<div class="frame-glow"></div></div></figure>';
    }
    echo '</div>';
}

function bruce_hamm_highlight_html()
{
    $id = get_queried_object_id();
    if ($id && metadata_exists('post', $id, 'bio_highlights')) {
        return (string) get_post_meta($id, 'bio_highlights', true);
    }

    return bruce_hamm_default_highlights_text();
}

function bruce_hamm_render_highlights()
{
    $allowed = [
        'a' => [
            'href' => true,
            'target' => true,
            'rel' => true,
        ],
        'em' => [],
        'strong' => [],
    ];
    $lines = preg_split('/\r\n|\r|\n/', bruce_hamm_highlight_html());
    $items = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line !== '') {
            $items[] = $line;
        }
    }
    if (!$items) {
        return;
    }
    echo '<div class="bio-highlights reveal"><h3>Highlights</h3><ul>';
    foreach ($items as $item) {
        echo '<li><span class="highlight-icon" aria-hidden="true">◈</span>' . wp_kses($item, $allowed) . '</li>';
    }
    echo '</ul></div>';
}

function bruce_hamm_render_bio_photos($photos)
{
    foreach ($photos as $photo) {
        $class = 'bio-image-card reveal';
        if (!empty($photo['wide'])) {
            $class .= ' bio-image-card-wide';
        }
        echo '<figure class="' . esc_attr($class) . '"><div class="image-frame">';
        echo '<img src="' . esc_url(bruce_hamm_resolve_url($photo['src'])) . '" alt="' . esc_attr($photo['alt']) . '">';
        echo '<div class="frame-glow"></div></div>';
        if (!empty($photo['caption'])) {
            echo '<figcaption>' . wp_kses_post($photo['caption']) . '</figcaption>';
        }
        echo '</figure>';
    }
}

function bruce_hamm_render_chapter_block($attributes)
{
    $year = isset($attributes['year']) ? (string) $attributes['year'] : '';
    $heading = isset($attributes['heading']) ? (string) $attributes['heading'] : '';
    $text = isset($attributes['text']) ? (string) $attributes['text'] : '';
    if ($year === '' && $heading === '' && trim(wp_strip_all_tags($text)) === '') {
        return '';
    }

    $inline = [
        'em' => [],
        'strong' => [],
        'br' => [],
    ];
    $body = [
        'a' => [
            'href' => true,
            'target' => true,
            'rel' => true,
        ],
        'em' => [],
        'strong' => [],
        'br' => [],
        'p' => [],
    ];

    $html = '<div class="bio-block reveal">';
    if ($year !== '') {
        $html .= '<span class="bio-year">' . esc_html($year) . '</span>';
    }
    if ($heading !== '') {
        $html .= '<h2>' . wp_kses($heading, $inline) . '</h2>';
    }
    if (trim($text) !== '') {
        $safe = wp_kses($text, $body);
        if (strpos($safe, '<p') === false) {
            $safe = wpautop($safe);
        }
        $html .= wp_kses($safe, $body);
    }
    $html .= '</div>';

    return $html;
}

function bruce_hamm_render_biography()
{
    $id = get_queried_object_id();
    $raw = $id ? get_post_field('post_content', $id) : '';
    if ($id && (bruce_hamm_content_ready() || ($raw && !bruce_hamm_should_replace_biography($raw)))) {
        echo apply_filters('the_content', $raw);
        return;
    }

    foreach (bruce_hamm_default_chapters() as $chapter) {
        echo bruce_hamm_render_chapter_block($chapter);
    }
}

function bruce_hamm_render_lessons_copy()
{
    $id = get_queried_object_id();
    $raw = $id ? get_post_field('post_content', $id) : '';
    if ($id && (bruce_hamm_content_ready() || ($raw && !bruce_hamm_should_replace_lessons($raw)))) {
        echo apply_filters('the_content', $raw);
        return;
    }

    foreach (bruce_hamm_default_lesson_paragraphs() as $paragraph) {
        echo '<p>' . esc_html($paragraph) . '</p>';
    }
}

function bruce_hamm_album_posts()
{
    if (!post_type_exists('bruce_album')) {
        return [];
    }

    return get_posts([
        'post_type' => 'bruce_album',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
    ]);
}

function bruce_hamm_album_from_post($post)
{
    $layout = get_post_meta($post->ID, 'album_layout', true);
    if (!in_array($layout, ['playable', 'coming_soon', 'other'], true)) {
        $layout = 'playable';
    }

    $stored = get_post_meta($post->ID, 'album_tracks', true);
    $tracks = [];
    if (is_array($stored)) {
        foreach ($stored as $track) {
            $audio_id = isset($track['audio_id']) ? (int) $track['audio_id'] : 0;
            $tracks[] = [
                'title' => isset($track['title']) ? (string) $track['title'] : '',
                'meta' => isset($track['meta']) ? (string) $track['meta'] : '',
                'audio' => $audio_id ? (string) wp_get_attachment_url($audio_id) : '',
                'duration' => isset($track['duration']) ? (string) $track['duration'] : '',
            ];
        }
    }

    $cover_id = (int) get_post_thumbnail_id($post);
    $alt = $cover_id ? (string) get_post_meta($cover_id, '_wp_attachment_image_alt', true) : '';
    if ($alt === '') {
        $alt = get_the_title($post);
    }

    return [
        'title' => get_the_title($post),
        'layout' => $layout,
        'cover' => $cover_id ? (string) wp_get_attachment_image_url($cover_id, 'large') : '',
        'cover_alt' => $alt,
        'tracks' => $tracks,
    ];
}

function bruce_hamm_albums()
{
    if (!bruce_hamm_content_ready()) {
        return bruce_hamm_default_albums();
    }

    return array_map('bruce_hamm_album_from_post', bruce_hamm_album_posts());
}

function bruce_hamm_render_audio($src)
{
    $src = bruce_hamm_resolve_url($src);
    if ($src === '') {
        return;
    }
    echo '<audio controls preload="metadata" src="' . esc_url($src) . '">Your browser does not support audio playback.</audio>';
}

function bruce_hamm_render_album_column($album)
{
    echo '<div class="album-column">';
    if (!empty($album['cover'])) {
        echo '<figure class="album-cover reveal"><div class="album-cover-frame">';
        echo '<img src="' . esc_url(bruce_hamm_resolve_url($album['cover'])) . '" alt="' . esc_attr($album['cover_alt']) . '">';
        echo '<div class="frame-glow"></div></div></figure>';
    }

    if ($album['layout'] === 'coming_soon') {
        echo '<div class="coming-soon reveal"><p class="coming-soon-label">Coming Soon</p><ul class="tracklist-preview">';
        foreach ($album['tracks'] as $track) {
            if ($track['title'] === '' && $track['duration'] === '') {
                continue;
            }
            echo '<li><span class="tracklist-name">' . esc_html($track['title']) . '</span>';
            if ($track['duration'] !== '') {
                echo '<span class="tracklist-duration">' . esc_html($track['duration']) . '</span>';
            }
            echo '</li>';
        }
        echo '</ul></div>';
    } else {
        echo '<ul class="track-list">';
        foreach ($album['tracks'] as $track) {
            if ($track['title'] === '' && $track['audio'] === '') {
                continue;
            }
            echo '<li class="track-card reveal"><div class="track-info">';
            echo '<h2 class="track-title">' . esc_html($track['title']) . '</h2>';
            if ($track['meta'] !== '') {
                echo '<p class="track-meta">' . esc_html($track['meta']) . '</p>';
            }
            echo '</div>';
            bruce_hamm_render_audio($track['audio']);
            echo '</li>';
        }
        echo '</ul>';
    }
    echo '</div>';
}

function bruce_hamm_render_other_album($album)
{
    echo '<div class="other-tracks">';
    echo '<h2 class="other-tracks-title reveal">' . esc_html($album['title']) . '</h2>';
    echo '<ul class="tracklist-preview other-tracks-list">';
    foreach ($album['tracks'] as $track) {
        if ($track['title'] === '' && $track['audio'] === '') {
            continue;
        }
        echo '<li class="other-track-item reveal"><span class="tracklist-name">' . esc_html($track['title']) . '</span>';
        bruce_hamm_render_audio($track['audio']);
        echo '</li>';
    }
    echo '</ul></div>';
}

function bruce_hamm_render_music()
{
    $albums = bruce_hamm_albums();
    $columns = [];
    $others = [];
    foreach ($albums as $album) {
        if ($album['layout'] === 'other') {
            $others[] = $album;
        } else {
            $columns[] = $album;
        }
    }

    if (!$columns && !$others) {
        echo '<div class="events-empty"><p>Recordings will be posted here.</p></div>';
        return;
    }

    if ($columns) {
        echo '<div class="music-layout">';
        foreach ($columns as $album) {
            bruce_hamm_render_album_column($album);
        }
        echo '</div>';
    }

    foreach ($others as $album) {
        bruce_hamm_render_other_album($album);
    }
}

function bruce_hamm_youtube_id($value)
{
    $value = trim((string) $value);
    if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~', $value, $matches)) {
        return $matches[1];
    }
    if (preg_match('~^[A-Za-z0-9_-]{11}$~', $value)) {
        return $value;
    }

    return '';
}

function bruce_hamm_videos()
{
    if (bruce_hamm_content_ready() && post_type_exists('bruce_video')) {
        $posts = get_posts([
            'post_type' => 'bruce_video',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
        ]);
        $videos = [];
        foreach ($posts as $post) {
            $id = bruce_hamm_youtube_id(get_post_meta($post->ID, 'video_url', true));
            if ($id === '') {
                continue;
            }
            $videos[] = [
                'title' => get_the_title($post),
                'id' => $id,
                'start' => absint(get_post_meta($post->ID, 'video_start', true)),
            ];
        }

        return $videos;
    }

    if (bruce_hamm_content_ready()) {
        return [];
    }

    $videos = [];
    foreach (bruce_hamm_default_videos() as $video) {
        $id = bruce_hamm_youtube_id($video['url']);
        if ($id === '') {
            continue;
        }
        $videos[] = [
            'title' => $video['title'],
            'id' => $id,
            'start' => (int) $video['start'],
        ];
    }

    return $videos;
}

function bruce_hamm_render_videos()
{
    $videos = bruce_hamm_videos();
    if (!$videos) {
        echo '<div class="events-empty"><p>Concert videos will be posted here.</p></div>';
        return;
    }

    echo '<div class="video-grid">';
    foreach ($videos as $video) {
        $start = (int) $video['start'];
        $watch = 'https://www.youtube.com/watch?v=' . rawurlencode($video['id']);
        if ($start > 0) {
            $watch .= '&t=' . $start . 's';
        }
        $thumb = 'https://img.youtube.com/vi/' . rawurlencode($video['id']) . '/hqdefault.jpg';
        echo '<article class="video-card reveal"><div class="video-frame video-lazy" data-youtube-id="' . esc_attr($video['id']) . '"';
        if ($start > 0) {
            echo ' data-youtube-start="' . esc_attr((string) $start) . '"';
        }
        echo ' data-youtube-title="' . esc_attr($video['title']) . '">';
        echo '<button type="button" class="video-play-btn" aria-label="' . esc_attr('Play ' . $video['title']) . '">';
        echo '<img src="' . esc_url($thumb) . '" alt="' . esc_attr($video['title'] . ' thumbnail') . '" loading="lazy">';
        echo '<span class="video-play-icon" aria-hidden="true"></span></button></div>';
        echo '<p class="video-title">' . esc_html($video['title']) . '</p>';
        echo '<p class="video-fallback"><a href="' . esc_url($watch) . '" target="_blank" rel="noopener noreferrer">Watch on YouTube</a></p>';
        echo '</article>';
    }
    echo '</div>';
}

function bruce_hamm_channel_field($key, $default)
{
    $page = get_page_by_path('videos');
    if (!$page) {
        return $default;
    }

    return bruce_hamm_meta_or_default($page->ID, $key, $default);
}

function bruce_hamm_render_video_channel()
{
    $defaults = bruce_hamm_default_channel();
    $title = bruce_hamm_channel_field('video_channel_title', $defaults['title']);
    $text = bruce_hamm_channel_field('video_channel_text', $defaults['text']);
    $url = bruce_hamm_channel_field('video_channel_url', $defaults['url']);
    $label = bruce_hamm_channel_field('video_channel_label', $defaults['label']);
    $page = get_page_by_path('videos');
    $image_chosen = $page && metadata_exists('post', $page->ID, 'video_channel_image');
    $image_id = $image_chosen ? absint(get_post_meta($page->ID, 'video_channel_image', true)) : 0;
    if ($image_id) {
        $src = (string) wp_get_attachment_image_url($image_id, 'large');
        $alt = (string) get_post_meta($image_id, '_wp_attachment_image_alt', true);
        if ($alt === '') {
            $alt = $defaults['alt'];
        }
    } elseif (!$image_chosen) {
        $src = bruce_hamm_asset($defaults['image']);
        $alt = $defaults['alt'];
    } else {
        $src = '';
        $alt = '';
    }
    if ($src === '' && $title === '' && $text === '' && $url === '') {
        return;
    }
    ?>
    <div class="video-channels">
      <div class="content-card reveal video-channel-card">
        <div class="video-channel-row">
          <?php if ($src !== '') : ?>
          <figure class="video-channel-photo">
            <div class="image-frame">
              <img src="<?php echo esc_url($src); ?>" alt="<?php echo esc_attr($alt); ?>">
              <div class="frame-glow"></div>
            </div>
          </figure>
          <?php endif; ?>
          <div class="video-channel-copy">
            <?php if ($title !== '') : ?>
              <h2 class="video-channel-title"><?php echo esc_html($title); ?></h2>
            <?php endif; ?>
            <?php if ($text !== '') : ?>
              <p><?php echo esc_html($text); ?></p>
            <?php endif; ?>
            <?php if ($url !== '' && $label !== '') : ?>
              <p>
                <a href="<?php echo esc_url($url); ?>" class="btn btn-primary" target="_blank" rel="noopener noreferrer">
                  <?php echo esc_html($label); ?>
                </a>
              </p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <?php
}

function bruce_hamm_formspree_id()
{
    $stored = get_option('bruce_hamm_formspree_id', '');
    if (!is_string($stored) || $stored === '') {
        $stored = 'maqgqnee';
    }

    return apply_filters('bruce_hamm_formspree_id', $stored);
}

function bruce_hamm_formspree_endpoint()
{
    $id = bruce_hamm_formspree_id();
    if (!is_string($id) || $id === '' || $id === 'YOUR_FORMSPREE_FORM_ID') {
        return '';
    }
    if (strpos($id, '@') !== false) {
        return 'https://formspree.io/' . rawurlencode($id);
    }

    return 'https://formspree.io/f/' . rawurlencode($id);
}

function bruce_hamm_search_blob($slug)
{
    $bits = [];
    $page = get_page_by_path($slug === 'home' ? 'home' : $slug);
    if ($page) {
        $bits[] = wp_strip_all_tags($page->post_content);
        $bits[] = get_post_meta($page->ID, 'page_subtitle', true);
        $bits[] = get_post_meta($page->ID, 'page_eyebrow', true);
        $bits[] = get_post_meta($page->ID, 'bio_highlights', true);
        $bits[] = get_post_meta($page->ID, 'video_channel_text', true);
        $bits[] = get_post_meta($page->ID, 'hero_title_1', true);
        $bits[] = get_post_meta($page->ID, 'hero_title_2', true);
    }

    $photo_map = [
        'home' => 'home',
        'gallery' => 'gallery',
        'lessons' => 'lessons',
        'biography' => 'biography',
    ];
    if (isset($photo_map[$slug])) {
        foreach (bruce_hamm_photos($photo_map[$slug]) as $photo) {
            $bits[] = $photo['alt'];
            $bits[] = wp_strip_all_tags($photo['caption']);
        }
    }

    if ($slug === 'music') {
        foreach (bruce_hamm_albums() as $album) {
            $bits[] = $album['title'];
            foreach ($album['tracks'] as $track) {
                $bits[] = $track['title'];
                $bits[] = $track['meta'];
            }
        }
    }

    if ($slug === 'videos') {
        foreach (bruce_hamm_videos() as $video) {
            $bits[] = $video['title'];
        }
    }

    if ($slug === 'events' && post_type_exists('bruce_event')) {
        $events = get_posts([
            'post_type' => 'bruce_event',
            'post_status' => 'publish',
            'posts_per_page' => -1,
        ]);
        foreach ($events as $event) {
            $bits[] = $event->post_title;
            $bits[] = wp_strip_all_tags($event->post_content);
            $bits[] = get_post_meta($event->ID, 'event_venue', true);
            $bits[] = get_post_meta($event->ID, 'event_date_display', true);
        }
    }

    $text = strtolower(wp_strip_all_tags(implode(' ', $bits)));
    $text = preg_replace('/\s+/', ' ', $text);

    return trim((string) $text);
}
