<?php
if (!defined('ABSPATH')) {
    exit;
}

function bruce_hamm_placement_choices()
{
    return [
        'gallery' => 'Gallery',
        'home' => 'Homepage slideshow',
        'lessons' => 'Lessons slideshow',
        'biography' => 'Biography sidebar',
    ];
}

function bruce_hamm_layout_choices()
{
    return [
        'standard' => 'Standard',
        'wide' => 'Wide',
        'portrait' => 'Portrait',
    ];
}

function bruce_hamm_album_layout_choices()
{
    return [
        'playable' => 'Album with playable tracks',
        'coming_soon' => 'Album marked coming soon',
        'other' => 'Other tracks section',
    ];
}

function bruce_hamm_register_content_types()
{
    register_post_type('bruce_photo', [
        'labels' => [
            'name' => 'Photos',
            'singular_name' => 'Photo',
            'add_new_item' => 'Add Photo',
            'edit_item' => 'Edit Photo',
            'menu_name' => 'Photos',
            'not_found' => 'No photos yet',
            'search_items' => 'Search photos',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'exclude_from_search' => true,
        'publicly_queryable' => false,
        'rewrite' => false,
        'query_var' => false,
        'menu_icon' => 'dashicons-format-image',
        'menu_position' => 21,
        'supports' => ['title', 'thumbnail', 'page-attributes'],
    ]);

    register_post_type('bruce_album', [
        'labels' => [
            'name' => 'Music',
            'singular_name' => 'Album',
            'add_new_item' => 'Add Album',
            'edit_item' => 'Edit Album',
            'menu_name' => 'Music',
            'not_found' => 'No albums yet',
            'search_items' => 'Search music',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'exclude_from_search' => true,
        'publicly_queryable' => false,
        'rewrite' => false,
        'query_var' => false,
        'menu_icon' => 'dashicons-format-audio',
        'menu_position' => 22,
        'supports' => ['title', 'thumbnail', 'page-attributes'],
    ]);

    register_post_type('bruce_video', [
        'labels' => [
            'name' => 'Videos',
            'singular_name' => 'Video',
            'add_new_item' => 'Add Video',
            'edit_item' => 'Edit Video',
            'menu_name' => 'Videos',
            'not_found' => 'No videos yet',
            'search_items' => 'Search videos',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'exclude_from_search' => true,
        'publicly_queryable' => false,
        'rewrite' => false,
        'query_var' => false,
        'menu_icon' => 'dashicons-video-alt3',
        'menu_position' => 23,
        'supports' => ['title', 'page-attributes'],
    ]);
}

add_action('init', 'bruce_hamm_register_content_types');

function bruce_hamm_register_chapter_block()
{
    wp_register_script(
        'bruce-hamm-chapter',
        get_template_directory_uri() . '/assets/js/blocks.js',
        ['wp-blocks', 'wp-element', 'wp-block-editor'],
        BRUCE_HAMM_VERSION,
        true
    );

    wp_register_style(
        'bruce-hamm-editor',
        get_template_directory_uri() . '/assets/css/editor.css',
        [],
        BRUCE_HAMM_VERSION
    );

    register_block_type('bruce-hamm/chapter', [
        'api_version' => 3,
        'editor_script' => 'bruce-hamm-chapter',
        'editor_style' => 'bruce-hamm-editor',
        'render_callback' => 'bruce_hamm_render_chapter_block',
        'attributes' => [
            'year' => ['type' => 'string', 'default' => ''],
            'heading' => ['type' => 'string', 'default' => ''],
            'text' => ['type' => 'string', 'default' => ''],
        ],
    ]);
}

add_action('init', 'bruce_hamm_register_chapter_block');

function bruce_hamm_admin_order($query)
{
    if (!is_admin() || !$query->is_main_query()) {
        return;
    }
    $type = $query->get('post_type');
    if (!in_array($type, ['bruce_photo', 'bruce_album', 'bruce_video'], true)) {
        return;
    }
    if (!$query->get('orderby')) {
        $query->set('orderby', 'menu_order');
        $query->set('order', 'ASC');
    }
}

add_action('pre_get_posts', 'bruce_hamm_admin_order');

function bruce_hamm_photo_columns($columns)
{
    $next = [];
    foreach ($columns as $key => $label) {
        $next[$key] = $label;
        if ($key === 'title') {
            $next['bruce_image'] = 'Image';
            $next['bruce_placement'] = 'Placement';
        }
    }

    return $next;
}

add_filter('manage_bruce_photo_posts_columns', 'bruce_hamm_photo_columns');

function bruce_hamm_photo_column($column, $post_id)
{
    if ($column === 'bruce_image') {
        echo get_the_post_thumbnail($post_id, [64, 64]);
    }
    if ($column === 'bruce_placement') {
        $choices = bruce_hamm_placement_choices();
        $value = get_post_meta($post_id, 'photo_placement', true);
        echo esc_html(isset($choices[$value]) ? $choices[$value] : '');
    }
}

add_action('manage_bruce_photo_posts_custom_column', 'bruce_hamm_photo_column', 10, 2);

function bruce_hamm_album_columns($columns)
{
    $columns['bruce_layout'] = 'Shown as';

    return $columns;
}

add_filter('manage_bruce_album_posts_columns', 'bruce_hamm_album_columns');

function bruce_hamm_album_column($column, $post_id)
{
    if ($column !== 'bruce_layout') {
        return;
    }
    $choices = bruce_hamm_album_layout_choices();
    $value = get_post_meta($post_id, 'album_layout', true);
    echo esc_html(isset($choices[$value]) ? $choices[$value] : '');
}

add_action('manage_bruce_album_posts_custom_column', 'bruce_hamm_album_column', 10, 2);

function bruce_hamm_content_meta_boxes($post)
{
    if ($post->post_type === 'bruce_photo') {
        add_meta_box('bruce_hamm_photo_details', 'Where this photo appears', 'bruce_hamm_render_photo_box', 'bruce_photo', 'normal', 'high');
    }
    if ($post->post_type === 'bruce_album') {
        add_meta_box('bruce_hamm_album_details', 'Tracks', 'bruce_hamm_render_album_box', 'bruce_album', 'normal', 'high');
    }
    if ($post->post_type === 'bruce_video') {
        add_meta_box('bruce_hamm_video_details', 'YouTube video', 'bruce_hamm_render_video_box', 'bruce_video', 'normal', 'high');
    }
}

add_action('add_meta_boxes', 'bruce_hamm_content_meta_boxes');

function bruce_hamm_render_photo_box($post)
{
    wp_nonce_field('bruce_hamm_photo_meta', 'bruce_hamm_photo_nonce');
    $placement = get_post_meta($post->ID, 'photo_placement', true) ?: 'gallery';
    $layout = get_post_meta($post->ID, 'photo_layout', true) ?: 'standard';
    $wide = get_post_meta($post->ID, 'photo_wide', true) === '1';
    $alt = get_post_meta($post->ID, 'photo_alt', true);
    $caption = get_post_meta($post->ID, 'photo_caption', true);
    ?>
    <p>Set the picture with <strong>Featured image</strong> in the sidebar. The <strong>Order</strong> field controls the sequence. Lower numbers come first.</p>
    <p>
      <label for="photo_placement"><strong>Placement</strong></label><br>
      <select id="photo_placement" name="photo_placement">
        <?php foreach (bruce_hamm_placement_choices() as $value => $label) : ?>
          <option value="<?php echo esc_attr($value); ?>" <?php selected($placement, $value); ?>><?php echo esc_html($label); ?></option>
        <?php endforeach; ?>
      </select>
    </p>
    <p>
      <label for="photo_layout"><strong>Gallery crop</strong></label><br>
      <select id="photo_layout" name="photo_layout">
        <?php foreach (bruce_hamm_layout_choices() as $value => $label) : ?>
          <option value="<?php echo esc_attr($value); ?>" <?php selected($layout, $value); ?>><?php echo esc_html($label); ?></option>
        <?php endforeach; ?>
      </select>
    </p>
    <p class="description">Wide and portrait crops are used on the Gallery page.</p>
    <p>
      <label>
        <input type="checkbox" name="photo_wide" value="1" <?php checked($wide); ?>>
        Full width in the biography sidebar
      </label>
    </p>
    <p>
      <label for="photo_alt"><strong>Alt text</strong></label><br>
      <input type="text" class="widefat" id="photo_alt" name="photo_alt" value="<?php echo esc_attr($alt); ?>">
    </p>
    <p>
      <label for="photo_caption"><strong>Caption</strong></label><br>
      <textarea class="widefat" rows="4" id="photo_caption" name="photo_caption"><?php echo esc_textarea($caption); ?></textarea>
    </p>
    <p class="description">Captions are shown under biography photos. You can use &lt;br&gt; and &lt;em&gt;.</p>
    <?php
}

function bruce_hamm_render_album_box($post)
{
    wp_nonce_field('bruce_hamm_album_meta', 'bruce_hamm_album_nonce');
    $layout = get_post_meta($post->ID, 'album_layout', true) ?: 'playable';
    $tracks = get_post_meta($post->ID, 'album_tracks', true);
    if (!is_array($tracks) || !$tracks) {
        $tracks = [
            ['title' => '', 'meta' => '', 'audio_id' => 0, 'duration' => ''],
        ];
    }
    ?>
    <p>Set the cover with <strong>Featured image</strong>. Use <strong>Order</strong> to arrange albums. Playable albums and coming-soon albums sit side by side. An “other tracks” album is listed underneath.</p>
    <p>
      <label for="album_layout"><strong>Layout</strong></label><br>
      <select id="album_layout" name="album_layout">
        <?php foreach (bruce_hamm_album_layout_choices() as $value => $label) : ?>
          <option value="<?php echo esc_attr($value); ?>" <?php selected($layout, $value); ?>><?php echo esc_html($label); ?></option>
        <?php endforeach; ?>
      </select>
    </p>
    <table class="widefat" id="bruce-tracks">
      <thead>
        <tr>
          <th>Title</th>
          <th>Credit line</th>
          <th>Audio file</th>
          <th>Duration</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tracks as $track) : ?>
          <?php
            $audio_id = isset($track['audio_id']) ? (int) $track['audio_id'] : 0;
            $audio_label = 'No file selected';
            if ($audio_id) {
                $file = get_attached_file($audio_id);
                $audio_label = $file ? basename($file) : ('File #' . $audio_id);
            }
            ?>
          <tr>
            <td><input type="text" class="widefat" name="album_track_title[]" value="<?php echo esc_attr(isset($track['title']) ? $track['title'] : ''); ?>"></td>
            <td><input type="text" class="widefat" name="album_track_meta[]" value="<?php echo esc_attr(isset($track['meta']) ? $track['meta'] : ''); ?>" placeholder="Sarod · Recording"></td>
            <td>
              <input type="hidden" class="track-audio-id" name="album_track_audio[]" value="<?php echo esc_attr((string) $audio_id); ?>">
              <span class="track-audio-name"><?php echo esc_html($audio_label); ?></span><br>
              <button type="button" class="button bruce-select-audio">Upload or choose audio</button>
            </td>
            <td><input type="text" class="widefat" name="album_track_duration[]" value="<?php echo esc_attr(isset($track['duration']) ? $track['duration'] : ''); ?>" placeholder="22.25"></td>
            <td><button type="button" class="button-link bruce-remove-track">Remove</button></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <p><button type="button" class="button bruce-add-track">Add track</button></p>
    <p class="description">Upload an audio file for playable tracks. For a coming-soon album, leave the audio empty and fill in Duration.</p>
    <?php
}

function bruce_hamm_render_video_box($post)
{
    wp_nonce_field('bruce_hamm_video_meta', 'bruce_hamm_video_nonce');
    $url = get_post_meta($post->ID, 'video_url', true);
    $start = get_post_meta($post->ID, 'video_start', true);
    ?>
    <p>Paste a YouTube link. The title above is the label on the play button. <strong>Order</strong> controls the sequence.</p>
    <p>
      <label for="video_url"><strong>YouTube URL</strong></label><br>
      <input type="text" class="widefat" id="video_url" name="video_url" value="<?php echo esc_attr($url); ?>" placeholder="https://www.youtube.com/watch?v=...">
    </p>
    <p>
      <label for="video_start"><strong>Start time in seconds</strong></label><br>
      <input type="number" min="0" step="1" id="video_start" name="video_start" value="<?php echo esc_attr($start); ?>">
    </p>
    <?php
}

function bruce_hamm_page_meta_boxes($post)
{
    $front_id = (int) get_option('page_on_front');
    $is_home = $post->post_name === 'home' || ($front_id && (int) $post->ID === $front_id);

    if ($is_home) {
        add_meta_box('bruce_hamm_home_text', 'Homepage text', 'bruce_hamm_render_home_box', 'page', 'normal', 'high');
    } else {
        add_meta_box('bruce_hamm_page_header', 'Page header', 'bruce_hamm_render_header_box', 'page', 'side', 'high');
    }

    if ($post->post_name === 'biography') {
        add_meta_box('bruce_hamm_highlights', 'Highlights', 'bruce_hamm_render_highlights_box', 'page', 'normal', 'default');
    }
    if ($post->post_name === 'videos') {
        add_meta_box('bruce_hamm_channel', 'YouTube channel', 'bruce_hamm_render_channel_box', 'page', 'normal', 'default');
    }
}

add_action('add_meta_boxes_page', 'bruce_hamm_page_meta_boxes');

function bruce_hamm_render_header_box($post)
{
    wp_nonce_field('bruce_hamm_page_meta', 'bruce_hamm_page_nonce');
    $headers = bruce_hamm_default_headers();
    $defaults = isset($headers[$post->post_name]) ? $headers[$post->post_name] : ['eyebrow' => '', 'subtitle' => ''];
    $eyebrow = metadata_exists('post', $post->ID, 'page_eyebrow')
        ? (string) get_post_meta($post->ID, 'page_eyebrow', true)
        : $defaults['eyebrow'];
    $subtitle = metadata_exists('post', $post->ID, 'page_subtitle')
        ? (string) get_post_meta($post->ID, 'page_subtitle', true)
        : $defaults['subtitle'];
    ?>
    <p>
      <label for="page_eyebrow"><strong>Eyebrow</strong></label><br>
      <input type="text" class="widefat" id="page_eyebrow" name="page_eyebrow" value="<?php echo esc_attr($eyebrow); ?>">
    </p>
    <p>
      <label for="page_subtitle"><strong>Subtitle</strong></label><br>
      <textarea class="widefat" rows="4" id="page_subtitle" name="page_subtitle"><?php echo esc_textarea($subtitle); ?></textarea>
    </p>
    <?php
}

function bruce_hamm_render_home_box($post)
{
    wp_nonce_field('bruce_hamm_page_meta', 'bruce_hamm_page_nonce');
    $defaults = bruce_hamm_default_home_fields();
    $fields = [
        'hero_eyebrow' => 'Eyebrow',
        'hero_title_1' => 'Title, first line',
        'hero_title_2' => 'Title, second line',
        'hero_stat_1_value' => 'First statistic',
        'hero_stat_1_label' => 'First statistic label',
        'hero_stat_2_value' => 'Second statistic',
        'hero_stat_2_label' => 'Second statistic label',
        'hero_stat_3_value' => 'Third statistic',
        'hero_stat_3_label' => 'Third statistic label',
    ];
    echo '<p>The introduction under the title is the main text area. Slideshow photos are under Photos, with placement set to Homepage slideshow.</p>';
    foreach ($fields as $key => $label) {
        $value = metadata_exists('post', $post->ID, $key)
            ? (string) get_post_meta($post->ID, $key, true)
            : $defaults[$key];
        echo '<p><label for="' . esc_attr($key) . '"><strong>' . esc_html($label) . '</strong></label><br>';
        echo '<input type="text" class="widefat" id="' . esc_attr($key) . '" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '"></p>';
    }
}

function bruce_hamm_render_highlights_box($post)
{
    wp_nonce_field('bruce_hamm_page_meta', 'bruce_hamm_page_nonce');
    $value = get_post_meta($post->ID, 'bio_highlights', true);
    if ($value === '' && !metadata_exists('post', $post->ID, 'bio_highlights')) {
        $value = bruce_hamm_default_highlights_text();
    }
    ?>
    <p>One highlight per line. These appear in the biography sidebar. A line can include a link, for example <code>&lt;a href="https://pathofraga.org"&gt;Path of Raga Foundation&lt;/a&gt;</code>.</p>
    <textarea class="widefat" rows="8" id="bio_highlights" name="bio_highlights"><?php echo esc_textarea($value); ?></textarea>
    <?php
}

function bruce_hamm_render_channel_box($post)
{
    wp_nonce_field('bruce_hamm_page_meta', 'bruce_hamm_page_nonce');
    $defaults = bruce_hamm_default_channel();
    $title = metadata_exists('post', $post->ID, 'video_channel_title')
        ? (string) get_post_meta($post->ID, 'video_channel_title', true)
        : $defaults['title'];
    $text = metadata_exists('post', $post->ID, 'video_channel_text')
        ? (string) get_post_meta($post->ID, 'video_channel_text', true)
        : $defaults['text'];
    $url = metadata_exists('post', $post->ID, 'video_channel_url')
        ? (string) get_post_meta($post->ID, 'video_channel_url', true)
        : $defaults['url'];
    $label = metadata_exists('post', $post->ID, 'video_channel_label')
        ? (string) get_post_meta($post->ID, 'video_channel_label', true)
        : $defaults['label'];
    $image_id = absint(get_post_meta($post->ID, 'video_channel_image', true));
    ?>
    <p>Concert videos themselves are added under Videos. This box is the channel card at the bottom of the page.</p>
    <p>
      <label for="video_channel_title"><strong>Heading</strong></label><br>
      <input type="text" class="widefat" id="video_channel_title" name="video_channel_title" value="<?php echo esc_attr($title); ?>">
    </p>
    <p>
      <label for="video_channel_text"><strong>Text</strong></label><br>
      <textarea class="widefat" rows="3" id="video_channel_text" name="video_channel_text"><?php echo esc_textarea($text); ?></textarea>
    </p>
    <p>
      <label for="video_channel_url"><strong>Channel URL</strong></label><br>
      <input type="url" class="widefat" id="video_channel_url" name="video_channel_url" value="<?php echo esc_attr($url); ?>">
    </p>
    <p>
      <label for="video_channel_label"><strong>Button label</strong></label><br>
      <input type="text" class="widefat" id="video_channel_label" name="video_channel_label" value="<?php echo esc_attr($label); ?>">
    </p>
    <p>
      <label><strong>Photo</strong></label><br>
      <input type="hidden" id="video_channel_image" name="video_channel_image" value="<?php echo esc_attr((string) $image_id); ?>">
      <span class="bruce-image-preview" id="video_channel_image_preview">
        <?php if ($image_id) : ?>
          <?php echo wp_get_attachment_image($image_id, [240, 240]); ?>
        <?php endif; ?>
      </span><br>
      <button type="button" class="button bruce-select-image-field" data-target="#video_channel_image" data-preview="#video_channel_image_preview">Choose photo</button>
      <button type="button" class="button bruce-clear-image-field" data-target="#video_channel_image" data-preview="#video_channel_image_preview">Remove</button>
    </p>
    <?php
}

function bruce_hamm_page_hint($post)
{
    if (!$post instanceof WP_Post || $post->post_type !== 'page') {
        return;
    }

    $hints = [
        'home' => 'Edit the introduction in the main text area. Titles and the three statistics are in Homepage text. Slideshow photos are under Photos, with placement set to Homepage slideshow.',
        'biography' => 'Each chapter in the main text area is a Biography chapter block. Add another with the block inserter. Highlights are in the Highlights box. Sidebar photos are under Photos, with placement set to Biography sidebar.',
        'gallery' => 'Add and rearrange photos under Photos, with placement set to Gallery. Wide and portrait crops are set on each photo. Header lines are in Page header.',
        'music' => 'Albums, cover art, and audio files are under Music. Header lines are in Page header. Text added in the main area is shown above the albums.',
        'videos' => 'Add a video under Videos by pasting a YouTube link. Videos that were already embedded on this page are listed there, using the caption as the title. The channel card is in YouTube channel. Header lines are in Page header.',
        'events' => 'Add concerts under Events. Set the date, venue, description, and poster there. Header lines are in Page header.',
        'lessons' => 'Edit the lesson description in the main text area. Slideshow photos are under Photos, with placement set to Lessons slideshow. Header lines are in Page header.',
        'contact' => 'The form sends messages through Formspree. Set the form ID under Settings → Bruce Hamm. Header lines are in Page header. Text added in the main area is shown above the form.',
    ];

    if (empty($hints[$post->post_name])) {
        return;
    }

    echo '<div class="notice notice-info inline" style="margin:12px 0;"><p>' . esc_html($hints[$post->post_name]) . '</p></div>';
}

add_action('edit_form_after_title', 'bruce_hamm_page_hint');

function bruce_hamm_save_photo_meta($post_id)
{
    if (!isset($_POST['bruce_hamm_photo_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bruce_hamm_photo_nonce'])), 'bruce_hamm_photo_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $placement = isset($_POST['photo_placement']) ? sanitize_key(wp_unslash($_POST['photo_placement'])) : 'gallery';
    if (!isset(bruce_hamm_placement_choices()[$placement])) {
        $placement = 'gallery';
    }
    $layout = isset($_POST['photo_layout']) ? sanitize_key(wp_unslash($_POST['photo_layout'])) : 'standard';
    if (!isset(bruce_hamm_layout_choices()[$layout])) {
        $layout = 'standard';
    }

    update_post_meta($post_id, 'photo_placement', $placement);
    update_post_meta($post_id, 'photo_layout', $layout);
    update_post_meta($post_id, 'photo_wide', empty($_POST['photo_wide']) ? '' : '1');
    update_post_meta($post_id, 'photo_alt', isset($_POST['photo_alt']) ? sanitize_text_field(wp_unslash($_POST['photo_alt'])) : '');
    update_post_meta($post_id, 'photo_caption', isset($_POST['photo_caption']) ? wp_kses_post(wp_unslash($_POST['photo_caption'])) : '');
}

add_action('save_post_bruce_photo', 'bruce_hamm_save_photo_meta');

function bruce_hamm_save_album_meta($post_id)
{
    if (!isset($_POST['bruce_hamm_album_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bruce_hamm_album_nonce'])), 'bruce_hamm_album_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $layout = isset($_POST['album_layout']) ? sanitize_key(wp_unslash($_POST['album_layout'])) : 'playable';
    if (!isset(bruce_hamm_album_layout_choices()[$layout])) {
        $layout = 'playable';
    }
    update_post_meta($post_id, 'album_layout', $layout);

    $titles = isset($_POST['album_track_title']) && is_array($_POST['album_track_title']) ? wp_unslash($_POST['album_track_title']) : [];
    $metas = isset($_POST['album_track_meta']) && is_array($_POST['album_track_meta']) ? wp_unslash($_POST['album_track_meta']) : [];
    $audios = isset($_POST['album_track_audio']) && is_array($_POST['album_track_audio']) ? wp_unslash($_POST['album_track_audio']) : [];
    $durations = isset($_POST['album_track_duration']) && is_array($_POST['album_track_duration']) ? wp_unslash($_POST['album_track_duration']) : [];
    $tracks = [];

    foreach ($titles as $index => $title) {
        $title = sanitize_text_field($title);
        $meta = sanitize_text_field(isset($metas[$index]) ? $metas[$index] : '');
        $audio_id = absint(isset($audios[$index]) ? $audios[$index] : 0);
        if ($audio_id && get_post_type($audio_id) !== 'attachment') {
            $audio_id = 0;
        }
        $duration = sanitize_text_field(isset($durations[$index]) ? $durations[$index] : '');
        if ($title === '' && $meta === '' && !$audio_id && $duration === '') {
            continue;
        }
        $tracks[] = [
            'title' => $title,
            'meta' => $meta,
            'audio_id' => $audio_id,
            'duration' => $duration,
        ];
    }

    update_post_meta($post_id, 'album_tracks', $tracks);
}

add_action('save_post_bruce_album', 'bruce_hamm_save_album_meta');

function bruce_hamm_save_video_meta($post_id)
{
    if (!isset($_POST['bruce_hamm_video_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bruce_hamm_video_nonce'])), 'bruce_hamm_video_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $url = isset($_POST['video_url']) ? sanitize_text_field(wp_unslash($_POST['video_url'])) : '';
    update_post_meta($post_id, 'video_url', $url);
    update_post_meta($post_id, 'video_start', isset($_POST['video_start']) ? absint(wp_unslash($_POST['video_start'])) : 0);
}

add_action('save_post_bruce_video', 'bruce_hamm_save_video_meta');

function bruce_hamm_save_page_meta($post_id)
{
    if (!isset($_POST['bruce_hamm_page_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['bruce_hamm_page_nonce'])), 'bruce_hamm_page_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $text_keys = [
        'page_eyebrow',
        'page_subtitle',
        'hero_eyebrow',
        'hero_title_1',
        'hero_title_2',
        'hero_stat_1_value',
        'hero_stat_1_label',
        'hero_stat_2_value',
        'hero_stat_2_label',
        'hero_stat_3_value',
        'hero_stat_3_label',
        'video_channel_title',
        'video_channel_text',
        'video_channel_label',
        'bio_highlights',
    ];

    foreach ($text_keys as $key) {
        if (!isset($_POST[$key])) {
            continue;
        }
        $value = wp_unslash($_POST[$key]);
        if ($key === 'bio_highlights' || $key === 'page_subtitle' || $key === 'video_channel_text') {
            $value = wp_kses_post($value);
        } else {
            $value = sanitize_text_field($value);
        }
        update_post_meta($post_id, $key, $value);
    }

    if (isset($_POST['video_channel_url'])) {
        update_post_meta($post_id, 'video_channel_url', esc_url_raw(wp_unslash($_POST['video_channel_url'])));
    }
    if (isset($_POST['video_channel_image'])) {
        $image_id = absint(wp_unslash($_POST['video_channel_image']));
        $image_existed = metadata_exists('post', $post_id, 'video_channel_image');
        $image_touched = !empty($_POST['video_channel_image_touched']);
        if ($image_id || $image_existed || $image_touched) {
            update_post_meta($post_id, 'video_channel_image', $image_id);
        }
    }
}

add_action('save_post_page', 'bruce_hamm_save_page_meta');

function bruce_hamm_clear_search_cache()
{
    delete_transient('bruce_hamm_search_pages');
}

add_action('save_post', 'bruce_hamm_clear_search_cache');

function bruce_hamm_admin_assets($hook)
{
    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }
    $screen = get_current_screen();
    if (!$screen || !in_array($screen->post_type, ['bruce_photo', 'bruce_album', 'bruce_video', 'bruce_event', 'page'], true)) {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_script(
        'bruce-hamm-admin',
        get_template_directory_uri() . '/assets/js/admin.js',
        ['jquery'],
        BRUCE_HAMM_VERSION,
        true
    );
}

add_action('admin_enqueue_scripts', 'bruce_hamm_admin_assets');

function bruce_hamm_sanitize_formspree_id($value)
{
    $value = trim(sanitize_text_field((string) $value));
    if ($value === '') {
        return 'maqgqnee';
    }
    if (preg_match('~formspree\.io/(?:f/)?([A-Za-z0-9]+)/?~', $value, $matches)) {
        return $matches[1];
    }
    if (preg_match('~^[A-Za-z0-9]+$~', $value)) {
        return $value;
    }

    add_settings_error(
        'bruce_hamm_formspree_id',
        'invalid',
        'Enter the Formspree form ID or the full form URL.'
    );

    $previous = get_option('bruce_hamm_formspree_id', 'maqgqnee');

    return is_string($previous) && $previous !== '' ? $previous : 'maqgqnee';
}

function bruce_hamm_register_settings()
{
    register_setting('bruce_hamm_settings', 'bruce_hamm_formspree_id', [
        'type' => 'string',
        'sanitize_callback' => 'bruce_hamm_sanitize_formspree_id',
        'default' => 'maqgqnee',
    ]);
}

add_action('admin_init', 'bruce_hamm_register_settings');

function bruce_hamm_settings_menu()
{
    add_options_page(
        'Bruce Hamm',
        'Bruce Hamm',
        'manage_options',
        'bruce-hamm',
        'bruce_hamm_render_settings_page'
    );
}

add_action('admin_menu', 'bruce_hamm_settings_menu');

function bruce_hamm_render_settings_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $id = bruce_hamm_formspree_id();
    $endpoint = bruce_hamm_formspree_endpoint();
    ?>
    <div class="wrap">
      <h1>Bruce Hamm</h1>
      <p>Pages, photos, music, videos, and concerts are edited from the left-hand menu. This screen is only the contact form.</p>
      <form action="options.php" method="post">
        <?php settings_fields('bruce_hamm_settings'); ?>
        <table class="form-table" role="presentation">
          <tr>
            <th scope="row"><label for="bruce_hamm_formspree_id">Formspree form ID</label></th>
            <td>
              <input name="bruce_hamm_formspree_id" id="bruce_hamm_formspree_id" type="text" class="regular-text" value="<?php echo esc_attr($id); ?>">
              <p class="description">Paste the form ID, such as <code>maqgqnee</code>, or the full URL <code>https://formspree.io/f/maqgqnee</code>.</p>
              <?php if ($endpoint) : ?>
                <p class="description">The contact page posts to <code><?php echo esc_html($endpoint); ?></code>.</p>
              <?php endif; ?>
            </td>
          </tr>
        </table>
        <?php submit_button('Save form ID'); ?>
      </form>
      <h2>If a message does not arrive</h2>
      <ul style="list-style:disc;padding-left:1.25rem;max-width:46rem;">
        <li>Formspree emails the notification address saved in the Formspree account. WordPress does not store these messages.</li>
        <li>Open <a href="https://formspree.io/forms" target="_blank" rel="noopener noreferrer">formspree.io/forms</a>, choose this form, and confirm the notification email.</li>
        <li>Check the spam folder for that address.</li>
        <li>If the form is restricted to certain websites, add this site’s domain.</li>
        <li>The form ID <code>maqgqnee</code> is a live Formspree form and accepts submissions.</li>
      </ul>
    </div>
    <?php
}
