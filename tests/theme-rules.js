/**
 * Pure copies of the theme rules in wordpress-theme/bruce-hamm/inc.
 * WordPress is not available in this test runner, so these functions are the
 * executable spec. tests/theme-rules.test.js also checks the PHP still contains
 * the same guards.
 */

const PLACEHOLDER_TEXTS = [
  'Bruce Hamm is a long-time disciple of Ustad Ali Akbar Khan — an accomplished performer and respected teacher in the California Bay Area.',
  'A lifelong journey through North Indian classical music under the guidance of a legendary maestro. Disciple of Ustad Ali Akbar Khan, instructor at Ali Akbar College of Music, and co-founder of Path of Raga.',
  'Performance photos and archival images from decades on stage, including Ali Akbar Khan, Swapan Chaudhuri, Calcutta, Jabalpur, and the Allaudin Khan Festival.',
  'Listen to Morning Ragas, Evening Ragas, Chandranandan, Jogia Kalengra, and other sarod recordings.',
  'Watch concert footage and performances on the Bruce Hamm YouTube channel.',
  'Upcoming concerts and past appearances.',
  'Private instrumental lessons and vocal study in North Indian classical music for sarod, sitar, and other instruments.',
  'Reach out for performances, lessons, or general inquiries.',
];

function decodeHtml(value) {
  return String(value ?? '')
    .replace(/&#(\d+);/g, (_, code) => String.fromCharCode(Number(code)))
    .replace(/&#x([0-9a-f]+);/gi, (_, code) => String.fromCharCode(parseInt(code, 16)))
    .replace(/&quot;/g, '"')
    .replace(/&apos;/g, "'")
    .replace(/&lt;/g, '<')
    .replace(/&gt;/g, '>')
    .replace(/&amp;/g, '&');
}

function stripTags(value) {
  return String(value ?? '').replace(/<[^>]*>/g, '');
}

export function plainText(content) {
  const text = decodeHtml(stripTags(content)).replace(/[\u2014\u2013]/g, '-');
  return text.replace(/\s+/g, ' ').trim();
}

export function isPlaceholderContent(content) {
  const plain = plainText(content);
  if (plain === '') return true;
  return PLACEHOLDER_TEXTS.some((placeholder) => plain === plainText(placeholder));
}

export function musicContentDuplicatesAlbums(content) {
  const value = String(content ?? '');
  return value.includes('wp:audio') || value.includes('wp-block-audio');
}

export function youtubeStartSeconds(url) {
  const decoded = decodeHtml(url);
  const match = decoded.match(/[?&#](?:start|t)=([^&#\s"']+)/);
  if (!match) return 0;

  const value = match[1].toLowerCase();
  if (/^\d+$/.test(value)) return Number(value);
  if (value === '' || !/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/.test(value)) return 0;

  const parts = value.match(/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/);
  const hours = parts[1] ? Number(parts[1]) : 0;
  const minutes = parts[2] ? Number(parts[2]) : 0;
  const seconds = parts[3] ? Number(parts[3]) : 0;
  return hours * 3600 + minutes * 60 + seconds;
}

export function extractYoutubeVideos(content) {
  const source = decodeHtml(content).replace(/\\u0026/g, '&');
  const pattern =
    /(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?(?:[^"'\s<>]*&)?v=|embed\/|shorts\/|live\/|v\/))([A-Za-z0-9_-]{11})/gi;
  const matches = [...source.matchAll(pattern)];
  if (!matches.length) return [];

  const videos = new Map();
  matches.forEach((match, index) => {
    const id = match[1];
    const full = match[0];
    const offset = match.index ?? 0;
    const tail = source.slice(offset, offset + 300);
    const urlMatch = tail.match(/^[^\s"'<>]+/);
    const start = youtubeStartSeconds(urlMatch ? urlMatch[0] : full);

    let regionEnd = source.length;
    for (let next = index + 1; next < matches.length; next += 1) {
      if (matches[next][1] !== id) {
        regionEnd = matches[next].index ?? source.length;
        break;
      }
    }
    const region = source.slice(offset + full.length, Math.max(offset + full.length, regionEnd));
    const caption = region.match(/<(?:figcaption|p)\b[^>]*>(.*?)<\/(?:figcaption|p)>/is);
    const title = caption ? stripTags(caption[1]).trim() : '';

    const existing = videos.get(id);
    if (existing) {
      if (existing.title === '' && title !== '') existing.title = title;
      if (start > 0 && existing.start === 0) existing.start = start;
      return;
    }

    videos.set(id, {
      id,
      title,
      start,
      url: `https://www.youtube.com/watch?v=${id}`,
    });
  });

  return [...videos.values()].map((video) => ({
    ...video,
    title: video.title || 'Bruce Hamm performance video',
  }));
}

export function contentWithoutVideoEmbeds(content, listed = []) {
  const original = String(content ?? '');
  const extracted = extractYoutubeVideos(original);
  if (!extracted.length) return original;

  const known = new Set(listed.map((video) => video.id));
  if (extracted.some((video) => !known.has(video.id))) return original;

  const titles = new Set(listed.map((video) => plainText(video.title)).filter(Boolean));
  const stripMatchingTitle = (block) => (titles.has(plainText(block)) ? '' : block);

  return original
    .replace(/<!-- wp:(?:core-embed\/[\w-]+|embed)\b(?:(?!-->).)* \/-->\s*/gs, '')
    .replace(/<!-- wp:(core-embed\/[\w-]+|embed)\b.*?<!-- \/wp:\1 -->\s*/gs, '')
    .replace(/<figure\b[^>]*\bwp-block-embed\b.*?<\/figure>\s*/gis, '')
    .replace(/<iframe\b[^>]*youtube(?:-nocookie)?\.com\/embed\/.*?<\/iframe>\s*/gis, '')
    .replace(/<!-- wp:paragraph\b.*?<!-- \/wp:paragraph -->\s*/gs, stripMatchingTitle)
    .replace(/<p\b[^>]*>.*?<\/p>\s*/gis, stripMatchingTitle);
}

export function optionalIntroContent(page, raw, listedVideos = []) {
  let content = String(raw ?? '');
  if (page === 'videos') content = contentWithoutVideoEmbeds(content, listedVideos);
  if (page === 'events' && plainText(content).toLowerCase() === 'coming soon') return null;
  if (page === 'music' && musicContentDuplicatesAlbums(content)) return null;
  if (isPlaceholderContent(content)) return null;
  return content;
}

export function shouldPersistChannelImage(imageId, imageExisted, imageTouched) {
  return Boolean(Number(imageId) || imageExisted || imageTouched);
}
