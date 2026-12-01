import { beforeAll, describe, expect, it, vi } from 'vitest';

const fetchMock = vi.fn(async (url) => {
  if (String(url).includes('formspree.io')) {
    return { ok: false, json: async () => ({ error: 'Form is closed.' }) };
  }
  return { ok: false, json: async () => ({}) };
});

beforeAll(async () => {
  document.body.innerHTML = `
    <form class="site-search">
      <input class="site-search-input" type="search">
      <div class="site-search-results" hidden></div>
    </form>
    <form class="contact-form">
      <input name="email" value="listener@example.com">
      <textarea name="message">Hello</textarea>
      <button type="submit">Send Message</button>
      <p class="form-status" hidden></p>
    </form>
  `;
  window.BruceHammSite = { formspreeFormId: 'abc123xy' };
  vi.stubGlobal('fetch', fetchMock);
  await import('../js/main.js');
});

describe('browser startup', () => {
  it('starts search and the contact form together', async () => {
    const input = document.querySelector('.site-search-input');
    input.value = 'music';
    input.dispatchEvent(new Event('input'));

    const results = document.querySelector('.site-search-results');
    expect(results.hidden).toBe(false);
    expect(results.textContent).toContain('Music');

    document.querySelector('.contact-form').requestSubmit();

    await vi.waitFor(() => {
      expect(document.querySelector('.form-status').textContent).toBe('Form is closed.');
    });
    expect(fetchMock.mock.calls.some((call) => String(call[0]).includes('https://formspree.io/f/abc123xy'))).toBe(true);
  });
});
