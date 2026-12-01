import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { describe, expect, it } from 'vitest';
import {
  contentWithoutVideoEmbeds,
  extractYoutubeVideos,
  isPlaceholderContent,
  musicContentDuplicatesAlbums,
  optionalIntroContent,
  shouldPersistChannelImage,
  youtubeStartSeconds,
} from './theme-rules.js';

const root = resolve(import.meta.dirname, '..');
const theme = resolve(root, 'wordpress-theme/bruce-hamm');
const renderPhp = readFileSync(resolve(theme, 'inc/render.php'), 'utf8');
const seedPhp = readFileSync(resolve(theme, 'inc/seed.php'), 'utf8');
const dashboardPhp = readFileSync(resolve(theme, 'inc/dashboard.php'), 'utf8');
const templateTagsPhp = readFileSync(resolve(theme, 'inc/template-tags.php'), 'utf8');
const singleEventPhp = readFileSync(resolve(theme, 'single-bruce_event.php'), 'utf8');
const themeMainJs = readFileSync(resolve(theme, 'assets/js/main.js'), 'utf8');

const MARWA_ID = '_OTR5QUcVR8';
const MARWA_TITLE = 'Rag Marwa – Alap/Jor at AACM 2016';

function videosPageBody() {
  return [
    '<!-- wp:paragraph -->',
    '<p>Concert notes that belong on the page.</p>',
    '<!-- /wp:paragraph -->',
    `<!-- wp:embed {"url":"https://www.youtube.com/watch?v=${MARWA_ID}&amp;t=63s"} -->`,
    '<figure class="wp-block-embed is-type-video"><div class="wp-block-embed__wrapper">',
    `<iframe src="https://www.youtube.com/embed/${MARWA_ID}?start=63" title="Rag Marwa"></iframe>`,
    `</div><figcaption>${MARWA_TITLE}</figcaption></figure>`,
    '<!-- /wp:embed -->',
    '<!-- wp:paragraph -->',
    `<p>${MARWA_TITLE}</p>`,
    '<!-- /wp:paragraph -->',
  ].join('\n');
}

describe('youtubeStartSeconds', () => {
  it('reads clock-style YouTube times instead of stopping at the first digit', () => {
    expect(youtubeStartSeconds('https://youtu.be/abcdefghijk?t=63s')).toBe(63);
    expect(youtubeStartSeconds('https://www.youtube.com/watch?v=abcdefghijk&t=1m3s')).toBe(63);
    expect(youtubeStartSeconds('https://www.youtube.com/embed/abcdefghijk?start=63')).toBe(63);
    expect(youtubeStartSeconds('https://www.youtube.com/watch?v=abcdefghijk&t=1h2m3s')).toBe(3723);
    expect(youtubeStartSeconds('https://www.youtube.com/watch?v=abcdefghijk&t=1h')).toBe(3600);
    expect(youtubeStartSeconds('https://www.youtube.com/watch?v=abcdefghijk&t=2m')).toBe(120);
  });

  it('ignores a missing or unfinished time', () => {
    expect(youtubeStartSeconds('https://www.youtube.com/watch?v=abcdefghijk')).toBe(0);
    expect(youtubeStartSeconds('https://www.youtube.com/watch?v=abcdefghijk&t=1m3')).toBe(0);
    expect(youtubeStartSeconds('')).toBe(0);
  });

  it('decodes an HTML time parameter before parsing it', () => {
    expect(youtubeStartSeconds('https://youtu.be/abcdefghijk?t=1m3s&amp;feature=share')).toBe(63);
  });

  it('is the parser the theme seeder still uses', () => {
    expect(seedPhp).toContain('function bruce_hamm_youtube_start_seconds');
    expect(seedPhp).toContain("[?&#](?:start|t)=([^&#\\s\"\\']+)");
    expect(seedPhp).toContain('(?:(\\d+)h)?(?:(\\d+)m)?(?:(\\d+)s)?');
  });
});

describe('extractYoutubeVideos', () => {
  it('keeps the caption and the full start time from a watch URL', () => {
    const videos = extractYoutubeVideos(videosPageBody());

    expect(videos).toEqual([
      {
        id: MARWA_ID,
        title: MARWA_TITLE,
        start: 63,
        url: `https://www.youtube.com/watch?v=${MARWA_ID}`,
      },
    ]);
  });

  it('reads embed, short, and nocookie URLs and fills a missing title', () => {
    const videos = extractYoutubeVideos(`
      https://www.youtube-nocookie.com/embed/abcdefghijk
      https://www.youtube.com/shorts/bbcdefghijk
      https://youtu.be/cbcdefghijk?start=12
    `);

    expect(videos.map((video) => video.id)).toEqual(['abcdefghijk', 'bbcdefghijk', 'cbcdefghijk']);
    expect(videos[0].title).toBe('Bruce Hamm performance video');
    expect(videos[2].start).toBe(12);
  });

  it('keeps the first caption and backfills a start time from a later copy of the same video', () => {
    const videos = extractYoutubeVideos(`
      <p>https://youtu.be/${MARWA_ID}</p>
      <p>${MARWA_TITLE}</p>
      <p>https://www.youtube.com/watch?v=${MARWA_ID}&t=1m3s</p>
    `);

    expect(videos).toHaveLength(1);
    expect(videos[0].title).toBe(MARWA_TITLE);
    expect(videos[0].start).toBe(63);
  });
});

describe('optionalIntroContent', () => {
  it('hides the old music page body when it still contains the album audio blocks', () => {
    const legacy = [
      '<!-- wp:audio {"id":12} -->',
      '<figure class="wp-block-audio"><audio controls src="album.mp3"></audio></figure>',
      '<!-- /wp:audio -->',
      '<p>Morning Ragas</p>',
    ].join('');

    expect(musicContentDuplicatesAlbums(legacy)).toBe(true);
    expect(optionalIntroContent('music', legacy)).toBeNull();
    expect(optionalIntroContent('music', '<figure class="wp-block-audio"><audio src="album.mp3"></audio></figure>')).toBeNull();
    expect(renderPhp).toContain("is_page('music') && bruce_hamm_music_content_duplicates_albums");
    expect(renderPhp).toContain("strpos($content, 'wp:audio')");
    expect(renderPhp).toContain("strpos($content, 'wp-block-audio')");
  });

  it('still shows a music introduction that is not the old album layout', () => {
    const intro = '<p>Liner notes for the studio recordings.</p>';

    expect(musicContentDuplicatesAlbums(intro)).toBe(false);
    expect(optionalIntroContent('music', intro)).toBe(intro);
  });

  it('hides Coming Soon only on the events page', () => {
    expect(optionalIntroContent('events', 'Coming Soon')).toBeNull();
    expect(optionalIntroContent('events', '<p>COMING   SOON</p>')).toBeNull();
    expect(optionalIntroContent('events', 'Coming Soon.')).toBe('Coming Soon.');
    expect(optionalIntroContent('biography', 'Coming Soon')).toBe('Coming Soon');
    expect(isPlaceholderContent('Coming Soon')).toBe(false);
    expect(renderPhp).toContain("is_page('events') && strcasecmp(bruce_hamm_plain_text($raw), 'Coming Soon') === 0");
  });

  it('hides a page that still has only its setup sentence', () => {
    const setup = 'Upcoming concerts and past appearances.';
    expect(optionalIntroContent('events', setup)).toBeNull();
  });

  it('removes a video embed once that video is already listed, and leaves the other notes', () => {
    const raw = videosPageBody();
    const listed = [{ id: MARWA_ID, title: MARWA_TITLE }];
    const intro = optionalIntroContent('videos', raw, listed);

    expect(intro).toContain('Concert notes that belong on the page.');
    expect(intro).not.toContain('iframe');
    expect(intro).not.toContain(MARWA_TITLE);
    expect(intro).not.toContain('wp:embed');
  });

  it('leaves the page body alone while an embedded video is not listed yet', () => {
    const raw = videosPageBody();
    expect(contentWithoutVideoEmbeds(raw, [])).toBe(raw);
    expect(optionalIntroContent('videos', raw, [])).toContain('iframe');
  });

  it('removes a self-closing embed without swallowing the note before the next embed', () => {
    const raw = [
      '<!-- wp:embed {"url":"https://youtu.be/mV3jfrwBF1M"} /-->',
      '<p>Studio note that stays.</p>',
      '<!-- wp:embed {"url":"https://www.youtube.com/watch?v=abcdefghijk"} -->',
      '<figure class="wp-block-embed"><iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe></figure>',
      '<!-- /wp:embed -->',
    ].join('\n');
    const cleaned = contentWithoutVideoEmbeds(raw, [
      { id: 'mV3jfrwBF1M', title: 'Rag Chandranandan' },
      { id: 'abcdefghijk', title: 'Other performance' },
    ]);

    expect(cleaned).not.toContain('wp:embed');
    expect(cleaned).not.toContain('iframe');
    expect(cleaned).toContain('Studio note that stays.');
    expect(renderPhp).toContain('(?:(?!-->).)* /-->');
  });

  it('removes an older core-embed block once that video is listed', () => {
    const raw = [
      '<!-- wp:core-embed/youtube {"url":"https://www.youtube.com/watch?v=bbcdefghijk&t=1m3s"} -->',
      '<figure class="wp-block-embed"><iframe src="https://www.youtube-nocookie.com/embed/bbcdefghijk?start=63"></iframe>',
      '<figcaption>Rag Bhairavi</figcaption></figure>',
      '<!-- /wp:core-embed/youtube -->',
      '<p>Keep this concert note.</p>',
    ].join('\n');

    expect(extractYoutubeVideos(raw)).toEqual([
      {
        id: 'bbcdefghijk',
        title: 'Rag Bhairavi',
        start: 63,
        url: 'https://www.youtube.com/watch?v=bbcdefghijk',
      },
    ]);

    const cleaned = contentWithoutVideoEmbeds(raw, [{ id: 'bbcdefghijk', title: 'Rag Bhairavi' }]);
    expect(cleaned).toContain('Keep this concert note.');
    expect(cleaned).not.toContain('iframe');
    expect(cleaned).not.toContain('core-embed');
    expect(renderPhp).toContain('core-embed/');
  });
});

describe('shouldPersistChannelImage', () => {
  it('does not store a cleared photo just because the hidden field defaults to zero', () => {
    expect(shouldPersistChannelImage(0, false, false)).toBe(false);
  });

  it('stores a chosen photo, an existing photo, or an intentional removal', () => {
    expect(shouldPersistChannelImage(42, false, false)).toBe(true);
    expect(shouldPersistChannelImage(0, true, false)).toBe(true);
    expect(shouldPersistChannelImage(0, false, true)).toBe(true);
    expect(dashboardPhp).toContain("if ($image_id || $image_existed || $image_touched)");
  });
});

describe('theme templates', () => {
  it('keeps the events navigation active on a concert page and does not print the title twice', () => {
    expect(templateTagsPhp).toContain("is_singular('bruce_event')");
    expect(templateTagsPhp).toContain("return 'events';");
    expect(singleEventPhp).toContain('bruce_hamm_render_event_card(get_post(), false)');
  });

  it('keeps the theme contact form able to use its action and a Formspree field error', () => {
    expect(themeMainJs).toContain("action.indexOf('formspree.io/')");
    expect(themeMainJs).toContain('data.errors[0].message');
    expect(themeMainJs).toContain('Settings → Bruce Hamm');
  });
});
